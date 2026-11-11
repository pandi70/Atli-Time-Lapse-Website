@props(['icon', 'title', 'count' => null, 'createRoute' => null, 'createLabel' => null])

<div class="page-head">
    <h1>
        <x-dynamic-component :component="'heroicon-o-'.$icon" class="head-icon" />
        {{ $title }}
        @if (! is_null($count))
            <small>({{ $count }})</small>
        @endif
    </h1>

    @if ($createRoute || $slot->isNotEmpty())
        <div class="page-actions">
            {{ $slot }}
            @if ($createRoute)
                <a href="{{ $createRoute }}" class="btn btn-primary"><x-heroicon-o-plus /> {{ $createLabel }}</a>
            @endif
        </div>
    @endif
</div>
