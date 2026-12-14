@extends('admin.layouts.app')

@section('title', 'Draft invoice')

@php use App\Support\Crm\India; @endphp

@section('content')
    <div class="page-head">
        <div>
            <h1><x-admin.icon name="fa-file-invoice-dollar" class="head-icon" /> Draft tax invoice <span class="badge badge-yellow">Draft · no number yet</span></h1>
            <p class="page-sub">{{ $invoice->buyer_name }} · <a class="link" href="{{ route('admin.erp.sales-orders.show', $invoice->salesOrder) }}">{{ $invoice->salesOrder->so_number }}</a>
                @if ($invoice->dispatch) · challan {{ $invoice->dispatch->challan_number }}@endif
                · {{ $invoice->tax_type === 'inter' ? 'IGST' : 'CGST + SGST' }} (seller {{ $invoice->sellerState?->name }}, place of supply {{ $invoice->billingState?->name }})</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.erp.invoices.pdf', $invoice) }}" target="_blank" class="btn btn-light"><x-admin.icon name="eye" /> Preview PDF</a>
            <form method="POST" action="{{ route('admin.erp.invoices.destroy', $invoice) }}" class="inline">@csrf @method('DELETE')
                <button class="btn btn-outline" onclick="return confirm('Delete this draft?')"><x-admin.icon name="trash" /> Delete draft</button></form>
        </div>
    </div>

    @if ($creditWarning)
        <div class="crm-alert amber"><x-admin.icon name="exclamation-triangle" /><div class="grow"><strong>Credit limit.</strong> {{ $creditWarning }}</div></div>
    @endif
    @foreach (['invoice', 'credit', 'lock_version'] as $key)
        @error($key)<div class="crm-alert red"><x-admin.icon name="exclamation-triangle" /><div class="grow">{{ $message }}</div></div>@enderror
    @endforeach

    <form method="POST" action="{{ route('admin.erp.invoices.update', $invoice) }}" class="space-y-4">
        @csrf @method('PUT')
        <input type="hidden" name="lock_version" value="{{ $invoice->lock_version }}">

        <div class="card">
            <div class="card-header"><h2><x-admin.icon name="list-bullet" /> Lines on this invoice</h2></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Item</th><th class="num">Open to invoice</th><th style="width:110px">Qty</th><th class="num">Rate</th><th class="num">Taxable</th><th class="num">GST</th><th class="num">Total</th></tr></thead>
                    <tbody>
                        @foreach ($invoice->salesOrder->items as $soItem)
                            @php $line = $invoice->items->firstWhere('sales_order_item_id', $soItem->id); @endphp
                            @continue(! $line && ($open[$soItem->id] ?? 0) <= 0)
                            <tr>
                                <td>{{ $soItem->name }}<div class="muted small">HSN {{ $soItem->hsn_sac ?: '—' }}</div>
                                    @if ($line?->serials)<div class="small">S/N: {{ implode(', ', $line->serials) }}</div>@endif</td>
                                <td class="num">{{ $open[$soItem->id] ?? 0 }}</td>
                                <td><input type="number" name="qty[{{ $soItem->id }}]" class="form-control" min="0" max="{{ $open[$soItem->id] ?? 0 }}" value="{{ old('qty.'.$soItem->id, $line?->quantity ?? 0) }}">
                                    @error('qty.'.$soItem->id)<p class="text-red-600 small">{{ $message }}</p>@enderror</td>
                                <td class="num">{{ India::money($soItem->unit_price) }}</td>
                                <td class="num">{{ $line ? India::money($line->taxable_value) : '—' }}</td>
                                <td class="num">{{ $line ? India::money($line->cgst + $line->sgst + $line->igst) : '—' }}</td>
                                <td class="num">{{ $line ? India::money($line->line_total) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-body">
                <div class="qt-totals">
                    <div><span>Taxable value</span><span class="num">{{ India::money($invoice->taxable_total) }}</span></div>
                    @if ($invoice->tax_type === 'inter')
                        <div><span>IGST</span><span class="num">{{ India::money($invoice->igst_total) }}</span></div>
                    @else
                        <div><span>CGST</span><span class="num">{{ India::money($invoice->cgst_total) }}</span></div>
                        <div><span>SGST</span><span class="num">{{ India::money($invoice->sgst_total) }}</span></div>
                    @endif
                    <div><span>Round off</span><span class="num">{{ India::money($invoice->round_off) }}</span></div>
                    <div class="grand"><span>Total</span><span class="num">{{ India::money($invoice->grand_total) }}</span></div>
                </div>
                <p class="help">Totals update when you save. Change quantities for a partial invoice; the rest stays open on the order.</p>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2><x-admin.icon name="document-text" /> Invoice details</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-4">
                <div><label class="form-label">Invoice date</label><input type="date" name="invoice_date" class="form-control" required max="{{ today()->toDateString() }}" value="{{ old('invoice_date', $invoice->invoice_date->toDateString()) }}">
                    @error('invoice_date')<p class="text-red-600 small">{{ $message }}</p>@enderror</div>
                <div><label class="form-label">Due date</label><input type="date" name="due_date" class="form-control" value="{{ old('due_date', $invoice->due_date?->toDateString()) }}">
                    <p class="help">Credit terms: {{ $invoice->account?->creditTermsDays() ?? config('erp.default_payment_terms_days') }} days</p>
                    @error('due_date')<p class="text-red-600 small">{{ $message }}</p>@enderror</div>
                <div><label class="form-label">E-way bill no.</label><input type="text" name="eway_bill_number" class="form-control" maxlength="12" inputmode="numeric" value="{{ old('eway_bill_number', $invoice->eway_bill_number) }}">
                    @error('eway_bill_number')<p class="text-red-600 small">{{ $message }}</p>@enderror</div>
                <div class="flex items-end"><label class="small"><input type="hidden" name="reverse_charge" value="0"><input type="checkbox" name="reverse_charge" value="1" @checked(old('reverse_charge', $invoice->reverse_charge))> Tax payable on reverse charge</label></div>
                <div class="sm:col-span-2"><label class="form-label">Ship to</label><textarea name="shipping_address" rows="2" class="form-control" maxlength="1000">{{ old('shipping_address', $invoice->shipping_address) }}</textarea></div>
                <div class="sm:col-span-2"><label class="form-label">Notes on invoice</label><textarea name="notes" rows="2" class="form-control" maxlength="2000">{{ old('notes', $invoice->notes) }}</textarea></div>
            </div>
            <div class="card-body flex flex-wrap gap-3 items-center">
                <button name="action" value="save" class="btn btn-light"><x-admin.icon name="check" /> Save draft</button>
                <button name="action" value="finalize" class="btn btn-primary" onclick="return confirm('Finalise this invoice? It gets the next invoice number and can no longer be edited or deleted.')">
                    <x-admin.icon name="lock-closed" /> Save & finalise</button>
                @if ($creditWarning)<label class="small"><input type="checkbox" name="override_credit" value="1"> Finalise anyway (over credit limit)</label>@endif
            </div>
        </div>
    </form>
@endsection
