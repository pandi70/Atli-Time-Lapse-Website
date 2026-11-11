@props(['search' => '', 'placeholder' => 'Search...'])

<form method="GET" class="toolbar">
    <input type="search" name="search" value="{{ $search }}" placeholder="{{ $placeholder }}" class="form-control">
    {{ $slot }}
    <button type="submit" class="btn btn-light"><x-heroicon-o-magnifying-glass /> Search</button>
    @if ($search)
        <a href="{{ url()->current() }}" class="btn btn-light"><x-heroicon-o-x-mark /> Clear</a>
    @endif
</form>
