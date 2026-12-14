@extends('admin.layouts.app')

@section('title', 'Credit & Debit Notes')

@php use App\Support\Crm\India; @endphp

@section('content')
    <x-admin.index-header icon="fa-file-circle-minus" title="Credit & debit notes" :count="$notes->total()" subtitle="Corrections to finalised invoices: returns, rate differences and extra charges. Raise one from the invoice page." />
    <div class="card">
        <form method="GET" class="toolbar">
            <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Note number, invoice number, customer…">
            <button class="btn btn-primary btn-sm">Search</button>
        </form>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Note</th><th>Type</th><th>Date</th><th>Invoice</th><th>Customer</th><th>Reason</th><th class="num">Value</th></tr></thead>
                <tbody>
                    @forelse ($notes as $n)
                        <tr>
                            <td><a class="link" href="{{ route('admin.erp.notes.show', $n) }}"><strong>{{ $n->label() }}</strong></a>
                                @if ($n->isDraft())<span class="badge badge-yellow">Draft</span>@endif</td>
                            <td><span class="badge {{ $n->type === 'credit' ? 'badge-green' : 'badge-purple' }}">{{ $n->typeLabel() }}</span></td>
                            <td>{{ $n->note_date->format('d M Y') }}</td>
                            <td><a class="link" href="{{ route('admin.erp.invoices.show', $n->invoice) }}">{{ $n->invoice->invoice_number }}</a></td>
                            <td>{{ $n->invoice->buyer_name }}</td>
                            <td class="small">{{ \Illuminate\Support\Str::limit($n->reason, 60) }}</td>
                            <td class="num">{{ India::money($n->grand_total) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty"><x-admin.icon name="fa-file-circle-minus" />No notes yet.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $notes->links('admin.partials.pagination') }}
    </div>
@endsection
