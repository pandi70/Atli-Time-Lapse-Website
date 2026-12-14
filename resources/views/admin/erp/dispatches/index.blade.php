@extends('admin.layouts.app')

@section('title', 'Dispatches')

@section('content')
    <x-admin.index-header icon="fa-truck" title="Dispatches" :count="$dispatches->total()" subtitle="Delivery challans with courier, AWB / LR number and bound serial numbers." />
    <div class="card">
        <form method="GET" class="toolbar">
            <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Challan, AWB, SO number, customer…">
            <button class="btn btn-primary btn-sm">Search</button>
        </form>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Challan</th><th>Date</th><th>Sales order</th><th>Customer</th><th>From</th><th>Courier / AWB</th><th class="num">Units</th><th></th></tr></thead>
                <tbody>
                    @forelse ($dispatches as $d)
                        <tr>
                            <td><strong>{{ $d->challan_number }}</strong></td>
                            <td>{{ $d->dispatch_date->format('d M Y') }}</td>
                            <td><a class="link" href="{{ route('admin.erp.sales-orders.show', $d->salesOrder) }}">{{ $d->salesOrder->so_number }}</a></td>
                            <td>{{ $d->salesOrder->buyer_name }}</td>
                            <td>{{ $d->location->name }}</td>
                            <td>{{ $d->courier_name ?: '—' }}<div class="muted small">{{ $d->awb_number }}</div></td>
                            <td class="num">{{ (int) $d->items_sum_quantity }}</td>
                            <td style="text-align:right"><a class="btn btn-light btn-sm" target="_blank" href="{{ route('admin.erp.dispatches.pdf', $d) }}"><x-admin.icon name="printer" /></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="empty"><x-admin.icon name="fa-truck" />No dispatches yet.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $dispatches->links('admin.partials.pagination') }}
    </div>
@endsection
