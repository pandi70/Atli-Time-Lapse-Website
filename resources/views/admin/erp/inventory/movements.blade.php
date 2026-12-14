@extends('admin.layouts.app')

@section('title', 'Stock movements')

@php use App\Models\StockMovement; @endphp

@section('content')
    <x-admin.index-header icon="list-bullet" title="Stock movement log" :count="$movements->total()" subtitle="Every stock-in, transfer, dispatch, return and adjustment.">
        <a href="{{ route('admin.erp.inventory.index') }}" class="btn btn-outline"><x-admin.icon name="arrow-left" /> Inventory</a>
    </x-admin.index-header>
    <div class="card">
        <form method="GET" class="toolbar">
            <select name="product" class="form-control"><option value="">All products</option>@foreach ($products as $p)<option value="{{ $p->id }}" @selected(request('product') == $p->id)>{{ $p->name }}</option>@endforeach</select>
            <select name="type" class="form-control" style="min-width:150px"><option value="">All types</option>@foreach (StockMovement::TYPES as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach</select>
            <button class="btn btn-primary btn-sm">Filter</button>
        </form>
        <div class="table-wrap">
            <table>
                <thead><tr><th>When</th><th>Type</th><th>Product</th><th>From</th><th>To</th><th class="num">Qty</th><th>Reference</th><th>By</th></tr></thead>
                <tbody>
                    @forelse ($movements as $m)
                        <tr>
                            <td class="nowrap">{{ \App\Support\Crm\India::ist($m->created_at, 'd M Y, h:i A') }}</td>
                            <td><span class="badge badge-gray">{{ $m->typeLabel() }}</span></td>
                            <td>{{ $m->product->name }}@if ($m->serials)<div class="muted small" title="{{ implode(', ', $m->serials) }}">{{ count($m->serials) }} serial(s): {{ \Illuminate\Support\Str::limit(implode(', ', $m->serials), 60) }}</div>@endif</td>
                            <td>{{ $m->from?->code ?? '—' }}</td>
                            <td>{{ $m->to?->code ?? ($m->type === 'dispatch' ? 'Customer' : '—') }}</td>
                            <td class="num {{ $m->quantity < 0 ? 'text-red-600' : '' }}">{{ $m->quantity }}</td>
                            <td class="small">{{ $m->reference }}<div class="muted">{{ $m->notes }}</div></td>
                            <td class="small">{{ $m->creator?->name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="empty">No movements yet.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $movements->links('admin.partials.pagination') }}
    </div>
@endsection
