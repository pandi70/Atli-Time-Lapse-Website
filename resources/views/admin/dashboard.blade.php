@extends('admin.layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $hour = now()->hour;
        $greeting = $hour < 12 ? 'morning' : ($hour < 17 ? 'afternoon' : 'evening');
        $totalNew = array_sum($inboxCounts);
        $maxDay = max(1, max($activity['totals']));
        $last14 = array_sum($activity['totals']);
        $attention = array_filter([
            $catalogue['products'] - $catalogue['activeProducts'] > 0
                ? [($catalogue['products'] - $catalogue['activeProducts']).' product(s) hidden from the website', route('admin.products.index'), 'eye-slash'] : null,
            $productsMissingImage > 0
                ? [$productsMissingImage.' product(s) without a main image', route('admin.products.index'), 'photo'] : null,
            blank($settings->support_email)
                ? ['No support email set: form notifications fall back to the mail “from” address', route('admin.company-settings.edit'), 'envelope'] : null,
            blank($settings->mail_host)
                ? ['SMTP is not configured, so notification emails may not be delivered', route('admin.email-settings.edit'), 'exclamation-triangle'] : null,
        ]);
    @endphp

    {{-- Welcome banner --}}
    <section class="welcome">
        <div>
            <p class="welcome-date">{{ now()->format('l, d F Y') }}</p>
            <h1>Good {{ $greeting }}, {{ strtok(auth()->user()->name ?? 'Admin', ' ') }}</h1>
            <p class="welcome-sub">
                @if ($totalNew)
                    You have <strong>{{ $totalNew }} new {{ Str::plural('item', $totalNew) }}</strong> waiting in the inbox.
                @else
                    You're all caught up, with no new submissions waiting.
                @endif
                {{ $thisMonth }} {{ Str::plural('submission', $thisMonth) }} this month.
            </p>
        </div>
        <div class="welcome-actions">
            <a href="{{ route('admin.products.create') }}" class="btn btn-accent"><x-admin.icon name="plus" /> New product</a>
            <a href="{{ route('admin.categories.create') }}" class="btn btn-glass"><x-admin.icon name="squares-2x2" /> New category</a>
            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn btn-glass"><x-admin.icon name="arrow-top-right-on-square" /> View site</a>
        </div>
    </section>

    {{-- Inbox overview --}}
    <div class="section-head">
        <h2>Inbox</h2>
        <span class="muted small">New items need a reply or a status update</span>
    </div>
    <div class="inbox-kpis">
        @foreach ($inboxSources as $key => $source)
            @php $new = $inboxCounts[$key] ?? 0; @endphp
            <a class="inbox-kpi {{ $new ? 'has-new' : '' }}" style="--c:{{ $source['color'] }}"
               href="{{ route($source['route'].'.index', $new ? ['status' => 'new'] : []) }}">
                <span class="ik-icon"><x-admin.icon :name="$source['icon']" /></span>
                <span class="ik-label">{{ $source['label'] }}</span>
                <span class="ik-value">{{ $new }} <small>new</small></span>
                <span class="ik-total">{{ $inboxTotals[$key] }} total</span>
            </a>
        @endforeach
    </div>

    <div class="dash-grid">
        {{-- 14-day activity --}}
        <div class="card">
            <div class="card-header">
                <h2><x-admin.icon name="chart-bar" /> Submissions, last 14 days</h2>
                <span class="muted small">{{ $last14 }} total</span>
            </div>
            <div class="card-body">
                <div class="chart" role="img" aria-label="Submissions per day over the last 14 days">
                    @foreach ($activity['labels'] as $i => $label)
                        @php $dayTotal = $activity['totals'][$i]; @endphp
                        <div class="chart-col" title="{{ $label }}: {{ $dayTotal }} {{ Str::plural('submission', $dayTotal) }}">
                            <span class="chart-num">{{ $dayTotal ?: '' }}</span>
                            <div class="chart-bar" style="height: {{ round($dayTotal / $maxDay * 100) }}%">
                                @foreach ($activity['series'] as $key => $values)
                                    @if ($values[$i])
                                        <span style="flex: {{ $values[$i] }}; background: {{ $inboxSources[$key]['color'] }}"></span>
                                    @endif
                                @endforeach
                            </div>
                            <span class="chart-label">{{ $loop->last ? 'Today' : ($loop->index % 2 === 0 ? $label : '') }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="chart-legend">
                    @foreach ($inboxSources as $key => $source)
                        <span><i style="background: {{ $source['color'] }}"></i>{{ $source['label'] }}</span>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Catalogue + health --}}
        <div class="card">
            <div class="card-header">
                <h2><x-admin.icon name="cube" /> Website at a glance</h2>
            </div>
            <div class="glance">
                <a href="{{ route('admin.products.index', ['status' => 'active']) }}"><strong>{{ $catalogue['activeProducts'] }}</strong><span>Live products</span></a>
                <a href="{{ route('admin.products.index', ['status' => 'featured']) }}"><strong>{{ $catalogue['featuredProducts'] }}</strong><span>Featured</span></a>
                <a href="{{ route('admin.categories.index') }}"><strong>{{ $catalogue['categories'] }}</strong><span>Categories</span></a>
                <a href="{{ route('admin.regions.index') }}"><strong>{{ $catalogue['regions'] }}</strong><span>Active regions</span></a>
                <a href="{{ route('admin.users.index') }}"><strong>{{ $catalogue['admins'] }}</strong><span>Admin users</span></a>
                <a href="{{ route('admin.products.index') }}"><strong>{{ $catalogue['products'] }}</strong><span>All products</span></a>
            </div>
            <div class="attention">
                <h3>Needs attention</h3>
                @forelse ($attention as [$text, $url, $icon])
                    <a href="{{ $url }}" class="attention-item">
                        <x-admin.icon :name="$icon" /> <span>{{ $text }}</span> <x-admin.icon name="chevron-right" class="chev" />
                    </a>
                @empty
                    <p class="attention-ok"><x-admin.icon name="check-circle" /> Everything looks good.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Unified recent activity --}}
    <div class="card">
        <div class="card-header">
            <h2><x-admin.icon name="inbox-stack" /> Latest submissions</h2>
            <span class="muted small">Across all inboxes</span>
        </div>
        <div class="feed">
            @forelse ($recent as $entry)
                <a href="{{ $entry['url'] }}" class="feed-item {{ $entry['item']->isNew() ? 'is-new' : '' }}">
                    <span class="feed-icon" style="--c:{{ $entry['source']['color'] }}"><x-admin.icon :name="$entry['source']['icon']" /></span>
                    <span class="feed-text">
                        <span class="feed-title">{{ $entry['item']->inboxTitle() }}</span>
                        <span class="feed-sub">{{ $entry['source']['singular'] }} · {{ $entry['item']->inboxSubtitle() }}</span>
                    </span>
                    <x-admin.status-badge :status="$entry['item']->status" :label="$entry['item']->statusLabel()" />
                    <span class="muted small nowrap feed-time">{{ $entry['item']->created_at->diffForHumans() }}</span>
                </a>
            @empty
                <div class="empty"><x-admin.icon name="inbox" />Nothing yet. Submissions from the website forms will appear here.</div>
            @endforelse
        </div>
    </div>
@endsection
