@extends('layouts.site', ['title' => 'Why ATLI'])

@section('content')

    <x-page-hero eyebrow="ATLI India · Why ATLI" title="Time-lapse. Simplified."
        lead="Professional time-lapse should be accessible, reliable and effortless. ATLI builds the cameras, apps and services that make it so, and ATLI India brings them to construction, real-estate and research projects across the country.">
        <div class="mt-10 flex flex-wrap gap-4">
            <a href="{{ route('products.index') }}" class="rounded-full bg-brand-400 px-7 py-3 text-sm font-semibold text-ink hover:bg-brand-300">Explore cameras</a>
            <a href="{{ route('choose-camera') }}" class="rounded-full border border-stone-700 px-7 py-3 text-sm font-medium text-stone-200 hover:border-stone-500">Need help choosing?</a>
        </div>

        <x-slot:aside>
            <div class="relative mx-auto max-w-md pr-10 pb-10 lg:max-w-none">
                {{-- Main camera on site --}}
                <a href="{{ route('products.show', 'atl4500') }}" class="group relative block overflow-hidden rounded-[2rem] ring-1 ring-white/10 shadow-2xl shadow-black/60">
                    <img src="{{ asset('storage/products/atli/atl4500.webp') }}" alt="ATL4500 construction time-lapse camera on site" class="aspect-[4/5] w-full object-cover object-[30%_center] transition duration-700 group-hover:scale-105" fetchpriority="high">
                    <div class="absolute inset-0 bg-gradient-to-t from-ink via-ink/20 to-transparent"></div>
                    <div class="absolute bottom-0 left-0 max-w-[60%] p-6">
                        <p class="eyebrow text-brand-300">ATL Series</p>
                        <p class="mt-1 font-display text-2xl font-semibold leading-tight">4K construction cameras</p>
                    </div>
                </a>

                {{-- Off-grid camera card --}}
                <a href="{{ route('products.show', 'x500') }}" class="absolute right-0 bottom-0 w-36 rounded-2xl bg-white p-3 text-ink shadow-2xl shadow-black/60 ring-1 ring-white/10 transition hover:-translate-y-1 sm:w-44">
                    <img src="{{ asset('storage/products/atli/x500.webp') }}" alt="X500 off-grid camera" class="aspect-square w-full object-contain">
                    <p class="mt-2 font-display text-sm font-semibold">X500</p>
                    <p class="text-xs text-stone-500">Battery + solar, 4K</p>
                </a>

                {{-- Spec chip --}}
                <div class="absolute top-6 -left-4 rounded-2xl border border-white/10 bg-graphite/80 px-4 py-3 backdrop-blur-md sm:left-0">
                    <p class="flex items-center gap-2 text-sm font-semibold"><span class="size-2 rounded-full bg-emerald-400"></span> Since 2018</p>
                    <p class="text-xs text-stone-400">Hardware · Apps · Service</p>
                </div>
            </div>
        </x-slot:aside>
    </x-page-hero>

    <section class="mx-auto max-w-4xl px-6 py-24">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-700">Our story</p>
        <h2 class="mt-4 font-display text-3xl tracking-tight text-stone-900">Built from the tools we wished we had in the field</h2>
        <div class="mt-8 space-y-5 text-lg leading-relaxed text-stone-600">
            <p>ATLI was founded in 2018 to fix what made time-lapse hard: complicated operation, short battery life and painful post-production. Rather than just making cameras, ATLI builds a complete system of <strong>hardware, software and service</strong>: purpose-built time-lapse cameras, the ATLI Cam+ mobile app, the ATLI Desk desktop client and automatic cloud sync.</p>
            <p>Since then ATLI has added multi-camera management and FTP auto-sync, the 4K ATL4500 construction camera and the ATLI Desk platform. Its cameras now document construction sites, infrastructure, agriculture and scientific research around the world.</p>
        </div>
    </section>

    <section class="border-y border-stone-200 bg-stone-50 py-24">
        <div class="mx-auto max-w-7xl px-6">
            <div class="mx-auto max-w-xl text-center">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-700">Why ATLI</p>
                <h2 class="mt-4 font-display text-3xl tracking-tight text-stone-900">Proven on the jobsite</h2>
            </div>
            <div class="mt-14 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['shield-check', 'Rugged durability', 'IP67 and IP65 housings built to run unattended through rain, dust and heat, for months or years.'],
                    ['sparkles', 'Pro tech, simplified', '4K Sony STARVIS sensors, 4G LTE, solar power and in-camera video assembly, all set up from your phone.'],
                    ['arrow-path', 'Relentless innovation', 'Continuous R&D and regular firmware updates keep cameras in the field getting better.'],
                    ['lifebuoy', 'Local support in India', 'Sales, installation, warranty and service from ATLI India in Chennai, by phone, email and WhatsApp.'],
                ] as [$icon, $heading, $text])
                    <div class="text-center sm:text-left">
                        <div class="mx-auto flex size-11 items-center justify-center rounded-full border border-stone-300 text-stone-700 sm:mx-0">
                            <x-dynamic-component :component="'heroicon-o-'.$icon" class="size-5" />
                        </div>
                        <h3 class="mt-5 font-display text-lg text-stone-900">{{ $heading }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-stone-600">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-6 py-24">
        <h2 class="font-display text-3xl tracking-tight text-stone-900">One ecosystem, end to end</h2>
        <div class="mt-12 grid gap-6 md:grid-cols-3">
            <a href="{{ route('products.index') }}" class="rounded-2xl border border-stone-200 p-7 hover:border-brand-400">
                <x-heroicon-o-camera class="size-6 text-brand-700" />
                <h3 class="mt-4 font-display text-xl text-stone-900">Cameras</h3>
                <p class="mt-2 text-sm text-stone-600">ATL Series for construction, X500 and T330 for off-grid sites.</p>
            </a>
            <a href="{{ route('apps') }}" class="rounded-2xl border border-stone-200 p-7 hover:border-brand-400">
                <x-heroicon-o-device-phone-mobile class="size-6 text-brand-700" />
                <h3 class="mt-4 font-display text-xl text-stone-900">Apps</h3>
                <p class="mt-2 text-sm text-stone-600">ATLI Cam+ and ATLI Desk for remote control, live view and downloads, with no subscription.</p>
            </a>
            <a href="{{ route('service') }}" class="rounded-2xl border border-stone-200 p-7 hover:border-brand-400">
                <x-heroicon-o-wrench-screwdriver class="size-6 text-brand-700" />
                <h3 class="mt-4 font-display text-xl text-stone-900">Service</h3>
                <p class="mt-2 text-sm text-stone-600">Site survey, installation, maintenance and final film delivery.</p>
            </a>
        </div>
    </section>

    <section class="bg-stone-950">
        <div class="mx-auto max-w-3xl px-6 py-24 text-center text-white">
            <h2 class="font-display text-3xl tracking-tight sm:text-4xl">Talk to ATLI India</h2>
            <p class="mt-4 text-stone-400">{{ $settings->address }}</p>
            <div class="mt-10 flex flex-wrap justify-center gap-4">
                <a href="{{ route('contact') }}" class="inline-flex items-center gap-2 rounded-full bg-brand-400 px-7 py-3 text-sm font-semibold text-ink transition hover:bg-brand-300">
                    Get in touch <x-heroicon-o-arrow-right class="size-4" />
                </a>
                <a href="{{ route('become-a-partner') }}" class="rounded-full border border-stone-700 px-7 py-3 text-sm font-medium text-stone-200 hover:border-stone-500">Partner Portal</a>
            </div>
        </div>
    </section>

@endsection
