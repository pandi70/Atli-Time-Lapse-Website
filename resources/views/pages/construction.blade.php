@extends('layouts.site', ['title' => 'Construction & Real Estate'])

@section('content')
    <x-page-hero eyebrow="Industry · Construction & Real Estate" title="Document the build, one frame at a time"
        lead="Professional construction time-lapse, from 4G remote site monitoring to 4K progress films. ATLI turns months of site work into minutes of footage your team, clients and buyers can actually watch.">
        <div class="mt-10 flex flex-wrap gap-4">
            <a href="{{ route('choose-camera') }}" class="rounded-full bg-brand-400 px-7 py-3 text-sm font-semibold text-ink hover:bg-brand-300">Find the right camera</a>
            <a href="{{ route('request-quote') }}" class="rounded-full border border-stone-700 px-7 py-3 text-sm font-medium text-stone-200 hover:border-stone-500">Request a quote</a>
        </div>
    </x-page-hero>

    <section class="mx-auto max-w-7xl px-6 py-24">
        <div class="mx-auto max-w-2xl text-center">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-700">Why time-lapse on site</p>
            <h2 class="mt-4 font-display text-3xl tracking-tight text-stone-900">One camera, three jobs</h2>
        </div>
        <div class="mt-14 grid gap-8 md:grid-cols-3">
            @foreach ([
                ['clipboard-document-check', 'Track progress & settle disputes', 'A timestamped visual record verifies work quality and sequence, and gives you evidence when claims, delays or structural questions come up.'],
                ['eye', 'Monitor the site remotely', 'Check progress from the office or on your phone, plan deliveries and resources, and keep an eye on safety, with far fewer site visits.'],
                ['megaphone', 'Market the project', 'Real-estate developers and contractors use 4K progress films for buyer updates, launch events, social media and winning future bids.'],
            ] as [$icon, $heading, $text])
                <div class="rounded-2xl border border-stone-200 p-7">
                    <div class="flex size-11 items-center justify-center rounded-full bg-brand-50 text-brand-800">
                        <x-dynamic-component :component="'heroicon-o-'.$icon" class="size-5" />
                    </div>
                    <h3 class="mt-5 font-display text-lg text-stone-900">{{ $heading }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-stone-600">{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="border-y border-stone-200 bg-stone-50 py-24">
        <div class="mx-auto max-w-7xl px-6">
            <h2 class="font-display text-3xl tracking-tight text-stone-900">Built for the jobsite</h2>
            <div class="mt-12 grid gap-x-10 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    ['shield-check', 'Rugged & weatherproof', 'IP67 aluminium-alloy housing rated for monsoon rain, dust and -10°C to 50°C.'],
                    ['signal', 'Remote site management', 'Live view, settings and downloads through ATLI Cam+ (mobile) and ATLI Desk (PC/Mac).'],
                    ['film', 'High-impact 4K', 'The camera assembles the time-lapse video in-camera; no editing needed to get a usable film.'],
                    ['cloud-arrow-up', 'Redundant data storage', 'microSD up to 512 GB on the camera, plus automatic upload to Google Drive or your own FTP server.'],
                    ['users', 'Multi-user collaboration', 'Share a camera with project managers, clients and consultants, each with their own login.'],
                    ['bell-alert', 'Instant alerts', 'Get notified about power cuts, low battery or storage problems before you lose footage.'],
                ] as [$icon, $heading, $text])
                    <div class="flex gap-4">
                        <x-dynamic-component :component="'heroicon-o-'.$icon" class="mt-1 size-5 shrink-0 text-brand-700" />
                        <div>
                            <h3 class="font-medium text-stone-900">{{ $heading }}</h3>
                            <p class="mt-1 text-sm leading-relaxed text-stone-600">{{ $text }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-6 py-24">
        <h2 class="font-display text-3xl tracking-tight text-stone-900">Choose your ATL Series camera</h2>
        <div class="mt-10 grid gap-6 md:grid-cols-3">
            @foreach ([
                ['Remote Pro', 'ATL4500G', 'atl4500g', '4K with its own 4G LTE connection for sites without Wi-Fi.'],
                ['High Fidelity', 'ATL4500', 'atl4500', '4K over Wi-Fi for client-facing and marketing footage.'],
                ['The Workhorse', 'ATL3500', 'atl3500', '1080P over Wi-Fi. Best value for large-scale deployments.'],
            ] as [$tag, $name, $slug, $text])
                <a href="{{ route('products.show', $slug) }}" class="group rounded-2xl border border-stone-200 p-7 transition hover:border-brand-400">
                    <p class="text-xs font-semibold uppercase tracking-widest text-brand-700">{{ $tag }}</p>
                    <p class="mt-2 font-display text-2xl text-stone-900">{{ $name }}</p>
                    <p class="mt-3 text-sm text-stone-600">{{ $text }}</p>
                </a>
            @endforeach
        </div>
        <p class="mt-8 text-sm text-stone-600">
            No power on site? The <a href="{{ route('products.show', 'x500') }}" class="text-brand-700 underline">X500</a> runs on battery and solar.
            Powering an ATL4500 off-grid? Read the <a href="{{ route('faq') }}#solar" class="text-brand-700 underline">solar deployment guide</a>.
        </p>
    </section>

    <section class="bg-stone-950">
        <div class="mx-auto max-w-3xl px-6 py-24 text-center text-white">
            <h2 class="font-display text-3xl tracking-tight">See it on real projects</h2>
            <p class="mt-4 text-stone-400">Construction case studies and progress films shot on ATLI cameras.</p>
            <div class="mt-10 flex flex-wrap justify-center gap-4">
                <a href="{{ route('case-studies') }}" class="rounded-full bg-brand-400 px-7 py-3 text-sm font-semibold text-ink hover:bg-brand-300">Case studies</a>
                <a href="{{ route('gallery') }}" class="rounded-full border border-stone-700 px-7 py-3 text-sm font-medium text-stone-200 hover:border-stone-500">Construction gallery</a>
            </div>
        </div>
    </section>
@endsection
