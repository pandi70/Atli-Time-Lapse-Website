@props(['eyebrow', 'title', 'lead' => null])

{{-- Compact dark header used above the public forms. --}}
<section class="bg-stone-950 text-white">
    <div class="mx-auto max-w-7xl px-6 py-7">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-300">{{ $eyebrow }}</p>
        <h1 class="mt-2 font-display text-3xl tracking-tight sm:text-4xl">{{ $title }}</h1>
        @if ($lead)
            <p class="mt-2 max-w-2xl text-sm text-stone-400 sm:text-base">{{ $lead }}</p>
        @endif
    </div>
</section>
