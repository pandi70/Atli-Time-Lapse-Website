@props(['sla', 'compact' => false])
@if ($sla->status !== 'none')
    <span {{ $attributes->merge(['class' => 'badge sla-timer '.$sla->badgeClass()]) }}
        title="{{ $sla->kindLabel() }} SLA{{ $sla->limitMinutes ? ': '.\App\Support\Crm\India::duration($sla->elapsedMinutes).' of '.\App\Support\Crm\India::duration($sla->limitMinutes).' used ('.$sla->percent().'%)' : '' }}">
        @if ($sla->status === 'breached')<i class="fas fa-triangle-exclamation"></i>@elseif ($sla->status === 'paused')<i class="fas fa-pause"></i>@else<i class="fas fa-stopwatch"></i>@endif
        {{ $sla->label() }}
    </span>
@elseif (! $compact)
    <span class="muted small">—</span>
@endif
