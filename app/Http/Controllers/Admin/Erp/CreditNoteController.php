<?php

namespace App\Http\Controllers\Admin\Erp;

use App\Models\CreditNote;
use App\Models\Invoice;
use App\Models\StockLocation;
use App\Services\Erp\CreditNoteService;
use App\Services\Erp\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class CreditNoteController extends ErpController
{
    public function index(Request $request): View
    {
        return view('admin.erp.notes.index', [
            'notes' => CreditNote::visibleTo($request->user())->with('invoice')
                ->when($request->string('q')->toString(), fn ($q, $s) => $q->where(fn ($q) => $q->where('note_number', 'like', "%{$s}%")
                    ->orWhereHas('invoice', fn ($q) => $q->where('invoice_number', 'like', "%{$s}%")->orWhere('buyer_name', 'like', "%{$s}%"))))
                ->latest('note_date')->latest('id')->paginate(25)->withQueryString(),
            'search' => $request->string('q')->toString(),
        ]);
    }

    public function create(Request $request, Invoice $invoice, CreditNoteService $service): View
    {
        $this->authorizeRecord($invoice);
        abort_unless($invoice->isFinal(), 404);
        $invoice->load('items');

        return view('admin.erp.notes.create', [
            'invoice' => $invoice,
            'type' => $request->query('type') === 'debit' ? 'debit' : 'credit',
            'creditable' => $invoice->items->mapWithKeys(fn ($i) => [$i->id => $i->quantity - $service->credited($i->id)]),
        ]);
    }

    public function store(Request $request, Invoice $invoice, CreditNoteService $service): RedirectResponse
    {
        $this->authorizeRecord($invoice);
        $data = $request->validate([
            'type' => ['required', Rule::in(['credit', 'debit'])],
            'mode' => ['required', Rule::in(['items', 'amount'])],
            'reason' => ['required', 'string', 'min:5', 'max:300'],
            'restock' => ['nullable', 'boolean'],
            'qty' => ['nullable', 'array'],
            'qty.*' => ['nullable', 'integer', 'min:0'],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'description' => ['nullable', 'string', 'max:200'],
            'hsn_sac' => ['nullable', 'regex:/^[0-9]{4,8}$/'],
            'gst_rate' => ['nullable', Rule::in([0, 5, 12, 18, 28])],
        ]);
        $note = $service->createDraft($invoice, $data, $request->user());

        return redirect()->route('admin.erp.notes.show', $note)->with('status', 'Draft '.strtolower($note->typeLabel()).' created. Review and finalise it.');
    }

    public function show(Request $request, CreditNote $note): View
    {
        $this->authorizeRecord($note);
        $note->load('items.invoiceItem', 'invoice');

        return view('admin.erp.notes.show', [
            'note' => $note,
            'locations' => StockLocation::visibleTo($request->user())->where('is_active', true)->orderBy('type')->orderBy('name')->get(),
        ]);
    }

    public function finalize(Request $request, CreditNote $note, CreditNoteService $service): RedirectResponse
    {
        $this->authorizeRecord($note);
        $data = $request->validate([
            'stock_location_id' => ['nullable', 'integer', 'exists:stock_locations,id'],
            'serials_text' => ['nullable', 'array'],
            'serials_text.*' => ['nullable', 'string', 'max:20000'],
        ]);
        $location = isset($data['stock_location_id']) ? StockLocation::visibleTo($request->user())->findOrFail($data['stock_location_id']) : null;
        $serials = collect($data['serials_text'] ?? [])->map(fn ($t) => StockService::parseSerials($t))->all();

        $note = $service->finalize($note, $request->user(), $location, $serials);

        return redirect()->route('admin.erp.notes.show', $note)->with('status', $note->typeLabel().' '.$note->note_number.' finalised.');
    }

    public function pdf(CreditNote $note): Response
    {
        $this->authorizeRecord($note);
        abort_if($note->isDraft(), 404);

        return $this->pdfResponse($note->snapshot, $note->fileName());
    }

    public function destroy(CreditNote $note, CreditNoteService $service): RedirectResponse
    {
        $this->authorizeRecord($note);
        $invoice = $note->invoice;
        $service->deleteDraft($note);

        return redirect()->route('admin.erp.invoices.show', $invoice)->with('status', 'Draft note deleted.');
    }
}
