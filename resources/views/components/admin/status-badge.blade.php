@props(['status'])

@php
    $colors = [
        'new' => 'badge-yellow',
        'contacted' => 'badge-blue',
        'closed' => 'badge-green',
    ];
@endphp

<span class="badge {{ $colors[$status] ?? 'badge-gray' }}">{{ ucfirst($status) }}</span>
