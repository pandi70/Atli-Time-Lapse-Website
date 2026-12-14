@extends('admin.layouts.app')

@section('title', 'Invoice '.$invoice->invoice_number)

@php use App\Support\Crm\India; $s = $invoice->snapshot; @endphp

@section('content')
    <div class="page-head">
        <div>
            <h1><x-admin.icon name="fa-file-invoice-dollar" class="head-icon" /> {{ $invoice->invoice_number }}
                <span class="badge {{ $invoice->paymentColor() }}">{{ $invoice->paymentLabel() }}</span>
                <span class="badge badge-gray"><x-admin.icon name="lock-closed" /> Finalised</span></h1>
            <p class="page-sub">{{ $invoice->buyer_name }} · dated {{ $invoice->invoice_date->format('d M Y') }} · due {{ $invoice->due_date?->format('d M Y') ?? '—' }}
                · <a class="link" href="{{ route('admin.erp.sales-orders.show', $invoice->salesOrder) }}">{{ $invoice->salesOrder->so_number }}</a>
                · finalised {{ India::ist($invoice->finalized_at) }} by {{ $invoice->finalizer?->name ?? '—' }}
                @if ($invoice->last_exported_at) · <span class="badge badge-blue">Exported {{ India::ist($invoice->last_exported_at, 'd M') }}</span>@endif</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.erp.invoices.pdf', $invoice) }}" target="_blank" class="btn btn-light"><x-admin.icon name="printer" /> PDF</a>
            <a href="{{ route('admin.erp.invoices.pdf', [$invoice, 'download' => 1]) }}" class="btn btn-light"><x-admin.icon name="arrow-down-tray" /> Download</a>
            @can('payments.manage')
                @if ((float) $invoice->balance_due > 0)
                    <a href="{{ route('admin.erp.payments.create', ['invoice' => $invoice->id]) }}" class="btn btn-primary"><x-admin.icon name="fa-indian-rupee-sign" /> Record payment</a>
                @endif
            @endcan
            @can('invoices.manage')
                <a href="{{ route('admin.erp.notes.create', [$invoice, 'type' => 'credit']) }}" class="btn btn-outline">Credit note</a>
                <a href="{{ route('admin.erp.notes.create', [$invoice, 'type' => 'debit']) }}" class="btn btn-outline">Debit note</a>
            @endcan
        </div>
    </div>

    <div class="kpi-grid">
        <div class="kpi"><span class="stat-icon" style="background:#dbeafe;color:#2563eb"><x-admin.icon name="fa-file-invoice-dollar" /></span><div><strong>{{ India::money($invoice->grand_total) }}</strong><span>Invoice total</span></div></div>
        <div class="kpi"><span class="stat-icon" style="background:#dcfce7;color:#16a34a"><x-admin.icon name="fa-indian-rupee-sign" /></span><div><strong>{{ India::money($invoice->amount_paid) }}</strong><span>Received</span></div></div>
        <div class="kpi"><span class="stat-icon" style="background:#ede9fe;color:#6d28d9"><x-admin.icon name="fa-file-circle-minus" /></span><div><strong>{{ India::money($invoice->credit_total) }}</strong><span>Net credit / debit notes</span></div></div>
        <div class="kpi"><span class="stat-icon" style="background:#fee2e2;color:#dc2626"><x-admin.icon name="fa-hourglass-half" /></span><div><strong>{{ India::money($invoice->balance_due) }}</strong><span>Balance due · {{ $invoice->daysOutstanding() }} days</span></div></div>
    </div>

    <div class="detail-grid">
        <div>
            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="list-bullet" /> Lines (as issued)</h2>
                    <span class="badge badge-blue">{{ $invoice->tax_type === 'inter' ? 'IGST' : 'CGST + SGST' }}@if ($invoice->reverse_charge) · reverse charge @endif</span></div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Item</th><th>HSN</th><th class="num">Qty</th><th class="num">Rate</th><th class="num">Taxable</th><th class="num">GST</th><th class="num">Total</th></tr></thead>
                        <tbody>
                            @foreach ($s['items'] as $item)
                                <tr>
                                    <td>{{ $item['name'] }}@if (! empty($item['serials']))<div class="small muted">S/N: {{ implode(', ', $item['serials']) }}</div>@endif</td>
                                    <td class="small">{{ $item['hsn_sac'] }}</td>
                                    <td class="num">{{ $item['quantity'] }}</td>
                                    <td class="num">{{ India::money($item['unit_price']) }}</td>
                                    <td class="num">{{ India::money($item['taxable_value']) }}</td>
                                    <td class="num">{{ (float) $item['gst_rate'] }}%</td>
                                    <td class="num">{{ India::money($item['line_total']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="fa-indian-rupee-sign" /> Payments</h2></div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Receipt</th><th>Date</th><th>Type</th><th>Mode / UTR</th><th class="num">Amount</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($invoice->payments as $p)
                                <tr>
                                    <td><a class="link" target="_blank" href="{{ route('admin.erp.payments.receipt', $p) }}">{{ $p->receipt_number }}</a></td>
                                    <td>{{ $p->payment_date->format('d M Y') }}</td>
                                    <td>{{ $p->kindLabel() }}</td>
                                    <td>{{ $p->mode }} <span class="muted small">{{ $p->reference }}</span></td>
                                    <td class="num">{{ India::money($p->amount) }}</td>
                                    <td style="text-align:right">@if ($p->attachment_path)<a class="btn btn-light btn-sm" target="_blank" href="{{ route('admin.erp.payments.attachment', $p) }}"><x-admin.icon name="eye" /></a>@endif</td>
                                </tr>
                            @empty
                                <tr><td colspan="6"><div class="empty small">No payments yet.</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="fa-file-circle-minus" /> Credit & debit notes</h2></div>
                <div class="card-body small space-y-1">
                    @forelse ($invoice->adjustmentNotes as $n)
                        <div class="flex justify-between"><a class="link" href="{{ route('admin.erp.notes.show', $n) }}">{{ $n->label() }}</a>
                            <span>@if ($n->isDraft())<span class="badge badge-yellow">Draft</span>@endif {{ $n->type === 'credit' ? '−' : '+' }}{{ India::money($n->grand_total) }}</span></div>
                        <div class="muted">{{ $n->reason }}</div>
                    @empty
                        <p class="muted">None.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div>
            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="building-office" /> Buyer</h2></div>
                <div class="card-body small space-y-1">
                    <strong>{{ $s['buyer']['name'] }}</strong>
                    @if ($s['buyer']['gstin'])<div>GSTIN {{ $s['buyer']['gstin'] }}</div>@endif
                    <div class="muted">Bill to: {{ $s['buyer']['billing_address'] }}, {{ $s['buyer']['billing_state'] }}</div>
                    <div class="muted">Ship to: {{ $s['buyer']['shipping_address'] }}, {{ $s['buyer']['shipping_state'] }}</div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="shield-check" /> e-Invoice (IRN) & e-way bill</h2></div>
                <div class="card-body small">
                    @if ($invoice->irn)
                        <div class="space-y-1"><div>IRN: <code style="word-break:break-all">{{ $invoice->irn }}</code></div>
                            <div>Ack {{ $invoice->ack_number ?? '—' }} · {{ $invoice->ack_date?->format('d M Y H:i') ?? '—' }}</div>
                            <div>E-way bill: {{ $invoice->eway_bill_number ?? '—' }}</div></div>
                    @else
                        @can('invoices.manage')
                            <form method="POST" action="{{ route('admin.erp.invoices.einvoice', $invoice) }}" class="space-y-2">@csrf
                                <p class="help">After registering on the IRP, paste the IRN and acknowledgement here. They are printed on the invoice.</p>
                                <input type="text" name="irn" class="form-control" maxlength="64" placeholder="IRN (64 characters)" value="{{ old('irn') }}">
                                @error('irn')<p class="text-red-600 small">{{ $message }}</p>@enderror
                                <div class="grid-2"><input type="text" name="ack_number" class="form-control" placeholder="Ack No." value="{{ old('ack_number') }}">
                                    <input type="datetime-local" name="ack_date" class="form-control" value="{{ old('ack_date') }}"></div>
                                <input type="text" name="eway_bill_number" class="form-control" maxlength="12" placeholder="E-way bill no. (12 digits)" value="{{ old('eway_bill_number', $invoice->eway_bill_number) }}">
                                @error('eway_bill_number')<p class="text-red-600 small">{{ $message }}</p>@enderror
                                <button class="btn btn-light btn-sm">Save e-Invoice details</button>
                            </form>
                        @else
                            <p class="muted">Not recorded.</p>
                        @endcan
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
