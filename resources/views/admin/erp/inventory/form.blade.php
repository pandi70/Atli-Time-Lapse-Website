@extends('admin.layouts.app')

@php
    $titles = ['in' => 'Stock in', 'transfer' => 'Stock transfer', 'adjust' => 'Stock adjustment'];
    $subs = [
        'in' => 'Receive goods into a location. Serial-tracked cameras need one serial number per unit (paste, scan or upload a CSV).',
        'transfer' => 'Move stock between locations, e.g. Central Warehouse → distributor stock. Serial-tracked units move by serial number.',
        'adjust' => 'Central Admin only. Correct a count difference, damage or write-off. Use a negative quantity to remove stock.',
    ];
@endphp

@section('title', $titles[$mode])

@section('content')
    <div class="page-head">
        <div><h1><x-admin.icon name="fa-warehouse" class="head-icon" /> {{ $titles[$mode] }}</h1><p class="page-sub">{{ $subs[$mode] }}</p></div>
        <div class="page-actions"><a href="{{ route('admin.erp.inventory.index') }}" class="btn btn-outline"><x-admin.icon name="arrow-left" /> Inventory</a></div>
    </div>

    <form method="POST" action="{{ route('admin.erp.inventory.store', $mode) }}" enctype="multipart/form-data" class="card">
        @csrf
        <div class="card-body grid gap-4 sm:grid-cols-3">
            <div><label class="form-label">Product</label>
                <select name="product_id" class="form-control" required>
                    <option value="">Choose…</option>
                    @foreach ($products as $p)<option value="{{ $p->id }}" @selected((int) old('product_id') === $p->id)>{{ $p->name }}{{ $p->sku ? ' ('.$p->sku.')' : '' }}{{ $p->requires_serial ? ' · S/N' : '' }}</option>@endforeach
                </select>
                @error('product_id')<p class="text-red-600 small">{{ $message }}</p>@enderror</div>
            <div><label class="form-label">{{ $mode === 'transfer' ? 'From' : 'Location' }}</label>
                <select name="location_id" class="form-control" required>
                    @foreach ($locations as $loc)<option value="{{ $loc->id }}" @selected((int) old('location_id') === $loc->id)>{{ $loc->name }} ({{ $loc->code }})</option>@endforeach
                </select></div>
            @if ($mode === 'transfer')
                <div><label class="form-label">To</label>
                    <select name="to_location_id" class="form-control" required>
                        @foreach ($locations as $loc)<option value="{{ $loc->id }}" @selected((int) old('to_location_id') === $loc->id)>{{ $loc->name }} ({{ $loc->code }})</option>@endforeach
                    </select>
                    @error('to_location_id')<p class="text-red-600 small">{{ $message }}</p>@enderror</div>
            @endif
            <div><label class="form-label">Quantity{{ $mode === 'adjust' ? ' (+ / −)' : '' }}</label>
                <input type="number" name="quantity" class="form-control" required {{ $mode === 'adjust' ? 'min=-100000' : 'min=1' }} max="100000" value="{{ old('quantity') }}">
                @error('quantity')<p class="text-red-600 small">{{ $message }}</p>@enderror</div>
            @if ($mode !== 'adjust')
                <div><label class="form-label">{{ $mode === 'in' ? 'Supplier invoice / GRN ref.' : 'Reference' }}</label><input type="text" name="reference" maxlength="120" class="form-control" value="{{ old('reference') }}"></div>
            @endif
            <div class="sm:col-span-3"><label class="form-label">{{ $mode === 'adjust' ? 'Reason (required)' : 'Notes' }}</label>
                <input type="text" name="notes" maxlength="500" class="form-control" {{ $mode === 'adjust' ? 'required' : '' }} value="{{ old('notes') }}">
                @error('notes')<p class="text-red-600 small">{{ $message }}</p>@enderror</div>
            <div class="sm:col-span-2"><label class="form-label">Serial numbers (serial-tracked products only)</label>
                <textarea name="serials_text" rows="6" class="form-control" placeholder="One per line, or scan with a barcode reader">{{ old('serials_text') }}</textarea>
                @error('serials')<p class="text-red-600 small">{{ $message }}</p>@enderror</div>
            <div><label class="form-label">…or upload CSV</label><input type="file" name="serials_file" accept=".csv,.txt" class="form-control">
                <p class="help">First column = serial number. A header row is ignored.</p></div>
        </div>
        <div class="card-body"><button class="btn btn-primary"><x-admin.icon name="check" /> Save {{ strtolower($titles[$mode]) }}</button></div>
    </form>
@endsection
