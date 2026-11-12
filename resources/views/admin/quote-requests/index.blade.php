@extends('admin.layouts.app')

@section('title', 'Quote Requests')

@section('content')
    <x-admin.index-header icon="document-text" title="Quote Requests" :count="$quoteRequests->total()"
        subtitle="Submitted through the Request a Quote form. Open a request to reply, add notes or change its status." />

    <div class="card">
        <x-admin.status-tabs :statuses="\App\Models\QuoteRequest::STATUSES" :counts="$statusCounts" :current="$status" />
        <x-admin.toolbar :search="$search" placeholder="Search company, name, email…">
            @if ($status)
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
        </x-admin.toolbar>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>#</th><th>Company</th><th>Contact</th><th>Product</th><th>Qty</th><th>Country</th><th>Status</th><th>Submitted</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($quoteRequests as $quoteRequest)
                        <tr>
                            <td class="muted">{{ $quoteRequests->firstItem() + $loop->index }}</td>
                            <td><a class="link" href="{{ route('admin.quote-requests.show', $quoteRequest) }}">{{ $quoteRequest->company_name }}</a></td>
                            <td>
                                {{ $quoteRequest->first_name }} {{ $quoteRequest->last_name }}
                                <div class="muted small">{{ $quoteRequest->business_email }}</div>
                            </td>
                            <td>
                                @if ($quoteRequest->product)
                                    <span class="badge badge-blue">{{ $quoteRequest->product->name }}</span>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td>{{ $quoteRequest->quantity ?? '—' }}</td>
                            <td class="muted">{{ $quoteRequest->country }}</td>
                            <td><x-admin.status-badge :status="$quoteRequest->status" /></td>
                            <td class="nowrap muted">{{ $quoteRequest->created_at->format('d M Y') }}</td>
                            <td class="nowrap" style="text-align:right">
                                <a href="{{ route('admin.quote-requests.show', $quoteRequest) }}" class="btn btn-light btn-sm" title="View details"><x-heroicon-o-eye /></a>
                                <x-admin.delete-button :action="route('admin.quote-requests.destroy', $quoteRequest)" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9"><div class="empty"><x-heroicon-o-document-text />No quote requests yet.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $quoteRequests->links('admin.partials.pagination') }}
    </div>
@endsection
