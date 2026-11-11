@php
    // [label, url, active route pattern, heroicon, badge count]
    $navGroups = [
        'Main' => [
            ['Dashboard', route('admin.dashboard'), 'admin.dashboard', 'chart-pie', 0],
        ],
        'Catalogue' => [
            ['Products', route('admin.products.index'), 'admin.products.*', 'camera', 0],
            ['Categories', route('admin.categories.index'), 'admin.categories.*', 'squares-2x2', 0],
        ],
        'Leads' => [
            ['Quote Requests', route('admin.quote-requests.index'), 'admin.quote-requests.*', 'document-text', $newQuoteRequestsCount],
            ['Partner Applications', route('admin.partner-applications.index'), 'admin.partner-applications.*', 'briefcase', $newPartnerApplicationsCount],
        ],
        'Settings' => [
            ['Company Settings', route('admin.company-settings.edit'), 'admin.company-settings.*', 'building-office', 0],
            ['Email Configuration', route('admin.email-settings.edit'), 'admin.email-settings.*', 'envelope', 0],
            ['Regions', route('admin.regions.index'), 'admin.regions.*', 'globe-alt', 0],
        ],
    ];
@endphp

<aside class="sidebar" id="sidebar">
    <a href="{{ route('admin.dashboard') }}" class="sidebar-brand">
        <div class="brand-icon"><x-heroicon-s-camera /></div>
        <div class="brand-text">
            <strong>{{ $settings->company_name }}</strong>
            <small>Admin Panel</small>
        </div>
    </a>

    <nav class="sidebar-nav">
        @foreach ($navGroups as $group => $items)
            <div class="nav-label">{{ $group }}</div>
            @foreach ($items as [$label, $url, $pattern, $icon, $badge])
                <a href="{{ $url }}" class="nav-item {{ request()->routeIs($pattern) ? 'active' : '' }}">
                    <span class="nav-icon"><x-dynamic-component :component="'heroicon-o-'.$icon" /></span>
                    {{ $label }}
                    @if ($badge > 0)
                        <span class="badge-count">{{ $badge }}</span>
                    @endif
                </a>
            @endforeach
        @endforeach
    </nav>
</aside>
