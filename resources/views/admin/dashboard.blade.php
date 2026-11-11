@extends('admin.layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $hour = now()->hour;
        $greeting = $hour < 12 ? 'morning' : ($hour < 17 ? 'afternoon' : 'evening');
        // [label, value, heroicon, icon background, icon colour, link]
        $kpis = [
            ['Total products', $totalProducts, 'camera', '#e0f2fe', '#0369a1', route('admin.products.index')],
            ['Categories', $totalCategories, 'squares-2x2', '#ede9fe', '#6d28d9', route('admin.categories.index')],
            ['Featured on homepage', $featuredProducts, 'star', '#fef3c7', '#b45309', route('admin.products.index')],
            ['Hidden products', $inactiveProducts, 'eye-slash', '#f1f5f9', '#475569', route('admin.products.index')],
            ['New quote requests', $newQuoteRequestsCount, 'document-text', '#fee2e2', '#b91c1c', route('admin.quote-requests.index')],
            ['New partner applications', $newPartnerApplicationsCount, 'briefcase', '#dcfce7', '#15803d', route('admin.partner-applications.index')],
        ];
    @endphp

    <div class="page-head">
        <h1><x-heroicon-o-chart-pie class="head-icon" /> Good {{ $greeting }}, {{ strtok(auth()->user()->name ?? 'Admin', ' ') }}</h1>
        <div class="page-actions">
            <a href="{{ route('admin.categories.create') }}" class="btn btn-light"><x-heroicon-o-squares-2x2 /> Category</a>
            <a href="{{ route('admin.products.create') }}" class="btn btn-primary"><x-heroicon-o-plus /> Product</a>
        </div>
    </div>

    <div class="kpi-grid">
        @foreach ($kpis as [$label, $value, $icon, $bg, $fg, $url])
            <a class="kpi" href="{{ $url }}">
                <div class="stat-icon" style="background:{{ $bg }};color:{{ $fg }}"><x-dynamic-component :component="'heroicon-o-'.$icon" /></div>
                <div><strong>{{ $value }}</strong><span>{{ $label }}</span></div>
            </a>
        @endforeach
    </div>

    <div class="grid-2">
        <div class="card">
            <div class="card-header">
                <h2><x-heroicon-o-document-text /> Recent Quote Requests</h2>
                <a class="link small" href="{{ route('admin.quote-requests.index') }}">All {{ $totalQuoteRequests }}</a>
            </div>
            <div class="table-wrap">
                <table>
                    <tbody>
                        @forelse ($recentQuoteRequests as $quoteRequest)
                            <tr>
                                <td>
                                    <a class="link" href="{{ route('admin.quote-requests.edit', $quoteRequest) }}">{{ $quoteRequest->company_name }}</a>
                                    <div class="muted small">{{ $quoteRequest->first_name }} {{ $quoteRequest->last_name }} · {{ $quoteRequest->product?->name ?? 'General enquiry' }}</div>
                                </td>
                                <td class="muted small nowrap">{{ $quoteRequest->created_at->diffForHumans() }}</td>
                                <td><x-admin.status-badge :status="$quoteRequest->status" /></td>
                            </tr>
                        @empty
                            <tr><td><div class="empty"><x-heroicon-o-inbox />No quote requests yet.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2><x-heroicon-o-briefcase /> Recent Partner Applications</h2>
                <a class="link small" href="{{ route('admin.partner-applications.index') }}">All {{ $totalPartnerApplications }}</a>
            </div>
            <div class="table-wrap">
                <table>
                    <tbody>
                        @forelse ($recentPartnerApplications as $application)
                            <tr>
                                <td>
                                    <a class="link" href="{{ route('admin.partner-applications.edit', $application) }}">{{ $application->company_name }}</a>
                                    <div class="muted small">{{ $application->name }} · {{ $application->region }}</div>
                                </td>
                                <td class="muted small nowrap">{{ $application->created_at->diffForHumans() }}</td>
                                <td><x-admin.status-badge :status="$application->status" /></td>
                            </tr>
                        @empty
                            <tr><td><div class="empty"><x-heroicon-o-inbox />No partner applications yet.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
