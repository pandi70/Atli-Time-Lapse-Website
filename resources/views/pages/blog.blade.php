@extends('layouts.site', ['title' => 'Blog'])

@php
    $posts = [
        ['Best practices', 'How to choose the best timelapse interval', 'The one rule every interval must follow, suggested settings by subject, and the formula for working out your final video length.', route('faq').'#interval'],
        ['Best practices', 'How to calculate power consumption', 'Size a battery or power supply for an off-grid time-lapse, with real figures for each ATLI camera.', route('faq').'#power'],
        ['Best practices', 'Solar power deployment for the ATL4500 series', 'The panel, LiFePO4 battery and MPPT controller you need to run a 4K construction camera indefinitely.', route('faq').'#solar'],
        ['Buying guide', 'ATL4500G vs ATL4500 vs ATL3500', 'Which ATL Series camera fits your site: 4G or Wi-Fi, 4K or 1080P.', route('compare')],
        ['Tutorial', 'Setting up your ATLI camera in six steps', 'From unboxing to your first scheduled shoot.', route('setup')],
        ['Case studies', 'Construction time-lapse projects shot on ATLI', 'Campus builds, infrastructure retrofits, schools and silos.', route('case-studies')],
    ];
@endphp

@section('content')
    <x-page-hero eyebrow="Blog" title="Time-lapse guides & stories"
        lead="Practical guides, buying advice and project stories from the ATLI India team." />

    <section class="mx-auto max-w-7xl px-6 py-20">
        <div class="grid gap-8 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($posts as [$tag, $heading, $excerpt, $url])
                <a href="{{ $url }}" class="group flex flex-col rounded-2xl border border-stone-200 p-7 transition hover:border-brand-400">
                    <p class="text-xs font-semibold uppercase tracking-widest text-brand-700">{{ $tag }}</p>
                    <h2 class="mt-3 font-display text-xl text-stone-900">{{ $heading }}</h2>
                    <p class="mt-3 flex-1 text-sm leading-relaxed text-stone-600">{{ $excerpt }}</p>
                    <span class="mt-6 inline-flex items-center gap-1 text-sm font-medium text-brand-700">Read <x-heroicon-o-arrow-right class="size-4 transition group-hover:translate-x-1" /></span>
                </a>
            @endforeach
        </div>
    </section>
@endsection
