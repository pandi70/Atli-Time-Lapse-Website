@props(['icon', 'title', 'count' => null, 'subtitle' => null, 'createRoute' => null, 'createLabel' => null])

<div class="page-head">
    <div>
        <h1>
            <x-admin.icon :name="$icon" class="head-icon" />
            {{ $title }}
            @if (! is_null($count))
                <small>({{ $count }})</small>
            @endif
        </h1>
        @if ($subtitle)
            <p class="page-sub">{{ $subtitle }}</p>
        @endif
    </div>

    @if ($createRoute || $slot->isNotEmpty())
        <div class="page-actions">
            {{ $slot }}
            @if ($createRoute)
                <a href="{{ $createRoute }}" class="btn btn-primary"><x-admin.icon name="plus" /> {{ $createLabel }}</a>
            @endif
        </div>
    @endif
</div>
