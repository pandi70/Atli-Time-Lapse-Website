@extends('admin.layouts.app')

@section('title', 'Purchase Orders')

@php use App\Support\Crm\India; @endphp

@section('content')
    <x-admin.index-header icon="document-check" title="Purchase orders" :count="$orders->total()" subtitle="Customer POs received (Order Won). Convert each into a sales order to dispatch, invoice and collect."
        :create-route="auth()->user()->can('po.upload') ? route('admin.crm.purchase-orders.pick') : null" create-label="New PO" />
    <div class="card">
        <form method="GET" class="list-head" role="search">
            <div class="list-search">
                <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Search PO number, lead ID, company…" aria-label="Search purchase orders">
                <button type="submit" class="btn btn-light"><x-admin.icon name="magnifying-glass" /> Search</button>
                @if ($search)<a href="{{ url()->current() }}" class="btn btn-light"><x-admin.icon name="x-mark" /> Clear</a>@endif
            </div>
        </form>
        <div class="table-wrap">
            <table>
                <thead><tr><th>PO number</th><th>PO date</th><th>Customer</th><th>Lead</th><th>Quote</th><th class="num">PO value</th><th class="num">Variance</th><th></th></tr></thead>
                <tbody>
                    @forelse ($orders as $po)
                        <tr data-href="{{ route('admin.crm.leads.show', $po->lead) }}" title="Open lead {{ $po->lead->reference }}">
                            <td><strong>{{ $po->po_number }}</strong></td>
                            <td>{{ $po->po_date->format('d M Y') }}</td>
                            <td>{{ $po->account?->name ?? $po->lead->company_name }}</td>
                            <td><a class="link" href="{{ route('admin.crm.leads.show', $po->lead) }}">{{ $po->lead->reference }}</a></td>
                            <td>{{ $po->quote->label() }}</td>
                            <td class="num">{{ India::money($po->po_value) }}</td>
                            <td class="num {{ abs((float) $po->variance) > 5 ? 'text-red-600' : '' }}" title="{{ $po->variance_note }}">{{ India::money($po->variance) }}</td>
                            <td style="text-align:right" class="nowrap"><x-crm.po-file-link :po="$po" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="empty"><x-admin.icon name="document-check" />No purchase orders yet.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $orders->links('admin.partials.pagination') }}
    </div>
@endsection
