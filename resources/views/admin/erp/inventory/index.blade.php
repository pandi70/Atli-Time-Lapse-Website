@extends('admin.layouts.app')

@section('title', 'Inventory')

@section('content')
    <x-admin.index-header icon="fa-warehouse" title="Inventory" subtitle="Live stock by location: Central Warehouse (Chennai) and distributor stock points.">
        <a href="{{ route('admin.erp.inventory.movements') }}" class="btn btn-light"><x-admin.icon name="list-bullet" /> Movement log</a>
        @can('inventory.manage')
            <a href="{{ route('admin.erp.inventory.create', 'in') }}" class="btn btn-primary"><x-admin.icon name="plus" /> Stock in</a>
            <a href="{{ route('admin.erp.inventory.create', 'transfer') }}" class="btn btn-light"><x-admin.icon name="arrows" /> Transfer</a>
        @endcan
        @can('inventory.adjust')
            <a href="{{ route('admin.erp.inventory.create', 'adjust') }}" class="btn btn-outline"><x-admin.icon name="pencil-square" /> Adjust</a>
        @endcan
    </x-admin.index-header>

    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Product</th>
                        @foreach ($locations as $loc)<th class="num" title="{{ $loc->name }}">{{ $loc->code }}@unless ($loc->is_active)<div class="muted small">inactive</div>@endunless</th>@endforeach
                        <th class="num">Total</th></tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        @php $row = $levels[$product->id] ?? collect(); @endphp
                        <tr>
                            <td><strong>{{ $product->name }}</strong> @if ($product->requires_serial)<span class="badge badge-gray">S/N</span>@endif
                                <div class="muted small">{{ $product->sku }}</div></td>
                            @foreach ($locations as $loc)
                                @php $q = (int) ($row[$loc->id] ?? 0); @endphp
                                <td class="num {{ $q === 0 ? 'muted' : '' }}">{{ $q }}</td>
                            @endforeach
                            <td class="num"><strong>{{ $row->sum() }}</strong></td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $locations->count() + 2 }}"><div class="empty"><x-admin.icon name="fa-warehouse" />No stock yet. Start with “Stock in”.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2><x-admin.icon name="map" /> Stock locations</h2></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Code</th><th>Name</th><th>Type</th><th>Distributor</th><th>State</th><th>Status</th>@can('inventory.manage')<th></th>@endcan</tr></thead>
                <tbody>
                    @foreach ($locations as $loc)
                        <tr>
                            <td><strong>{{ $loc->code }}</strong></td>
                            <td>{{ $loc->name }}<div class="muted small">{{ $loc->address }}</div></td>
                            <td>{{ $loc->type === 'warehouse' ? 'Warehouse' : 'Distributor stock' }}</td>
                            <td>{{ $loc->distributor?->company_name ?? '—' }}</td>
                            <td>{{ $loc->state?->name ?? '—' }}</td>
                            <td><span class="badge {{ $loc->is_active ? 'badge-green' : 'badge-gray' }}">{{ $loc->is_active ? 'Active' : 'Inactive' }}</span></td>
                            @can('inventory.manage')
                                <td style="text-align:right">
                                    <form method="POST" action="{{ route('admin.erp.locations.update', $loc) }}" class="inline">@csrf @method('PUT')
                                        @foreach (['code', 'name', 'type', 'distributor_id', 'state_id', 'address'] as $f)<input type="hidden" name="{{ $f }}" value="{{ $loc->{$f} }}">@endforeach
                                        <input type="hidden" name="is_active" value="{{ $loc->is_active ? 0 : 1 }}">
                                        <button class="btn btn-light btn-sm">{{ $loc->is_active ? 'Deactivate' : 'Activate' }}</button>
                                    </form>
                                </td>
                            @endcan
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @can('inventory.manage')
            <form method="POST" action="{{ route('admin.erp.locations.store') }}" class="card-body grid gap-3 sm:grid-cols-6 border-t">
                @csrf
                <div><label class="form-label">Code</label><input name="code" class="form-control" required maxlength="20" placeholder="e.g. KA-STK" value="{{ old('code') }}" style="text-transform:uppercase"></div>
                <div class="sm:col-span-2"><label class="form-label">Name</label><input name="name" class="form-control" required maxlength="150" value="{{ old('name') }}"></div>
                <div><label class="form-label">Type</label><select name="type" class="form-control"><option value="warehouse">Warehouse</option><option value="distributor" @selected(old('type') === 'distributor')>Distributor stock</option></select></div>
                <div><label class="form-label">Distributor</label><select name="distributor_id" class="form-control"><option value="">—</option>@foreach ($distributors as $d)<option value="{{ $d->id }}">{{ $d->company_name }}</option>@endforeach</select></div>
                <div><label class="form-label">State</label><select name="state_id" class="form-control"><option value="">—</option>@foreach ($states as $st)<option value="{{ $st->id }}">{{ $st->name }}</option>@endforeach</select></div>
                <div class="sm:col-span-5"><label class="form-label">Address</label><input name="address" class="form-control" maxlength="500" value="{{ old('address') }}"></div>
                <div class="flex items-end"><button class="btn btn-primary btn-sm"><x-admin.icon name="plus" /> Add location</button></div>
                @foreach (['code', 'name', 'distributor_id'] as $f)@error($f)<p class="text-red-600 small sm:col-span-6">{{ $message }}</p>@enderror @endforeach
            </form>
        @endcan
    </div>
@endsection
