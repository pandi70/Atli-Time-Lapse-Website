@extends('admin.layouts.app')

@section('title', 'New PO — choose lead')

@php use App\Support\Crm\India; @endphp

@section('content')
    <div class="page-head">
        <div>
            <h1><x-admin.icon name="document-check" class="head-icon" /> New purchase order</h1>
            <p class="page-sub">Step 1 of 2: choose the lead the customer's PO is for. Only open leads with a quote sent to the customer are listed.</p>
        </div>
        <div class="page-actions"><a href="{{ route('admin.crm.purchase-orders.index') }}" class="btn btn-outline"><x-admin.icon name="arrow-left" /> Back</a></div>
    </div>

    <div class="card">
        <form method="GET" class="list-head" role="search">
            <div class="list-search">
                <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Search lead ID, company or contact…" aria-label="Search leads" autofocus>
                <button type="submit" class="btn btn-light"><x-admin.icon name="magnifying-glass" /> Search</button>
                @if ($search !== '')<a href="{{ url()->current() }}" class="btn btn-light"><x-admin.icon name="x-mark" /> Clear</a>@endif
            </div>
        </form>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Lead</th><th>Customer</th><th>Contact</th><th>Stage</th><th>Quote</th><th class="num">Quote value</th><th></th></tr></thead>
                <tbody>
                    @forelse ($leads as $lead)
                        @php $quote = $lead->quotes->first(); $url = route('admin.crm.purchase-orders.create', [$lead, 'from' => 'list']); @endphp
                        <tr data-href="{{ $url }}" title="Record the PO for {{ $lead->reference }}">
                            <td><strong>{{ $lead->reference }}</strong></td>
                            <td>{{ $lead->account?->name ?? $lead->company_name }}</td>
                            <td>{{ $lead->contact_name }}</td>
                            <td><x-crm.stage :stage="$lead->stage" short /></td>
                            <td>{{ $quote->label() }}{{ $lead->quotes->count() > 1 ? ' (+'.($lead->quotes->count() - 1).' older)' : '' }}</td>
                            <td class="num">{{ India::money($quote->grand_total) }}</td>
                            <td style="text-align:right" class="nowrap"><a href="{{ $url }}" class="btn btn-sm btn-primary">Select <x-admin.icon name="chevron-right" /></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty"><x-admin.icon name="document-check" />
                            @if ($search !== '') No open lead with a sent quote matches “{{ $search }}”.
                            @else No open leads with a sent quote. Send a quote from the lead first, then record its PO here. @endif
                        </div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $leads->links('admin.partials.pagination') }}
    </div>
@endsection
