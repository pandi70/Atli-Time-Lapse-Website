@props(['search' => '', 'placeholder' => 'Search...', 'label' => null])

@php
    // Accessible name for the search box, e.g. "Search products" (from the label prop or the placeholder).
    $searchLabel = $label ?? rtrim(\Illuminate\Support\Str::before($placeholder, ' by '), '.… ');
    $searchId = 'search-'.\Illuminate\Support\Str::slug($searchLabel ?: 'list');
@endphp

<form method="GET" class="toolbar" role="search">
    @foreach (request()->only('status') as $keep => $value)
        <input type="hidden" name="{{ $keep }}" value="{{ $value }}">
    @endforeach
    <label for="{{ $searchId }}" class="sr-only">{{ $searchLabel }}</label>
    <input type="search" id="{{ $searchId }}" name="search" value="{{ $search }}" placeholder="{{ $placeholder }}" class="form-control">
    {{ $slot }}
    <button type="submit" class="btn btn-light"><x-admin.icon name="magnifying-glass" /> Search</button>
    @if ($search)
        <a href="{{ url()->current().(request('status') ? '?'.http_build_query(['status' => request('status')]) : '') }}" class="btn btn-light"><x-admin.icon name="x-mark" /> Clear</a>
    @endif
</form>
