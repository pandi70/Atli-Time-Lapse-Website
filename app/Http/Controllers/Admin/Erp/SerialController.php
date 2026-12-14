<?php

namespace App\Http\Controllers\Admin\Erp;

use App\Models\AuditLog;
use App\Models\RmaEntry;
use App\Models\SerialNumber;
use App\Models\StockMovement;
use App\Support\Crm\Sequence;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** FR-2P-5.3: serial lookup, warranty registry and RMA log. */
class SerialController extends ErpController
{
    public function index(Request $request): View
    {
        $search = SerialNumber::normalize($request->string('q')->toString());
        $status = $request->string('status')->toString();
        $warranty = $request->string('warranty')->toString();

        return view('admin.erp.serials.index', [
            'serials' => SerialNumber::visibleTo($request->user())->with('product', 'location', 'account', 'invoice')
                ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('serial', 'like', "%{$search}%")
                    ->orWhereHas('account', fn ($q) => $q->where('name', 'like', '%'.$request->string('q')->trim().'%'))))
                ->when(isset(SerialNumber::STATUSES[$status]), fn ($q) => $q->where('status', $status))
                ->when($warranty === 'active', fn ($q) => $q->whereDate('warranty_end', '>=', today()))
                ->when($warranty === 'expiring', fn ($q) => $q->whereDate('warranty_end', '>=', today())->whereDate('warranty_end', '<=', today()->addDays(60)))
                ->when($warranty === 'expired', fn ($q) => $q->whereDate('warranty_end', '<', today()))
                ->latest('id')->paginate(30)->withQueryString(),
            'search' => $request->string('q')->toString(),
            'status' => $status,
            'warranty' => $warranty,
            'openRma' => RmaEntry::whereIn('status', ['open', 'in_repair'])->count(),
        ]);
    }

    public function show(Request $request, SerialNumber $serial): View
    {
        abort_unless(SerialNumber::visibleTo($request->user())->whereKey($serial->id)->exists(), 403);
        $serial->load('product', 'location', 'account', 'salesOrder', 'dispatch', 'invoice', 'rmas.creator', 'rmas.replacement');

        return view('admin.erp.serials.show', [
            'serial' => $serial,
            'movements' => StockMovement::with('from', 'to', 'creator')->whereJsonContains('serials', $serial->serial)->orderBy('id')->get(),
            'replacements' => SerialNumber::where('product_id', $serial->product_id)->where('status', 'in_stock')->orderBy('serial')->limit(200)->get(),
        ]);
    }

    public function storeRma(Request $request, SerialNumber $serial): RedirectResponse
    {
        abort_unless($request->user()->can('rma.manage'), 403);
        $data = $request->validate([
            'received_date' => ['required', 'date', 'before_or_equal:today'],
            'issue' => ['required', 'string', 'min:5', 'max:2000'],
        ]);
        if ($serial->rmas()->whereIn('status', ['open', 'in_repair'])->exists()) {
            return back()->with('error', 'This serial already has an open RMA.');
        }

        DB::transaction(function () use ($serial, $data, $request) {
            $rma = RmaEntry::create([
                'rma_number' => Sequence::next('RMA'),
                'serial_number_id' => $serial->id,
                'account_id' => $serial->account_id,
                'received_date' => $data['received_date'],
                'issue' => $data['issue'],
                'under_warranty' => $serial->warranty_end !== null && $serial->warranty_end->gte($data['received_date']),
                'status' => 'open',
                'created_by' => $request->user()->id,
            ]);
            $serial->update(['status' => 'rma']);
            AuditLog::record('rma.opened', $rma, [], ['serial' => $serial->serial]);
        });

        return back()->with('status', 'RMA opened.');
    }

    public function updateRma(Request $request, RmaEntry $rma): RedirectResponse
    {
        abort_unless($request->user()->can('rma.manage'), 403);
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(RmaEntry::STATUSES))],
            'resolution' => ['nullable', 'required_if:status,repaired,replaced,rejected,closed', 'string', 'max:2000'],
            'replacement_serial_id' => ['nullable', 'required_if:status,replaced', 'integer', 'exists:serial_numbers,id'],
        ], ['resolution.required_if' => 'Describe the resolution.', 'replacement_serial_id.required_if' => 'Choose the replacement unit.']);

        DB::transaction(function () use ($rma, $data) {
            $serial = $rma->serial;
            $old = $rma->only(['status', 'resolution']);
            $closing = ! in_array($data['status'], ['open', 'in_repair'], true);

            if ($data['status'] === 'replaced') {
                // The replacement takes over the customer and the remaining warranty of the faulty unit.
                $replacement = SerialNumber::where('status', 'in_stock')->where('product_id', $serial->product_id)->findOrFail($data['replacement_serial_id']);
                $fromLocation = \App\Models\StockLocation::findOrFail($replacement->stock_location_id);
                app(\App\Services\Erp\StockService::class)->change($replacement->product, $fromLocation, -1);
                $replacement->update([
                    'status' => 'dispatched', 'stock_location_id' => null, 'account_id' => $serial->account_id,
                    'sales_order_id' => $serial->sales_order_id, 'invoice_id' => $serial->invoice_id, 'distributor_id' => $serial->distributor_id,
                    'warranty_start' => today(), 'warranty_end' => $serial->warranty_end,
                ]);
                StockMovement::create([
                    'type' => 'dispatch', 'product_id' => $replacement->product_id, 'from_location_id' => $fromLocation->id,
                    'quantity' => 1, 'reference' => $rma->rma_number.' replacement', 'serials' => [$replacement->serial], 'created_by' => auth()->id(),
                ]);
                $serial->update(['status' => 'returned']);
            } elseif ($closing) {
                // Repaired / rejected / closed: the unit goes back to (or stays with) the customer.
                $serial->update(['status' => $serial->account_id ? 'dispatched' : 'returned']);
            }

            $rma->update([
                'status' => $data['status'],
                'resolution' => $data['resolution'] ?? $rma->resolution,
                'replacement_serial_id' => $data['replacement_serial_id'] ?? $rma->replacement_serial_id,
                'closed_at' => $closing ? now() : null,
            ]);
            AuditLog::record('rma.updated', $rma, $old, $rma->only(['status', 'resolution']));
        });

        return back()->with('status', 'RMA updated.');
    }
}
