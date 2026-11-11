@props(['eyebrow' => null, 'title', 'lead' => null])

<section class="relative isolate overflow-hidden bg-ink text-white">
    <div class="bg-grid pointer-events-none absolute inset-0 -z-10 [mask-image:radial-gradient(ellipse_at_top_left,black_20%,transparent_70%)]"></div>
    <div class="pointer-events-none absolute -top-40 -left-24 -z-10 size-[34rem] rounded-full bg-brand-400/15 blur-3xl"></div>

    <div @class([
        'mx-auto max-w-7xl px-6 pt-20 pb-20 sm:pt-28 sm:pb-24',
        'grid items-center gap-16 lg:grid-cols-12' => isset($aside),
    ])>
        <div @class(['lg:col-span-7' => isset($aside)])>
            @if ($eyebrow)
                <p class="eyebrow flex items-center gap-3 text-brand-300">
                    <span class="h-px w-8 bg-brand-400"></span>{{ $eyebrow }}
                </p>
            @endif
            <h1 class="mt-6 max-w-4xl font-display text-4xl font-semibold leading-[1.05] sm:text-6xl">{{ $title }}</h1>
            @if ($lead)
                <p class="mt-6 max-w-2xl text-lg leading-relaxed text-stone-400">{{ $lead }}</p>
            @endif
            {{ $slot }}
        </div>
        @isset($aside)
            <div class="lg:col-span-5">{{ $aside }}</div>
        @endisset
    </div>
    <div class="h-px bg-gradient-to-r from-transparent via-white/15 to-transparent"></div>
</section>
