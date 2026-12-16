@props(['stage', 'short' => false])
@php
    $label = \App\Support\Crm\Pipeline::label($stage);
    // Short form for tables: "Under Review / Info Awaited" -> "Under Review", "Order Won (PO Received)" -> "Order Won".
    $text = $short ? trim(\Illuminate\Support\Str::before(\Illuminate\Support\Str::before($label, ' / '), ' (')) : $label;
@endphp
<span {{ $attributes->merge(['class' => 'stage-pill']) }} style="--c: {{ \App\Support\Crm\Pipeline::color($stage) }}" @if ($text !== $label) title="{{ $label }}" @endif>{{ $text }}</span>
