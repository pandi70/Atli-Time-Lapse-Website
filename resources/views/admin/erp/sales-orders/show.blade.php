@extends('admin.layouts.app')

@section('title', 'Sales order '.$order->so_number)

@php use App\Support\Crm\India; @endphp

@section('content')
    <div class="page-head">
        <div>
            <h1><x-admin.icon name="fa-file-signature" class="head-icon" /> {{ $order->so_number }}
                <span class="badge {{ $order->statusColor() }}">{{ $order->statusLabel() }}</span></h1>
            <p class="page-sub">{{ $order->buyer_name }} · PO {{ $order->purchaseOrder->po_number }} dt. {{ $order->purchaseOrder->po_date->format('d M Y') }}
                · <a class="link" href="{{ route('admin.crm.leads.show', $order->lead) }}">{{ $order->lead->reference }}</a>
                · quote {{ $order->quote->label() }}</p>
        </div>
        <div class="page-actions">
            @unless ($order->isCancelled())
                @can('inventory.manage')
                    @if ($order->items->contains(fn ($i) => $i->toDispatch() > 0))
                        <a href="{{ route('admin.erp.dispatches.create', $order) }}" class="btn btn-primary"><x-admin.icon name="fa-truck" /> Dispatch</a>
                    @endif
                @endcan
                @can('invoices.manage')
                    @if ($order->items->contains(fn ($i) => $i->toInvoice() > 0))
                        <form method="POST" action="{{ route('admin.erp.invoices.store', $order) }}" class="inline">@csrf
                            <button class="btn btn-light"><x-admin.icon name="fa-file-invoice-dollar" /> New invoice (all open lines)</button></form>
                    @endif
                @endcan
                @can('payments.manage')
                    <a href="{{ route('admin.erp.payments.create', ['order' => $order->id]) }}" class="btn btn-light"><x-admin.icon name="fa-indian-rupee-sign" /> Record advance</a>
                @endcan
            @endunless
        </div>
    </div>

    @if ($order->isCancelled())
        <div class="crm-alert red"><x-admin.icon name="x-mark" /><div class="grow"><strong>Cancelled.</strong> {{ $order->cancel_reason }}</div></div>
    @endif

    <div class="kpi-grid">
        <div class="kpi"><span class="stat-icon" style="background:#dbeafe;color:#2563eb"><x-admin.icon name="fa-file-signature" /></span>
            <div><strong>{{ India::money($order->grand_total) }}</strong><span>Order value</span></div></div>
        <div class="kpi"><span class="stat-icon" style="background:#ede9fe;color:#6d28d9"><x-admin.icon name="fa-file-invoice-dollar" /></span>
            <div><strong>{{ India::money($invoiced) }}</strong><span>Invoiced</span></div></div>
        <div class="kpi"><span class="stat-icon" style="background:#dcfce7;color:#16a34a"><x-admin.icon name="fa-indian-rupee-sign" /></span>
            <div><strong>{{ India::money($received) }}</strong><span>Received</span></div></div>
        <div class="kpi"><span class="stat-icon" style="background:#fee2e2;color:#dc2626"><x-admin.icon name="fa-hourglass-half" /></span>
            <div><strong>{{ India::money($outstanding) }}</strong><span>Outstanding on invoices</span></div></div>
    </div>

    <div class="detail-grid">
        <div>
            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="list-bullet" /> Lines</h2>
                    <span class="badge badge-blue">{{ $order->tax_type === 'inter' ? 'IGST (inter-state)' : 'CGST + SGST (intra-state)' }}</span></div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Item</th><th class="num">Ordered</th><th class="num">Dispatched</th><th class="num">Invoiced</th><th class="num">Rate</th><th class="num">Total</th></tr></thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr>
                                    <td>{{ $item->name }} @if ($item->requires_serial)<span class="badge badge-gray" title="Serial numbers are bound at dispatch">S/N</span>@endif
                                        <div class="muted small">{{ $item->sku_code }} · HSN {{ $item->hsn_sac ?: '—' }} · {{ (float) $item->gst_rate }}% GST</div></td>
                                    <td class="num">{{ $item->quantity }}</td>
                                    <td class="num">{{ $item->isStockItem() ? $item->dispatched_qty : 'n/a' }}
                                        @if ($item->isStockItem() && $item->toDispatch() > 0 && $item->dispatched_qty > 0)<div class="small text-amber-700">{{ $item->toDispatch() }} backordered</div>@endif</td>
                                    <td class="num">{{ $item->invoiced_qty }}</td>
                                    <td class="num">{{ India::money($item->unit_price) }}</td>
                                    <td class="num">{{ India::money($item->line_total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="fa-truck" /> Dispatches</h2></div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Challan</th><th>Date</th><th>From</th><th>Courier / AWB</th><th class="num">Units</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($order->dispatches as $d)
                                <tr>
                                    <td><strong>{{ $d->challan_number }}</strong></td>
                                    <td>{{ $d->dispatch_date->format('d M Y') }}</td>
                                    <td>{{ $d->location->name }}</td>
                                    <td>{{ $d->courier_name ?: '—' }}<div class="muted small">{{ $d->awb_number }}</div></td>
                                    <td class="num">{{ $d->items->sum('quantity') }}</td>
                                    <td style="text-align:right" class="nowrap">
                                        <a class="btn btn-light btn-sm" target="_blank" href="{{ route('admin.erp.dispatches.pdf', $d) }}"><x-admin.icon name="printer" /> Challan</a>
                                        @can('invoices.manage')
                                            @unless ($d->isFullyInvoiced())
                                                <form method="POST" action="{{ route('admin.erp.invoices.store', $order) }}" class="inline">@csrf
                                                    <input type="hidden" name="dispatch_id" value="{{ $d->id }}">
                                                    <button class="btn btn-primary btn-sm">Invoice this dispatch</button></form>
                                            @endunless
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6"><div class="empty small">Nothing dispatched yet.</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="fa-file-invoice-dollar" /> Tax invoices</h2></div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Invoice</th><th>Date</th><th>Status</th><th class="num">Total</th><th class="num">Balance</th></tr></thead>
                        <tbody>
                            @forelse ($order->invoices as $inv)
                                <tr>
                                    <td><a class="link" href="{{ route($inv->isDraft() ? 'admin.erp.invoices.edit' : 'admin.erp.invoices.show', $inv) }}"><strong>{{ $inv->label() }}</strong></a></td>
                                    <td>{{ $inv->invoice_date->format('d M Y') }}</td>
                                    <td>@if ($inv->isDraft())<span class="badge badge-yellow">Draft</span>@else<span class="badge {{ $inv->paymentColor() }}">{{ $inv->paymentLabel() }}</span>@endif</td>
                                    <td class="num">{{ India::money($inv->grand_total) }}</td>
                                    <td class="num">{{ $inv->isDraft() ? '—' : India::money($inv->balance_due) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5"><div class="empty small">No invoices yet.</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div>
            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="building-office" /> Buyer</h2></div>
                <div class="card-body small space-y-1">
                    <strong>{{ $order->buyer_name }}</strong>
                    @if ($order->buyer_gstin)<div>GSTIN {{ $order->buyer_gstin }}</div>@endif
                    <div class="muted">Bill to: {{ $order->billing_address }}, {{ $order->billingState?->name }}</div>
                    <div class="muted">Ship to: {{ $order->shipping_address }}, {{ $order->shippingState?->name }}</div>
                    @if ($order->payment_terms)<div>Payment terms: {{ $order->payment_terms }}</div>@endif
                    @if ($order->account)<div><a class="link" href="{{ route('admin.crm.accounts.show', $order->account) }}">Customer record</a>
                        @if ($order->account->credit_limit) · credit limit {{ India::money($order->account->credit_limit) }}@endif</div>@endif
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="document-text" /> Proforma invoices</h2></div>
                <div class="card-body small space-y-2">
                    @forelse ($order->proformas as $pi)
                        <div class="flex justify-between items-center">
                            <span><a class="link" target="_blank" href="{{ route('admin.erp.proforma.pdf', $pi) }}">{{ $pi->pi_number }}</a>
                                <span class="muted">· {{ $pi->issue_date->format('d M') }}</span></span>
                            <span>{{ India::money($pi->amount_requested) }}
                                @can('payments.manage')<a class="link" href="{{ route('admin.erp.payments.create', ['proforma' => $pi->id]) }}">+ payment</a>@endcan</span>
                        </div>
                    @empty
                        <p class="muted">None issued.</p>
                    @endforelse
                    @can('orders.manage')
                        @unless ($order->isCancelled())
                            <form method="POST" action="{{ route('admin.erp.proforma.store', $order) }}" class="space-y-2 border-t pt-2">@csrf
                                <div class="grid-2">
                                    <div><label class="form-label">Advance %</label><input type="number" name="advance_percent" min="1" max="100" step="0.01" class="form-control" placeholder="Full value"></div>
                                    <div><label class="form-label">Valid (days)</label><input type="number" name="valid_days" value="15" min="1" max="90" class="form-control" required></div>
                                </div>
                                <input type="text" name="notes" maxlength="1000" class="form-control" placeholder="Note on the PI (optional)">
                                <button class="btn btn-light btn-sm">Issue proforma invoice</button>
                            </form>
                        @endunless
                    @endcan
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="fa-indian-rupee-sign" /> Payments</h2></div>
                <div class="card-body small space-y-2">
                    @forelse ($order->payments as $p)
                        <div>
                            <div class="flex justify-between"><a class="link" target="_blank" href="{{ route('admin.erp.payments.receipt', $p) }}">{{ $p->receipt_number }}</a><strong>{{ India::money($p->amount) }}</strong></div>
                            <div class="muted">{{ $p->payment_date->format('d M Y') }} · {{ $p->kindLabel() }} · {{ $p->mode }} {{ $p->reference }}
                                · {{ $p->invoice ? 'on '.$p->invoice->invoice_number : 'unapplied' }}</div>
                            @if (! $p->invoice_id && $openInvoices->isNotEmpty())
                                @can('payments.manage')
                                    <form method="POST" action="{{ route('admin.erp.payments.apply', $p) }}" class="flex gap-2 mt-1">@csrf
                                        <select name="invoice_id" class="form-control">@foreach ($openInvoices as $inv)<option value="{{ $inv->id }}">{{ $inv->invoice_number }} (due {{ India::money($inv->balance_due) }})</option>@endforeach</select>
                                        <button class="btn btn-light btn-sm">Apply</button>
                                    </form>
                                @endcan
                            @endif
                        </div>
                    @empty
                        <p class="muted">No payments yet.</p>
                    @endforelse
                </div>
            </div>

            @can('orders.manage')
                @if (! $order->isCancelled() && $order->dispatches->isEmpty() && $order->invoices->isEmpty())
                    <div class="card">
                        <div class="card-header"><h2><x-admin.icon name="x-mark" /> Cancel order</h2></div>
                        <form method="POST" action="{{ route('admin.erp.sales-orders.cancel', $order) }}" class="card-body space-y-2">@csrf
                            <textarea name="cancel_reason" rows="2" class="form-control" required minlength="5" maxlength="500" placeholder="Reason"></textarea>
                            <button class="btn btn-danger btn-sm" onclick="return confirm('Cancel this sales order?')">Cancel sales order</button>
                        </form>
                    </div>
                @endif
            @endcan
        </div>
    </div>
@endsection
