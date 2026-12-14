@extends('admin.layouts.app')

@section('title', 'Dispatch '.$order->so_number)

@section('content')
    <div class="page-head">
        <div>
            <h1><x-admin.icon name="fa-truck" class="head-icon" /> Dispatch against {{ $order->so_number }}</h1>
            <p class="page-sub">{{ $order->buyer_name }} · ship to {{ $order->shipping_address ?: $order->billing_address }}</p>
        </div>
        <div class="page-actions"><a href="{{ route('admin.erp.sales-orders.show', $order) }}" class="btn btn-outline"><x-admin.icon name="arrow-left" /> Order</a></div>
    </div>

    <form method="GET" class="card toolbar">
        <label class="form-label" style="margin:0">Dispatch from</label>
        <select name="location" class="form-control" onchange="this.form.submit()">
            @foreach ($locations as $loc)<option value="{{ $loc->id }}" @selected($loc->id === $location->id)>{{ $loc->name }} ({{ $loc->code }})</option>@endforeach
        </select>
        <span class="help">Stock and serial numbers below are for this location.</span>
    </form>

    <form method="POST" action="{{ route('admin.erp.dispatches.store', $order) }}" class="space-y-4">
        @csrf
        <input type="hidden" name="stock_location_id" value="{{ $location->id }}">

        <div class="card">
            <div class="card-header"><h2><x-admin.icon name="list-bullet" /> What is going out</h2></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Item</th><th class="num">To dispatch</th><th class="num">In stock here</th><th style="width:110px">Qty now</th><th>Serial numbers</th></tr></thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            @continue(! $item->isStockItem() || $item->toDispatch() === 0)
                            @php $inStock = (int) ($stock[$item->product_id] ?? 0); @endphp
                            <tr>
                                <td><strong>{{ $item->name }}</strong><div class="muted small">{{ $item->sku_code }}</div></td>
                                <td class="num">{{ $item->toDispatch() }}</td>
                                <td class="num {{ $inStock < $item->toDispatch() ? 'text-red-600' : '' }}">{{ $inStock }}</td>
                                <td><input type="number" name="qty[{{ $item->id }}]" class="form-control" min="0" max="{{ min($item->toDispatch(), $inStock) }}"
                                        value="{{ old('qty.'.$item->id, min($item->toDispatch(), $inStock)) }}">
                                    @error('qty.'.$item->id)<p class="text-red-600 small">{{ $message }}</p>@enderror</td>
                                <td>
                                    @if ($item->requires_serial)
                                        @php $available = $serials[$item->product_id] ?? collect(); @endphp
                                        @if ($available->isEmpty())
                                            <span class="muted small">No serials in stock at this location.</span>
                                        @else
                                            <div class="serial-picks" style="max-height:140px;overflow:auto;columns:2;font-size:.75rem">
                                                @foreach ($available as $sn)
                                                    <label class="block"><input type="checkbox" name="serials[{{ $item->id }}][]" value="{{ $sn->serial }}"
                                                        @checked(in_array($sn->serial, old('serials.'.$item->id, []), true))> {{ $sn->serial }}</label>
                                                @endforeach
                                            </div>
                                        @endif
                                        <textarea name="serials_text[{{ $item->id }}]" rows="2" class="form-control mt-1" placeholder="…or scan / paste serials, one per line">{{ old('serials_text.'.$item->id) }}</textarea>
                                        <p class="help">Tick or scan exactly the quantity being shipped.</p>
                                        @error('serials.'.$item->id)<p class="text-red-600 small">{{ $message }}</p>@enderror
                                    @else
                                        <span class="muted small">Not serial-tracked</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @error('dispatch')<div class="card-body text-red-600 small">{{ $message }}</div>@enderror
            @error('quantity')<div class="card-body text-red-600 small">{{ $message }}</div>@enderror
        </div>

        <div class="card">
            <div class="card-header"><h2><x-admin.icon name="fa-truck" /> Shipment details</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-4">
                <div><label class="form-label">Dispatch date</label><input type="date" name="dispatch_date" class="form-control" required max="{{ today()->toDateString() }}" value="{{ old('dispatch_date', today()->toDateString()) }}">
                    @error('dispatch_date')<p class="text-red-600 small">{{ $message }}</p>@enderror</div>
                <div><label class="form-label">Courier / transporter</label><input type="text" name="courier_name" class="form-control" maxlength="120" value="{{ old('courier_name') }}"></div>
                <div><label class="form-label">AWB / LR number</label><input type="text" name="awb_number" class="form-control" maxlength="80" value="{{ old('awb_number') }}"></div>
                <div><label class="form-label">Notes on challan</label><input type="text" name="notes" class="form-control" maxlength="1000" value="{{ old('notes') }}"></div>
            </div>
            <div class="card-body"><p class="help">Warranty for each serial starts on this dispatch date. Anything not shipped now stays backordered on the order.</p>
                <button class="btn btn-primary"><x-admin.icon name="check" /> Dispatch & create challan</button></div>
        </div>
    </form>
@endsection
