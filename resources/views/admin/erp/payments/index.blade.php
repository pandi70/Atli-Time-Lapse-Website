@extends('admin.layouts.app')

@section('title', 'Payments')

@php use App\Support\Crm\India; @endphp

@section('content')
    <x-admin.index-header icon="fa-indian-rupee-sign" title="Payments received" :count="$payments->total()" subtitle="Advance, milestone, final and TDS receipts. Record a payment from the invoice, proforma or sales order." />

    <div class="kpi-grid">
        <div class="kpi"><span class="stat-icon" style="background:#dcfce7;color:#16a34a"><x-admin.icon name="fa-indian-rupee-sign" /></span><div><strong>{{ India::money($monthTotal) }}</strong><span>Received this month</span></div></div>
        <a class="kpi" href="{{ route('admin.erp.payments.index', ['filter' => 'unapplied']) }}"><span class="stat-icon" style="background:#fef3c7;color:#b45309"><x-admin.icon name="clock" /></span><div><strong>{{ India::money($unappliedTotal) }}</strong><span>Advances not yet applied</span></div></a>
    </div>

    <div class="card">
        <form method="GET" class="toolbar">
            <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Receipt, UTR, invoice, SO, customer…">
            <select name="filter" class="form-control" style="min-width:160px"><option value="">All</option><option value="unapplied" @selected($filter === 'unapplied')>Unapplied advances</option></select>
            <button class="btn btn-primary btn-sm">Filter</button>
        </form>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Receipt</th><th>Date</th><th>Customer</th><th>Against</th><th>Type</th><th>Mode / UTR</th><th class="num">Amount</th><th></th></tr></thead>
                <tbody>
                    @forelse ($payments as $p)
                        <tr>
                            <td><a class="link" target="_blank" href="{{ route('admin.erp.payments.receipt', $p) }}"><strong>{{ $p->receipt_number }}</strong></a>
                                @if ($p->last_exported_at)<span class="badge badge-blue" title="Exported to accounts">Exp</span>@endif</td>
                            <td>{{ $p->payment_date->format('d M Y') }}</td>
                            <td>{{ $p->payerName() }}</td>
                            <td class="small">
                                @if ($p->invoice)<a class="link" href="{{ route('admin.erp.invoices.show', $p->invoice) }}">{{ $p->invoice->invoice_number }}</a>
                                @elseif ($p->salesOrder)<a class="link" href="{{ route('admin.erp.sales-orders.show', $p->salesOrder) }}">{{ $p->salesOrder->so_number }}</a> <span class="badge badge-yellow">unapplied</span>
                                @else — @endif
                                @if ($p->proforma)<div class="muted">PI {{ $p->proforma->pi_number }}</div>@endif
                            </td>
                            <td>{{ $p->kindLabel() }}</td>
                            <td>{{ $p->mode }} <div class="muted small">{{ $p->reference }}</div></td>
                            <td class="num">{{ India::money($p->amount) }}</td>
                            <td style="text-align:right" class="nowrap">
                                @if ($p->attachment_path)<a class="btn btn-light btn-sm" target="_blank" href="{{ route('admin.erp.payments.attachment', $p) }}" title="Proof"><x-admin.icon name="eye" /></a>@endif
                                @can('payments.manage')
                                    @unless ($p->last_exported_at)
                                        <form method="POST" action="{{ route('admin.erp.payments.destroy', $p) }}" class="inline">@csrf @method('DELETE')
                                            <button class="btn btn-light btn-sm" onclick="return confirm('Delete receipt {{ $p->receipt_number }}?')" title="Delete"><x-admin.icon name="trash" /></button></form>
                                    @endunless
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="empty"><x-admin.icon name="fa-indian-rupee-sign" />No payments recorded.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $payments->links('admin.partials.pagination') }}
    </div>
@endsection
