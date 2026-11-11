@extends('layouts.site', ['title' => 'Case Studies'])

@php
    // Projects shot on ATLI cameras worldwide (source: atlitimelapse.com). Add ATLI India projects here as they complete.
    $cases = [
        ['Huawei Campus Construction', 'ATL4500', 'Shenzhen, China', 'Round-the-clock documentation of a large corporate campus build, with the camera running 24/7 through the full construction programme.', 'https://www.youtube.com/watch?v=qvpSszbUIJQ'],
        ['Municipal Infrastructure Retrofit', 'ATL4500G', 'Public works', 'A year-long infrastructure upgrade recorded over 4G, on a site with no Wi-Fi, uploading automatically for the project team.', 'https://youtu.be/EgDl_-LQdN4'],
        ['Avianca Cargo Fleet Renewal', 'ATL4500', 'Aviation hangar', 'Client-submitted footage: the camera ran autonomously for two weeks to capture an aircraft fleet renewal. Credit: LandLocked Aviation.', 'https://www.youtube.com/watch?v=QV2cyb-71XU'],
        ['National Games Stage Build', 'ATL4500', 'Shenzhen Bay, China', 'Official documentation of the stage construction for a national sporting event.', null],
        ['Slipform Grain Silos', 'ATL3500', 'National grain reserve', 'A 450-day record of slipform silo construction, captured for the client\'s digital project archive.', null],
        ['Nanning Elementary School', 'ATL3500', 'Guangxi, China', 'A teaching block captured from groundbreaking to student-ready in just over 150 days.', null],
        ['Steel Structure Lifting', 'ATL3500', 'Zhanjiang Art & Culture Center', 'The lifting of a curved steel gallery structure, used both for site monitoring and as an architectural showcase.', null],
    ];
@endphp

@section('content')
    <x-page-hero eyebrow="Solutions · Case studies" title="Time-lapse case studies"
        lead="Real construction projects documented with ATLI cameras: which model was used, how it was deployed, and what it delivered." />

    <section class="mx-auto max-w-7xl px-6 py-20">
        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($cases as [$name, $model, $where, $summary, $video])
                <article class="flex flex-col rounded-2xl border border-stone-200 p-7">
                    <p class="text-xs font-semibold uppercase tracking-widest text-stone-500">{{ $where }}</p>
                    <h2 class="mt-2 font-display text-xl text-stone-900">{{ $name }}</h2>
                    <p class="mt-3 flex-1 text-sm leading-relaxed text-stone-600">{{ $summary }}</p>
                    <div class="mt-6 flex items-center justify-between text-sm">
                        <a href="{{ route('products.show', strtolower($model)) }}" class="rounded-full bg-stone-100 px-3 py-1 text-xs font-medium text-stone-700 hover:bg-stone-200">Shot on {{ $model }}</a>
                        @if ($video)
                            <a href="{{ $video }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-medium text-brand-700 hover:text-brand-800">Watch <x-heroicon-o-play class="size-4" /></a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-16 rounded-2xl bg-stone-50 p-8 sm:flex sm:items-center sm:justify-between">
            <div>
                <h2 class="font-display text-xl text-stone-900">Running a project in India?</h2>
                <p class="mt-2 text-sm text-stone-600">We'd love to feature it. Tell us about your site and we'll help plan the camera position, power and connectivity.</p>
            </div>
            <a href="{{ route('service') }}" class="mt-5 inline-flex shrink-0 rounded-full bg-brand-400 px-6 py-2.5 text-sm font-semibold text-ink hover:bg-brand-300 sm:mt-0">Talk to our team</a>
        </div>
    </section>
@endsection
