@extends('admin.layouts.app')

@section('title', $note->label())

@php use App\Support\Crm\India; @endphp

@section('content')
    <div class="page-head">
        <div>
            <h1><x-admin.icon name="fa-file-circle-minus" class="head-icon" /> {{ $note->label() }}
                @if ($note->isDraft())<span class="badge badge-yellow">Draft</span>@else<span class="badge badge-gray"><x-admin.icon name="lock-closed" /> Finalised</span>@endif</h1>
            <p class="page-sub">{{ $note->typeLabel() }} against <a class="link" href="{{ route('admin.erp.invoices.show', $note->invoice) }}">{{ $note->invoice->invoice_number }}</a>
                · {{ $note->invoice->buyer_name }} · {{ $note->reason }}</p>
        </div>
        <div class="page-actions">
            @unless ($note->isDraft())
                <a href="{{ route('admin.erp.notes.pdf', $note) }}" target="_blank" class="btn btn-light"><x-admin.icon name="printer" /> PDF</a>
            @endunless
        </div>
    </div>

    <div class="card">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Item</th><th>HSN</th><th class="num">Qty</th><th class="num">Rate</th><th class="num">Taxable</th><th class="num">GST</th><th class="num">Total</th></tr></thead>
                <tbody>
                    @foreach ($note->items as $item)
                        <tr>
                            <td>{{ $item->name }}<div class="muted small">{{ $item->description }}</div></td>
                            <td class="small">{{ $item->hsn_sac }}</td>
                            <td class="num">{{ $item->quantity }}</td>
                            <td class="num">{{ India::money($item->unit_price) }}</td>
                            <td class="num">{{ India::money($item->taxable_value) }}</td>
                            <td class="num">{{ India::money($item->cgst + $item->sgst + $item->igst) }}</td>
                            <td class="num">{{ India::money($item->line_total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-body"><div class="qt-totals"><div class="grand"><span>{{ $note->typeLabel() }} total</span><span class="num">{{ India::money($note->grand_total) }}</span></div></div></div>
    </div>

    @if ($note->isDraft())
        @can('invoices.manage')
            <form method="POST" action="{{ route('admin.erp.notes.finalize', $note) }}" class="card">
                @csrf
                <div class="card-header"><h2><x-admin.icon name="lock-closed" /> Finalise</h2></div>
                <div class="card-body space-y-3">
                    @error('note')<p class="text-red-600 small">{{ $message }}</p>@enderror
                    @if ($note->restock)
                        <div><label class="form-label">Return goods to</label>
                            <select name="stock_location_id" class="form-control" style="max-width:360px">@foreach ($locations as $loc)<option value="{{ $loc->id }}">{{ $loc->name }}</option>@endforeach</select></div>
                        @foreach ($note->items as $item)
                            @if ($item->invoiceItem?->serials)
                                <div><label class="form-label">Returned serials of {{ $item->name }} ({{ $item->quantity }})</label>
                                    <textarea name="serials_text[{{ $item->id }}]" rows="2" class="form-control" placeholder="One per line. Invoiced: {{ implode(', ', $item->invoiceItem->serials) }}">{{ old('serials_text.'.$item->id) }}</textarea>
                                    @error('serials.'.$item->id)<p class="text-red-600 small">{{ $message }}</p>@enderror</div>
                            @endif
                        @endforeach
                    @endif
                    <p class="help">Finalising assigns the next {{ $note->type === 'debit' ? 'DN' : 'CN' }} number, locks the note and updates the invoice balance.</p>
                    <div class="flex gap-2">
                        <button class="btn btn-primary" onclick="return confirm('Finalise this note? It cannot be changed afterwards.')">Finalise {{ strtolower($note->typeLabel()) }}</button>
                    </div>
                </div>
            </form>
            <form method="POST" action="{{ route('admin.erp.notes.destroy', $note) }}">@csrf @method('DELETE')
                <button class="btn btn-outline btn-sm" onclick="return confirm('Delete this draft?')"><x-admin.icon name="trash" /> Delete draft</button></form>
        @endcan
    @endif
@endsection
