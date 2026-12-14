@extends('admin.layouts.app')

@section('title', 'Serials & Warranty')

@php use App\Models\SerialNumber; @endphp

@section('content')
    <x-admin.index-header icon="fa-barcode" title="Serial numbers & warranty" :count="$serials->total()" subtitle="Look up any camera: where it is, who has it, its invoice, warranty dates and RMA history." />

    @if ($openRma)
        <div class="crm-alert purple"><x-admin.icon name="wrench-screwdriver" /><div class="grow"><strong>{{ $openRma }}</strong> open RMA case(s).</div>
            <a class="btn btn-light btn-sm" href="{{ route('admin.erp.serials.index', ['status' => 'rma']) }}">Show</a></div>
    @endif

    <div class="card">
        <form method="GET" class="toolbar">
            <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Serial number or customer…" autofocus>
            <select name="status" class="form-control" style="min-width:150px"><option value="">Any status</option>@foreach (SerialNumber::STATUSES as $k => [$l])<option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>@endforeach</select>
            <select name="warranty" class="form-control" style="min-width:170px">
                <option value="">Any warranty</option>
                <option value="active" @selected($warranty === 'active')>Under warranty</option>
                <option value="expiring" @selected($warranty === 'expiring')>Expiring in 60 days</option>
                <option value="expired" @selected($warranty === 'expired')>Expired</option>
            </select>
            <button class="btn btn-primary btn-sm">Search</button>
        </form>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Serial</th><th>Product</th><th>Status</th><th>Location / customer</th><th>Invoice</th><th>Warranty</th></tr></thead>
                <tbody>
                    @forelse ($serials as $sn)
                        <tr>
                            <td><a class="link" href="{{ route('admin.erp.serials.show', $sn) }}"><strong>{{ $sn->serial }}</strong></a></td>
                            <td>{{ $sn->product->name }}</td>
                            <td><span class="badge {{ $sn->statusColor() }}">{{ $sn->statusLabel() }}</span></td>
                            <td>{{ $sn->location?->name ?? $sn->account?->name ?? '—' }}</td>
                            <td>{{ $sn->invoice?->invoice_number ?? '—' }}</td>
                            <td>@if ($sn->warranty_end)
                                    <span class="{{ $sn->warrantyActive() ? '' : 'text-red-600' }}">{{ $sn->warranty_start->format('d M Y') }} → {{ $sn->warranty_end->format('d M Y') }}</span>
                                @else — @endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty"><x-admin.icon name="fa-barcode" />No serial numbers found.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $serials->links('admin.partials.pagination') }}
    </div>
@endsection
