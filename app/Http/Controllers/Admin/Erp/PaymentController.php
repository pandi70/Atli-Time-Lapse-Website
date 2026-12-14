<?php

namespace App\Http\Controllers\Admin\Erp;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ProformaInvoice;
use App\Models\SalesOrder;
use App\Services\Erp\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PaymentController extends ErpController
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $base = Payment::visibleTo($request->user());

        return view('admin.erp.payments.index', [
            'payments' => (clone $base)->with('invoice', 'salesOrder', 'account', 'proforma')
                ->when($request->string('filter')->toString() === 'unapplied', fn ($q) => $q->whereNull('invoice_id'))
                ->when($search, fn ($q) => $q->where(fn ($q) => $q->where('receipt_number', 'like', "%{$search}%")->orWhere('reference', 'like', "%{$search}%")
                    ->orWhereHas('invoice', fn ($q) => $q->where('invoice_number', 'like', "%{$search}%")->orWhere('buyer_name', 'like', "%{$search}%"))
                    ->orWhereHas('salesOrder', fn ($q) => $q->where('so_number', 'like', "%{$search}%")->orWhere('buyer_name', 'like', "%{$search}%"))))
                ->latest('payment_date')->latest('id')->paginate(25)->withQueryString(),
            'search' => $search,
            'filter' => $request->string('filter')->toString(),
            'monthTotal' => (clone $base)->whereDate('payment_date', '>=', today()->startOfMonth())->sum('amount'),
            'unappliedTotal' => (clone $base)->whereNull('invoice_id')->sum('amount'),
        ]);
    }

    public function create(Request $request): View
    {
        $invoice = $request->filled('invoice') ? Invoice::findOrFail($request->integer('invoice')) : null;
        $proforma = $request->filled('proforma') ? ProformaInvoice::findOrFail($request->integer('proforma')) : null;
        $order = $request->filled('order') ? SalesOrder::findOrFail($request->integer('order')) : ($invoice?->salesOrder ?? $proforma?->salesOrder);
        abort_unless($invoice || $proforma || $order, 404);
        foreach (array_filter([$invoice, $proforma, $order]) as $record) {
            $this->authorizeRecord($record);
        }
        $invoice?->recalculate();

        return view('admin.erp.payments.create', compact('invoice', 'proforma', 'order'));
    }

    public function store(Request $request, PaymentService $service): RedirectResponse
    {
        $data = $request->validate([
            'invoice_id' => ['nullable', 'integer', 'exists:invoices,id'],
            'proforma_invoice_id' => ['nullable', 'integer', 'exists:proforma_invoices,id'],
            'sales_order_id' => ['nullable', 'integer', 'exists:sales_orders,id'],
            'kind' => ['required', Rule::in(array_keys(Payment::KINDS))],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999', 'decimal:0,2'],
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'mode' => ['required_unless:kind,tds', 'nullable', Rule::in(array_keys(config('erp.payment_modes')))],
            'reference' => ['nullable', 'string', 'max:80', 'regex:/^[A-Za-z0-9\-\/ ]+$/'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png'],
        ], [
            'payment_date.before_or_equal' => 'The payment date cannot be in the future.',
            'mode.required_unless' => 'Choose how the payment was received.',
            'reference.regex' => 'UTR / reference may contain letters, digits, / and - only.',
        ]);

        foreach (['invoice_id' => Invoice::class, 'proforma_invoice_id' => ProformaInvoice::class, 'sales_order_id' => SalesOrder::class] as $key => $class) {
            if (! empty($data[$key])) {
                $this->authorizeRecord($class::findOrFail($data[$key]));
            }
        }

        $payment = $service->record($data, $request->file('attachment'), $request->user());

        $back = $payment->invoice_id ? route('admin.erp.invoices.show', $payment->invoice_id)
            : ($payment->sales_order_id ? route('admin.erp.sales-orders.show', $payment->salesOrder) : route('admin.erp.payments.index'));

        return redirect($back)->with('status', 'Payment recorded on receipt '.$payment->receipt_number.'.');
    }

    public function apply(Request $request, Payment $payment, PaymentService $service): RedirectResponse
    {
        $this->authorizeRecord($payment);
        $data = $request->validate(['invoice_id' => ['required', 'integer', 'exists:invoices,id']]);
        $invoice = Invoice::findOrFail($data['invoice_id']);
        $this->authorizeRecord($invoice);
        $service->apply($payment, $invoice);

        return back()->with('status', 'Advance applied to '.$invoice->invoice_number.'.');
    }

    public function destroy(Payment $payment, PaymentService $service): RedirectResponse
    {
        $this->authorizeRecord($payment);
        $service->delete($payment);

        return back()->with('status', 'Receipt deleted.');
    }

    public function receipt(Payment $payment, PaymentService $service): Response
    {
        $this->authorizeRecord($payment);

        return $this->pdfResponse($service->receiptSnapshot($payment), $payment->fileName());
    }

    public function attachment(Payment $payment): Response
    {
        $this->authorizeRecord($payment);
        $disk = Storage::disk(config('crm.disk'));
        abort_unless($payment->attachment_path && $disk->exists($payment->attachment_path), 404);

        return $disk->response($payment->attachment_path, $payment->attachment_name);
    }
}
