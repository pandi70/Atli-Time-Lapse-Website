@props(['status', 'label' => null])

@php
    $colors = [
        'new' => 'badge-yellow',
        'contacted' => 'badge-blue',
        'in_progress' => 'badge-blue',
        'replied' => 'badge-blue',
        'resolved' => 'badge-green',
        'verified' => 'badge-green',
        'closed' => 'badge-gray',
        'rejected' => 'badge-red',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'badge badge-dot '.($colors[$status] ?? 'badge-gray')]) }}>{{ $label ?? ucfirst(str_replace('_', ' ', $status)) }}</span>
