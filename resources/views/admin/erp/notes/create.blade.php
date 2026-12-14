@extends('admin.layouts.app')

@section('title', ucfirst($type).' note')

@php use App\Support\Crm\India; $mode = old('mode', $type === 'debit' ? 'amount' : 'items'); @endphp

@section('content')
    <div class="page-head">
        <div>
            <h1><x-admin.icon name="fa-file-circle-minus" class="head-icon" /> New {{ $type }} note</h1>
            <p class="page-sub">Against <a class="link" href="{{ route('admin.erp.invoices.show', $invoice) }}">{{ $invoice->invoice_number }}</a>
                · {{ $invoice->buyer_name }} · invoice total {{ India::money($invoice->grand_total) }}</p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.erp.notes.store', $invoice) }}" class="space-y-4">
        @csrf
        <input type="hidden" name="type" value="{{ $type }}">

        @if ($type === 'credit')
            <div class="card toolbar">
                <label class="small"><input type="radio" name="mode" value="items" @checked($mode === 'items') onchange="document.querySelectorAll('[data-mode]').forEach(el => el.hidden = el.dataset.mode !== this.value)"> Return / cancel quantities</label>
                <label class="small"><input type="radio" name="mode" value="amount" @checked($mode === 'amount') onchange="document.querySelectorAll('[data-mode]').forEach(el => el.hidden = el.dataset.mode !== this.value)"> Value adjustment (rate difference, discount)</label>
            </div>
        @else
            <input type="hidden" name="mode" value="amount">
        @endif

        @if ($type === 'credit')
            <div class="card" data-mode="items" @if ($mode !== 'items') hidden @endif>
                <div class="card-header"><h2><x-admin.icon name="list-bullet" /> Quantities to credit</h2></div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Item</th><th class="num">Invoiced</th><th class="num">Still creditable</th><th class="num">Rate</th><th style="width:110px">Qty</th></tr></thead>
                        <tbody>
                            @foreach ($invoice->items as $item)
                                <tr>
                                    <td>{{ $item->name }}@if ($item->serials)<div class="muted small">S/N: {{ implode(', ', $item->serials) }}</div>@endif</td>
                                    <td class="num">{{ $item->quantity }}</td>
                                    <td class="num">{{ $creditable[$item->id] }}</td>
                                    <td class="num">{{ India::money($item->unit_price) }}</td>
                                    <td><input type="number" name="qty[{{ $item->id }}]" min="0" max="{{ $creditable[$item->id] }}" value="{{ old('qty.'.$item->id, 0) }}" class="form-control">
                                        @error('qty.'.$item->id)<p class="text-red-600 small">{{ $message }}</p>@enderror</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-body"><label class="small"><input type="checkbox" name="restock" value="1" @checked(old('restock'))> Goods are physically coming back: put them back into stock when finalised</label>
                    @error('qty')<p class="text-red-600 small">{{ $message }}</p>@enderror</div>
            </div>
        @endif

        <div class="card" data-mode="amount" @if ($mode !== 'amount') hidden @endif>
            <div class="card-header"><h2><x-admin.icon name="currency-rupee" /> {{ $type === 'debit' ? 'Additional charge' : 'Adjustment' }}</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-4">
                <div class="sm:col-span-2"><label class="form-label">Description</label><input type="text" name="description" maxlength="200" class="form-control" value="{{ old('description') }}" placeholder="{{ $type === 'debit' ? 'e.g. Freight charges' : 'e.g. Price difference on ATL4500G' }}"></div>
                <div><label class="form-label">Taxable amount (₹)</label><input type="number" name="amount" min="0" step="0.01" class="form-control" value="{{ old('amount') }}">
                    @error('amount')<p class="text-red-600 small">{{ $message }}</p>@enderror</div>
                <div><label class="form-label">GST rate</label><select name="gst_rate" class="form-control">@foreach ([18, 28, 12, 5, 0] as $r)<option value="{{ $r }}" @selected((int) old('gst_rate', 18) === $r)>{{ $r }}%</option>@endforeach</select></div>
                <div><label class="form-label">HSN / SAC</label><input type="text" name="hsn_sac" maxlength="8" class="form-control" value="{{ old('hsn_sac', $invoice->items->first()?->hsn_sac) }}"></div>
            </div>
        </div>

        <div class="card">
            <div class="card-body space-y-3">
                <div><label class="form-label">Reason (printed on the note)</label><input type="text" name="reason" required minlength="5" maxlength="300" class="form-control" value="{{ old('reason') }}">
                    @error('reason')<p class="text-red-600 small">{{ $message }}</p>@enderror</div>
                <button class="btn btn-primary">Create draft {{ $type }} note</button>
                <a href="{{ route('admin.erp.invoices.show', $invoice) }}" class="btn btn-outline">Cancel</a>
            </div>
        </div>
    </form>
@endsection
