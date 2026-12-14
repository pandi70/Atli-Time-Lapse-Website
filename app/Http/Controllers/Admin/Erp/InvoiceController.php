<?php

namespace App\Http\Controllers\Admin\Erp;

use App\Models\Dispatch;
use App\Models\Invoice;
use App\Models\SalesOrder;
use App\Services\Erp\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends ErpController
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $filter = $request->string('filter')->toString();

        $query = Invoice::visibleTo($request->user())->with('salesOrder')
            ->when($filter === 'draft', fn ($q) => $q->where('status', 'draft'))
            ->when(isset(Invoice::PAYMENT_STATUSES[$filter]), fn ($q) => $q->where('status', 'finalized')->where('payment_status', $filter))
            ->when($search, fn ($q) => $q->where(fn ($q) => $q->where('invoice_number', 'like', "%{$search}%")->orWhere('buyer_name', 'like', "%{$search}%")
                ->orWhere('buyer_gstin', 'like', "%{$search}%")));

        return view('admin.erp.invoices.index', [
            'invoices' => $query->orderByRaw("CASE WHEN status = 'draft' THEN 0 ELSE 1 END")->latest('invoice_date')->latest('id')->paginate(25)->withQueryString(),
            'search' => $search,
            'filter' => $filter,
        ]);
    }

    /** Create a draft from a sales order, optionally for exactly what one challan shipped. */
    public function store(Request $request, SalesOrder $salesOrder, InvoiceService $service): RedirectResponse
    {
        $this->authorizeRecord($salesOrder);
        $request->validate(['dispatch_id' => ['nullable', 'integer'], 'qty' => ['nullable', 'array'], 'qty.*' => ['nullable', 'integer', 'min:0']]);
        $dispatch = $request->filled('dispatch_id') ? $salesOrder->dispatches()->with('items')->findOrFail($request->integer('dispatch_id')) : null;

        $quantities = $request->input('qty') ?? $service->suggestedQuantities($salesOrder, $dispatch);
        $invoice = $service->createDraft($salesOrder, $dispatch, $quantities, $request->user());

        return redirect()->route('admin.erp.invoices.edit', $invoice)->with('status', 'Draft invoice created. Check it, then finalise to assign the invoice number.');
    }

    public function edit(Invoice $invoice, InvoiceService $service): View|RedirectResponse
    {
        $this->authorizeRecord($invoice);
        if (! $invoice->isDraft()) {
            return redirect()->route('admin.erp.invoices.show', $invoice);
        }
        $invoice->load('items', 'salesOrder.items', 'dispatch.items', 'account', 'billingState', 'sellerState');

        return view('admin.erp.invoices.edit', [
            'invoice' => $invoice,
            'creditWarning' => $service->creditWarning($invoice),
            'open' => $invoice->salesOrder->items->mapWithKeys(fn ($i) => [$i->id => $i->quantity - $service->committed($i, $invoice)]),
        ]);
    }

    public function update(Request $request, Invoice $invoice, InvoiceService $service): RedirectResponse
    {
        $this->authorizeRecord($invoice);
        $data = $request->validate([
            'invoice_date' => ['required', 'date', 'before_or_equal:today'],
            'due_date' => ['nullable', 'date', 'after_or_equal:invoice_date'],
            'reverse_charge' => ['nullable', 'boolean'],
            'shipping_address' => ['nullable', 'string', 'max:1000'],
            'eway_bill_number' => ['nullable', 'string', 'max:20', 'regex:/^[0-9]{12}$/'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lock_version' => ['required', 'integer'],
            'qty' => ['required', 'array'],
            'qty.*' => ['nullable', 'integer', 'min:0'],
        ], ['eway_bill_number.regex' => 'An e-way bill number has 12 digits.', 'invoice_date.before_or_equal' => 'A tax invoice cannot be dated in the future.']);

        $service->updateDraft($invoice, $data, $data['qty']);

        if ($request->input('action') === 'finalize') {
            $service->finalize($invoice->refresh(), $request->user(), $request->boolean('override_credit'));

            return redirect()->route('admin.erp.invoices.show', $invoice)->with('status', 'Invoice '.$invoice->refresh()->invoice_number.' finalised.');
        }

        return back()->with('status', 'Draft saved.');
    }

    public function show(Invoice $invoice): View|RedirectResponse
    {
        $this->authorizeRecord($invoice);
        if ($invoice->isDraft()) {
            return redirect()->route('admin.erp.invoices.edit', $invoice);
        }
        $invoice->recalculate();
        $invoice->load('items', 'salesOrder', 'payments', 'adjustmentNotes', 'dispatch', 'finalizer');

        return view('admin.erp.invoices.show', ['invoice' => $invoice]);
    }

    public function einvoice(Request $request, Invoice $invoice, InvoiceService $service): RedirectResponse
    {
        $this->authorizeRecord($invoice);
        $data = $request->validate([
            'irn' => ['nullable', 'string', 'size:64', 'regex:/^[a-f0-9]{64}$/i'],
            'ack_number' => ['nullable', 'string', 'max:30', 'regex:/^[0-9]+$/'],
            'ack_date' => ['nullable', 'date'],
            'eway_bill_number' => ['nullable', 'string', 'regex:/^[0-9]{12}$/'],
        ], ['irn.size' => 'An IRN is 64 characters long.', 'irn.regex' => 'An IRN is a 64-character hexadecimal code.', 'eway_bill_number.regex' => 'An e-way bill number has 12 digits.']);
        $service->recordEInvoice($invoice, $data);

        return back()->with('status', 'e-Invoice details saved and printed on the invoice.');
    }

    public function pdf(Invoice $invoice, InvoiceService $service): Response
    {
        $this->authorizeRecord($invoice);
        $snapshot = $invoice->isDraft() ? $service->snapshot($invoice->load('items', 'sellerState', 'billingState', 'shippingState', 'distributor')) : $invoice->snapshot;

        return $this->pdfResponse($snapshot, $invoice->fileName(), $invoice->isDraft());
    }

    public function destroy(Invoice $invoice, InvoiceService $service): RedirectResponse
    {
        $this->authorizeRecord($invoice);
        $order = $invoice->salesOrder;
        $service->deleteDraft($invoice);

        return redirect()->route('admin.erp.sales-orders.show', $order)->with('status', 'Draft invoice deleted.');
    }
}
