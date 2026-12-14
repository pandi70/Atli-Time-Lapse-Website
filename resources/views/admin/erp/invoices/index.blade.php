@extends('admin.layouts.app')

@section('title', 'Tax Invoices')

@php use App\Support\Crm\India; use App\Models\Invoice; @endphp

@section('content')
    <x-admin.index-header icon="fa-file-invoice-dollar" title="Tax invoices" :count="$invoices->total()" subtitle="GST invoices numbered gap-free per financial year. Finalised invoices are locked; use credit / debit notes to correct them." />
    <div class="card">
        <form method="GET" class="toolbar">
            <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Invoice number, customer, GSTIN…">
            <select name="filter" class="form-control" style="min-width:160px">
                <option value="">All</option>
                <option value="draft" @selected($filter === 'draft')>Drafts</option>
                @foreach (Invoice::PAYMENT_STATUSES as $k => [$label])<option value="{{ $k }}" @selected($filter === $k)>{{ $label }}</option>@endforeach
            </select>
            <button class="btn btn-primary btn-sm">Filter</button>
        </form>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Invoice</th><th>Date</th><th>Due</th><th>Customer</th><th>Order</th><th>Status</th><th class="num">Total</th><th class="num">Balance</th></tr></thead>
                <tbody>
                    @forelse ($invoices as $inv)
                        <tr>
                            <td><a class="link" href="{{ route($inv->isDraft() ? 'admin.erp.invoices.edit' : 'admin.erp.invoices.show', $inv) }}"><strong>{{ $inv->label() }}</strong></a>
                                @if ($inv->irn)<span class="badge badge-gray" title="e-Invoice IRN recorded">IRN</span>@endif</td>
                            <td>{{ $inv->invoice_date->format('d M Y') }}</td>
                            <td>{{ $inv->due_date?->format('d M Y') ?? '—' }}</td>
                            <td>{{ $inv->buyer_name }}@if ($inv->buyer_gstin)<div class="muted small">{{ $inv->buyer_gstin }}</div>@endif</td>
                            <td><a class="link" href="{{ route('admin.erp.sales-orders.show', $inv->salesOrder) }}">{{ $inv->salesOrder->so_number }}</a></td>
                            <td>@if ($inv->isDraft())<span class="badge badge-yellow">Draft</span>@else<span class="badge {{ $inv->paymentColor() }}">{{ $inv->paymentLabel() }}</span>@endif</td>
                            <td class="num">{{ India::money($inv->grand_total) }}</td>
                            <td class="num">{{ $inv->isDraft() ? '—' : India::money($inv->balance_due) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="empty"><x-admin.icon name="fa-file-invoice-dollar" />No invoices.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $invoices->links('admin.partials.pagination') }}
    </div>
@endsection
