@extends('admin.layouts.app')

@section('title', 'Quote approvals')

@php use App\Support\Crm\India; @endphp

@section('content')
    <div class="page-head">
        <div>
            <h1><x-admin.icon name="lock-closed" class="head-icon" /> Quote approvals</h1>
            <p class="page-sub">Quotes with non-standard T&Cs or below-floor prices submitted by sales or distributors (FR-2P-2). Oldest first.</p>
        </div>
    </div>

    @forelse ($pending as $quote)
        @include('admin.crm.quotes.partials.approval-panel', ['quote' => $quote])
    @empty
        <div class="card"><div class="card-body muted">Nothing is waiting for approval.</div></div>
    @endforelse

    <div class="card">
        <div class="card-header"><h2><x-admin.icon name="clock" /> Recent decisions</h2></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Quote</th><th>Lead</th><th>Requested by</th><th>Decision</th><th>Remarks</th><th>When</th></tr></thead>
                <tbody>
                    @forelse ($recent as $q)
                        <tr>
                            <td><a class="link" href="{{ route('admin.crm.quotes.show', $q) }}">{{ $q->label() }}</a><div class="muted small">{{ India::money($q->grand_total) }}</div></td>
                            <td><a class="link" href="{{ route('admin.crm.leads.show', $q->lead) }}">{{ $q->lead->reference }}</a></td>
                            <td>{{ $q->requester?->name ?? '—' }}</td>
                            <td><span class="badge {{ $q->approval_status === 'approved' ? 'badge-green' : 'badge-red' }}">{{ ucfirst($q->approval_status) }}</span>
                                <div class="muted small">{{ $q->approver?->name }}</div></td>
                            <td class="small">{{ $q->approval_remarks }}</td>
                            <td class="small">{{ India::ist($q->approved_at) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">No decisions yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
