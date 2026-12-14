@props(['stage'])
<span {{ $attributes->merge(['class' => 'stage-pill']) }} style="--c: {{ \App\Support\Crm\Pipeline::color($stage) }}">{{ \App\Support\Crm\Pipeline::label($stage) }}</span>
