@extends('admin.layouts.app')

@section('title', 'Sales Orders')

@php use App\Support\Crm\India; use App\Models\SalesOrder; @endphp

@section('content')
    <x-admin.index-header icon="fa-file-signature" title="Sales orders" :count="$orders->total()" subtitle="Won POs become sales orders with locked lines and prices. Dispatch, invoice and collect from here." />

    @can('orders.manage')
        @if ($pendingPos->isNotEmpty())
            <div class="card">
                <div class="card-header"><h2><x-admin.icon name="document-check" /> POs waiting for a sales order</h2></div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>PO</th><th>Customer</th><th>Lead</th><th class="num">PO value</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($pendingPos as $po)
                                <tr>
                                    <td><strong>{{ $po->po_number }}</strong><div class="muted small">{{ $po->po_date->format('d M Y') }}</div></td>
                                    <td>{{ $po->lead->company_name ?: $po->lead->contact_name }}</td>
                                    <td><a class="link" href="{{ route('admin.crm.leads.show', $po->lead) }}">{{ $po->lead->reference }}</a></td>
                                    <td class="num">{{ India::money($po->po_value) }}</td>
                                    <td style="text-align:right">
                                        <form method="POST" action="{{ route('admin.erp.sales-orders.store', $po) }}">@csrf
                                            <button class="btn btn-primary btn-sm"><x-admin.icon name="plus" /> Create sales order</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endcan

    <div class="card">
        <form method="GET" class="toolbar">
            <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="SO number, customer, PO number…">
            <select name="status" class="form-control" style="min-width:160px">
                <option value="">All statuses</option>
                @foreach (SalesOrder::STATUSES as $k => [$label])<option value="{{ $k }}" @selected($status === $k)>{{ $label }}</option>@endforeach
            </select>
            <button class="btn btn-primary btn-sm">Filter</button>
        </form>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Sales order</th><th>Date</th><th>Customer</th><th>PO</th><th>Status</th><th class="num">Dispatches</th><th class="num">Invoices</th><th class="num">Value</th></tr></thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td><a class="link" href="{{ route('admin.erp.sales-orders.show', $order) }}"><strong>{{ $order->so_number }}</strong></a>
                                <div class="muted small">{{ $order->lead->reference }}</div></td>
                            <td>{{ $order->order_date->format('d M Y') }}</td>
                            <td>{{ $order->buyer_name }}@if ($order->buyer_gstin)<div class="muted small">{{ $order->buyer_gstin }}</div>@endif</td>
                            <td>{{ $order->purchaseOrder->po_number }}</td>
                            <td><span class="badge {{ $order->statusColor() }}">{{ $order->statusLabel() }}</span></td>
                            <td class="num">{{ $order->dispatches_count }}</td>
                            <td class="num">{{ $order->invoices_count }}</td>
                            <td class="num">{{ India::money($order->grand_total) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="empty"><x-admin.icon name="fa-file-signature" />No sales orders yet. Create one from a won PO.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $orders->links('admin.partials.pagination') }}
    </div>
@endsection
