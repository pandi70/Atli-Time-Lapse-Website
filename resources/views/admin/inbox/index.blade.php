@extends('admin.layouts.app')

@section('title', $source['label'])

@section('content')
    <x-admin.index-header :icon="$source['icon']" :title="$source['label']" :count="$items->total()"
        subtitle="Submitted through the website. Open an item to reply, add notes or change its status." />

    <div class="card">
        <x-admin.status-tabs :statuses="$statuses" :counts="$statusCounts" :current="$status" />
        <x-admin.toolbar :search="$search" placeholder="Search {{ strtolower($source['label']) }}…">
            @if ($status)
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
        </x-admin.toolbar>

        <div class="inbox-list">
            @forelse ($items as $item)
                <div class="inbox-row {{ $item->isNew() ? 'is-new' : '' }}">
                    <a href="{{ route($source['route'].'.show', $item) }}" class="inbox-main">
                        <span class="inbox-avatar" style="--c:{{ $source['color'] }}">{{ strtoupper(mb_substr($item->name, 0, 1)) }}</span>
                        <span class="inbox-text">
                            <span class="inbox-title">{{ $item->inboxTitle() }}</span>
                            <span class="inbox-sub">{{ $item->inboxSubtitle() }}</span>
                            @if ($snippet = $item->inboxSnippet())
                                <span class="inbox-snippet">{{ $snippet }}</span>
                            @endif
                        </span>
                    </a>
                    <div class="inbox-meta">
                        <x-admin.status-badge :status="$item->status" :label="$item->statusLabel()" />
                        <span class="muted small nowrap" title="{{ $item->created_at->format('d M Y, H:i') }}">{{ $item->created_at->diffForHumans() }}</span>
                    </div>
                    <div class="inbox-actions">
                        <a href="{{ route($source['route'].'.show', $item) }}#reply" class="btn btn-light btn-sm" title="Reply by email"><x-heroicon-o-envelope /></a>
                        <a href="{{ route($source['route'].'.show', $item) }}" class="btn btn-light btn-sm" title="View details"><x-heroicon-o-eye /></a>
                        <x-admin.delete-button :action="route($source['route'].'.destroy', $item)" />
                    </div>
                </div>
            @empty
                <div class="empty">
                    <x-dynamic-component :component="'heroicon-o-'.$source['icon']" />
                    @if ($search || $status)
                        Nothing matches this filter.
                    @else
                        No {{ strtolower($source['label']) }} yet. New submissions from the website will appear here.
                    @endif
                </div>
            @endforelse
        </div>
        {{ $items->links('admin.partials.pagination') }}
    </div>
@endsection
