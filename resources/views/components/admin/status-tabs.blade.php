@props(['statuses', 'counts' => [], 'current' => '', 'total' => null])

{{-- Filter tabs: All / New / … with a count on each. Keeps the current search term. --}}
@php
    $query = request()->except(['status', 'page']);
    $total ??= array_sum($counts);
    $hasFilters = $current !== '' || filled(request('search'));
@endphp

<nav class="status-tabs" aria-label="Filter by status">
    <a href="{{ url()->current().($query ? '?'.http_build_query($query) : '') }}" class="{{ $current === '' ? 'active' : '' }}"
        @if ($current === '') aria-current="page" @endif>
        All <span class="tab-count">{{ $total }}</span>
    </a>
    @foreach ($statuses as $value => $label)
        <a href="{{ url()->current().'?'.http_build_query($query + ['status' => $value]) }}" class="{{ $current === $value ? 'active' : '' }}"
            @if ($current === $value) aria-current="page" @endif>
            {{ $label }} <span class="tab-count {{ $value === 'new' && ($counts[$value] ?? 0) > 0 ? 'hot' : '' }}">{{ $counts[$value] ?? 0 }}</span>
        </a>
    @endforeach
    @if ($hasFilters)
        <a href="{{ url()->current() }}" class="tab-reset" title="Show everything again">
            <x-admin.icon name="x-mark" /> Clear filters
        </a>
    @endif
</nav>
