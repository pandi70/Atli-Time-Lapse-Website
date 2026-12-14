<?php

namespace App\Http\Controllers\Admin\Erp;

use App\Models\Invoice;
use App\Models\ProformaInvoice;
use App\Models\Quote;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\StockLocation;
use App\Services\Erp\SalesOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class SalesOrderController extends ErpController
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->string('status')->toString();

        return view('admin.erp.sales-orders.index', [
            'orders' => SalesOrder::visibleTo($request->user())
                ->with('lead', 'purchaseOrder')
                ->withCount('invoices', 'dispatches')
                ->when($status && isset(SalesOrder::STATUSES[$status]), fn ($q) => $q->where('status', $status))
                ->when($search, fn ($q) => $q->where(fn ($q) => $q->where('so_number', 'like', "%{$search}%")
                    ->orWhere('buyer_name', 'like', "%{$search}%")
                    ->orWhereHas('purchaseOrder', fn ($q) => $q->where('po_number', 'like', "%{$search}%"))))
                ->latest('order_date')->latest('id')
                ->paginate(20)->withQueryString(),
            'search' => $search,
            'status' => $status,
            // POs still waiting to be converted
            'pendingPos' => PurchaseOrder::visibleTo($request->user())->doesntHave('salesOrder')->with('lead')->latest('po_date')->limit(10)->get(),
        ]);
    }

    public function store(Request $request, PurchaseOrder $purchaseOrder, SalesOrderService $service): RedirectResponse
    {
        $this->authorizeRecord($purchaseOrder);
        $data = $request->validate([
            'delivery_terms' => ['nullable', 'string', 'max:1000'],
            'payment_terms' => ['nullable', 'string', 'max:200'],
        ]);
        $order = $service->fromPurchaseOrder($purchaseOrder, $request->user(), $data);

        return redirect()->route('admin.erp.sales-orders.show', $order)->with('status', 'Sales order '.$order->so_number.' created.');
    }

    public function show(Request $request, SalesOrder $salesOrder): View
    {
        $this->authorizeRecord($salesOrder);
        $salesOrder->load('items.product', 'lead', 'purchaseOrder', 'quote', 'account', 'billingState', 'shippingState', 'sellerState',
            'dispatches.items', 'dispatches.location', 'invoices', 'proformas', 'payments.invoice');
        $salesOrder->invoices->each->recalculate();

        $finalInvoices = $salesOrder->invoices->where('status', 'finalized');

        return view('admin.erp.sales-orders.show', [
            'order' => $salesOrder,
            'invoiced' => $finalInvoices->sum('grand_total'),
            'received' => $salesOrder->payments->sum('amount'),
            'outstanding' => $finalInvoices->sum('balance_due'),
            'unapplied' => $salesOrder->payments->whereNull('invoice_id'),
            'openInvoices' => $finalInvoices->where('balance_due', '>', 0),
            'locations' => StockLocation::visibleTo($request->user())->where('is_active', true)->orderBy('type')->orderBy('name')->get(),
        ]);
    }

    public function cancel(Request $request, SalesOrder $salesOrder, SalesOrderService $service): RedirectResponse
    {
        $this->authorizeRecord($salesOrder);
        $data = $request->validate(['cancel_reason' => ['required', 'string', 'min:5', 'max:500']]);
        $service->cancel($salesOrder, $data['cancel_reason']);

        return back()->with('status', 'Sales order cancelled.');
    }

    public function proforma(Request $request, SalesOrder $salesOrder, SalesOrderService $service): RedirectResponse
    {
        $this->authorizeRecord($salesOrder);
        $data = $request->validate([
            'advance_percent' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'valid_days' => ['required', 'integer', 'min:1', 'max:90'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $pi = $service->proforma($salesOrder, $request->user(), $data);

        return back()->with('status', 'Proforma invoice '.$pi->pi_number.' issued.');
    }

    /** FR-2P-3.2: advance PI against the lead's active quote (before a PO / sales order exists). */
    public function quoteProforma(Request $request, Quote $quote, SalesOrderService $service): RedirectResponse
    {
        $this->authorizeRecord($quote->lead);
        $data = $request->validate([
            'advance_percent' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'valid_days' => ['required', 'integer', 'min:1', 'max:90'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $pi = $service->proformaFromQuote($quote, $request->user(), $data);

        return back()->with('status', 'Proforma invoice '.$pi->pi_number.' issued against quote '.$quote->label().'.');
    }

    public function proformaPdf(ProformaInvoice $proforma): Response
    {
        $this->authorizeRecord($proforma);

        return $this->pdfResponse($proforma->snapshot, $proforma->fileName());
    }
}
