@extends('layouts.site')

@php
    $highlights = [
        'atl4500g' => '4G LTE',
        'atl4500' => '4K · Wi-Fi',
        'atl3500' => 'Best value',
        'x500' => 'Solar',
        't330' => 'Lightweight',
    ];
    $price = fn ($product) => \App\Models\Product::money($product->sale_price ?? $product->price, 0);
@endphp

@section('content')

    {{-- Hero --}}
    <section class="relative isolate overflow-hidden bg-ink text-white">
        <div class="bg-grid pointer-events-none absolute inset-0 -z-10 [mask-image:radial-gradient(ellipse_at_center,black_30%,transparent_75%)]"></div>
        <div class="pointer-events-none absolute top-1/3 right-0 -z-10 size-[40rem] rounded-full bg-brand-400/15 blur-3xl"></div>

        <div class="mx-auto grid max-w-7xl gap-8 px-6 pt-8 pb-10 lg:grid-cols-12 lg:items-center lg:pt-10 lg:pb-12">
            <div class="lg:col-span-6">
                <p class="eyebrow flex items-center gap-3 text-brand-300"><span class="h-px w-8 bg-brand-400"></span> ATLI India · Professional time-lapse</p>
                <h1 class="mt-4 font-display text-4xl leading-[1.04] font-semibold sm:text-5xl xl:text-6xl">
                    Every day of the build.<br>
                    <span class="bg-gradient-to-r from-brand-200 via-brand-400 to-brand-300 bg-clip-text text-transparent">In minutes.</span>
                </h1>
                <p class="mt-4 max-w-xl text-base leading-relaxed text-stone-400 lg:text-lg">{{ $settings->tagline }}</p>
                <div class="mt-6 flex flex-wrap items-center gap-4">
                    <a href="{{ route('products.index') }}" class="btn btn-primary">Explore cameras <x-heroicon-o-arrow-right class="size-4" /></a>
                    <a href="{{ route('choose-camera') }}" class="btn btn-ghost-dark">Need help choosing?</a>
                </div>
                <dl class="mt-7 grid max-w-lg grid-cols-3 gap-6 border-t border-white/10 pt-5">
                    <div><dt class="text-xs text-stone-500">Resolution</dt><dd class="mt-1 font-display text-2xl font-semibold">4K UHD</dd></div>
                    <div><dt class="text-xs text-stone-500">Housing</dt><dd class="mt-1 font-display text-2xl font-semibold">IP67</dd></div>
                    <div><dt class="text-xs text-stone-500">Subscription</dt><dd class="mt-1 font-display text-2xl font-semibold">None</dd></div>
                </dl>
            </div>

            <div class="relative lg:col-span-6">
                <div class="relative overflow-hidden rounded-[2rem] ring-1 ring-white/10 shadow-2xl shadow-black/60">
                    <img src="{{ asset('storage/products/atli/atl4500g.webp') }}" alt="ATLI ATL4500G 4K construction time-lapse camera on a building site" class="aspect-[4/3] w-full object-cover lg:aspect-auto lg:h-[24rem] xl:h-[26rem]" fetchpriority="high">
                    <div class="absolute inset-0 bg-gradient-to-t from-ink via-ink/30 to-transparent"></div>
                    <div class="absolute right-6 bottom-6 left-6 flex items-end justify-between gap-4">
                        <div>
                            <p class="eyebrow text-brand-300">Flagship</p>
                            <p class="mt-1 font-display text-2xl font-semibold">ATL4500G</p>
                            <p class="text-sm text-stone-300">4K · 4G LTE + Wi-Fi · IP67</p>
                        </div>
                        <a href="{{ route('products.show', 'atl4500g') }}" class="flex size-12 shrink-0 items-center justify-center rounded-full bg-white text-ink transition hover:bg-brand-300" aria-label="View ATL4500G">
                            <x-heroicon-o-arrow-up-right class="size-5" />
                        </a>
                    </div>
                </div>
                <div class="absolute -top-5 -left-5 hidden rounded-2xl border border-white/10 bg-graphite/90 px-5 py-4 shadow-xl backdrop-blur sm:block">
                    <p class="flex items-center gap-2 text-sm font-medium"><span class="size-2 animate-pulse rounded-full bg-emerald-400"></span> Live view over 4G</p>
                    <p class="mt-0.5 text-xs text-stone-400">Watch the site from anywhere</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Proof band --}}
    <section class="border-b border-stone-200">
        <div class="mx-auto grid max-w-7xl grid-cols-2 divide-stone-200 px-6 md:grid-cols-5 md:divide-x [&>*:last-child]:col-span-2 md:[&>*:last-child]:col-span-1">
            @foreach ([
                ['4K', 'Sony STARVIS sensor'],
                ['110°', 'Wide-angle, < 2% distortion'],
                ['512 GB', 'On-board microSD'],
                ['6', 'Daily schedule slots'],
                ['1 yr', 'Warranty, serviced in India'],
            ] as [$value, $label])
                <div class="py-6 text-center md:px-4">
                    <p class="font-display text-4xl font-semibold text-stone-900">{{ $value }}</p>
                    <p class="mt-2 text-xs tracking-wide text-stone-500">{{ $label }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Lineup --}}
    <section class="mx-auto max-w-7xl px-6 py-10">
        <div class="flex flex-col gap-6 md:flex-row md:items-end md:justify-between">
            <div>
                <p class="eyebrow text-brand-700">The lineup</p>
                <h2 class="mt-4 max-w-2xl font-display text-3xl font-semibold text-stone-900 sm:text-4xl">A camera for every site, powered or not.</h2>
            </div>
            <div class="flex shrink-0 gap-3">
                <a href="{{ route('compare') }}" class="btn btn-ghost">Compare ATL Series</a>
                <a href="{{ route('products.index') }}" class="btn btn-ghost">All products</a>
            </div>
        </div>

        <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-5">
            @foreach ($cameras->flatten(1) as $product)
                <a href="{{ route('products.show', $product) }}" class="group relative flex flex-col overflow-hidden rounded-2xl bg-stone-100 ring-1 ring-stone-200/80 transition duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-stone-300/60">
                    <div class="relative aspect-[4/3] overflow-hidden bg-white">
                        @if ($product->image)
                            <img src="{{ asset('storage/'.$product->image) }}" alt="{{ $product->name }}" loading="lazy" class="size-full object-contain transition duration-700 group-hover:scale-105">
                        @endif
                        @isset($highlights[$product->slug])
                            <span class="absolute top-3 left-3 rounded-full bg-ink/85 px-2.5 py-0.5 text-[10px] font-semibold tracking-wide text-brand-200 backdrop-blur">{{ $highlights[$product->slug] }}</span>
                        @endisset
                    </div>
                    <div class="flex flex-1 flex-col p-4">
                        <p class="text-[11px] text-stone-500">{{ \Illuminate\Support\Str::after($product->category->name, ': ') }}</p>
                        <div class="mt-1 flex items-center justify-between gap-2">
                            <h3 class="font-display text-lg font-semibold text-stone-900">{{ $product->name }}</h3>
                            <x-heroicon-o-arrow-up-right class="size-4 shrink-0 text-stone-400 transition group-hover:text-brand-700" />
                        </div>
                        <p class="mt-2 text-xs text-stone-500">@if ($product->price_prefix){{ $product->price_prefix }} @endif<span class="font-semibold text-stone-900">{{ $price($product) }}</span></p>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Why ATLI --}}
    <section id="why-atli" class="scroll-mt-24 md:scroll-mt-32 bg-stone-100/70 py-10">
        <div class="mx-auto max-w-7xl px-6">
            {{-- Story --}}
            <div class="grid gap-10 lg:grid-cols-12 lg:items-center">
                <div class="relative mx-auto w-full max-w-md lg:col-span-5 lg:max-w-none">
                    <img src="{{ asset('storage/products/atli/atl4500.webp') }}" alt="ATL4500 time-lapse camera recording a construction site at sunset" loading="lazy" class="aspect-[4/3] w-full rounded-3xl bg-white object-cover shadow-lg shadow-stone-300/40">
                    <div class="absolute top-4 left-4 rounded-xl border border-stone-200 bg-white/95 px-4 py-2 shadow">
                        <p class="font-display text-lg font-semibold text-stone-900">2018</p>
                        <p class="text-[11px] text-stone-500">ATLI founded</p>
                    </div>
                    <div class="absolute top-4 right-4 rounded-xl bg-ink/90 px-4 py-2 text-white shadow-lg backdrop-blur">
                        <p class="font-display text-2xl font-semibold text-brand-300">0</p>
                        <p class="text-[11px] text-stone-400">subscription fees</p>
                    </div>
                </div>
                <div class="lg:col-span-7">
                    <p class="eyebrow text-brand-700">Why ATLI</p>
                    <h2 class="mt-3 font-display text-3xl font-semibold text-stone-900">Time-lapse. Simplified.</h2>
                    <p class="mt-4 leading-relaxed text-stone-600">Professional time-lapse should be accessible, reliable and effortless. ATLI was founded in 2018 to fix what made it hard: complicated operation, short battery life and painful post-production.</p>
                    <p class="mt-3 text-sm leading-relaxed text-stone-600">ATLI builds a complete system of <strong class="text-stone-900">hardware, software and service</strong>, and ATLI India brings it to construction, real-estate and research projects across the country.</p>

                    <dl class="mt-8 grid gap-x-6 gap-y-5 sm:grid-cols-2">
                        @foreach ([
                            ['shield-check', 'Rugged durability', 'IP67 / IP65 housings for rain, dust and heat.'],
                            ['sparkles', 'Pro tech, simplified', '4K, 4G LTE and solar, set up from your phone.'],
                            ['arrow-path', 'Relentless innovation', 'Regular firmware updates keep cameras improving.'],
                            ['lifebuoy', 'Local support in India', 'Sales, installation and service from Chennai.'],
                        ] as [$icon, $heading, $text])
                            <div class="flex gap-3">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-ink text-brand-300"><x-dynamic-component :component="'heroicon-o-'.$icon" class="size-4" /></span>
                                <div>
                                    <dt class="text-sm font-semibold text-stone-900">{{ $heading }}</dt>
                                    <dd class="mt-0.5 text-sm text-stone-500">{{ $text }}</dd>
                                </div>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </div>

            {{-- Ecosystem --}}
            <div class="mt-7">
                <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                    <h3 class="font-display text-xl font-semibold text-stone-900">One ecosystem, end to end.</h3>
                    <a href="{{ route('about') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-stone-900 underline decoration-brand-400 decoration-2 underline-offset-8 hover:decoration-stone-900">More about ATLI <x-heroicon-o-arrow-right class="size-4" /></a>
                </div>
                <div class="mt-6 grid gap-4 md:grid-cols-3">
                    @foreach ([
                        ['camera', 'Hardware', 'Cameras', 'ATL Series for construction, X500 and T330 for off-grid sites, plus mounts and 4G routers.', route('products.index')],
                        ['device-phone-mobile', 'Software', 'Apps', 'ATLI Cam+ and ATLI Desk for live view, scheduling, downloads and auto-sync to Google Drive or FTP.', route('apps')],
                        ['wrench-screwdriver', 'Service', 'ATLI India team', 'Site survey, installation, maintenance and final film delivery, anywhere in India.', route('service')],
                    ] as [$icon, $tag, $heading, $text, $url])
                        <a href="{{ $url }}" class="group flex flex-col rounded-2xl bg-white p-5 ring-1 ring-stone-200 transition hover:-translate-y-1 hover:shadow-xl hover:shadow-stone-300/50">
                            <div class="flex items-center justify-between">
                                <span class="flex size-11 items-center justify-center rounded-full bg-brand-50 text-brand-800 transition group-hover:bg-ink group-hover:text-brand-300">
                                    <x-dynamic-component :component="'heroicon-o-'.$icon" class="size-5" />
                                </span>
                                <span class="eyebrow text-stone-400">{{ $tag }}</span>
                            </div>
                            <p class="mt-4 font-display text-base font-semibold text-stone-900">{{ $heading }}</p>
                            <p class="mt-2 flex-1 text-sm leading-relaxed text-stone-600">{{ $text }}</p>
                            <span class="mt-3 inline-flex items-center gap-1 text-sm font-medium text-brand-800">Explore <x-heroicon-o-arrow-right class="size-3.5 transition group-hover:translate-x-1" /></span>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Everyday benefits --}}
            <ul class="mt-6 grid gap-px overflow-hidden rounded-2xl bg-stone-200 ring-1 ring-stone-200 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['device-phone-mobile', 'Control from anywhere', 'Live view and settings over Wi-Fi or 4G.'],
                    ['cloud-arrow-up', 'Never lose footage', 'Auto-upload plus power-cut and storage alerts.'],
                    ['clock', 'Shoot working hours only', '1 s to 24 h intervals, up to 6 daily slots.'],
                    ['bolt', 'Runs off-grid', 'Battery and solar options for remote sites.'],
                ] as [$icon, $heading, $text])
                    <li class="flex gap-3 bg-white p-5">
                        <x-dynamic-component :component="'heroicon-o-'.$icon" class="mt-0.5 size-5 shrink-0 text-brand-700" />
                        <div>
                            <p class="text-sm font-semibold text-stone-900">{{ $heading }}</p>
                            <p class="mt-1 text-sm text-stone-500">{{ $text }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Industry --}}
    <section class="relative isolate overflow-hidden bg-ink py-14 text-white">
        <div class="bg-grid pointer-events-none absolute inset-0 -z-10 [mask-image:linear-gradient(to_bottom,black,transparent)]"></div>
        <div class="mx-auto max-w-7xl px-6">
            <div class="flex flex-col gap-6 md:flex-row md:items-end md:justify-between">
                <div>
                    <p class="eyebrow text-brand-300">Construction & Real Estate</p>
                    <h2 class="mt-4 max-w-2xl font-display text-4xl font-semibold sm:text-5xl">One camera. Three jobs on every project.</h2>
                </div>
                <a href="{{ route('solutions.construction') }}" class="btn btn-ghost-dark shrink-0">Explore the solution</a>
            </div>
            <div class="mt-8 grid gap-px overflow-hidden rounded-3xl bg-white/10 md:grid-cols-3">
                @foreach ([
                    ['01', 'Track & verify', 'A timestamped visual record of quality and sequence that settles disputes before they start.'],
                    ['02', 'Monitor remotely', 'Check progress from the office, plan deliveries and cut site visits, with live view over 4G.'],
                    ['03', 'Market the project', '4K progress films for buyer updates, launches, social media and winning the next bid.'],
                ] as [$n, $heading, $text])
                    <div class="bg-ink p-7">
                        <p class="font-display text-sm font-semibold text-brand-400">{{ $n }}</p>
                        <h3 class="mt-4 font-display text-2xl font-semibold">{{ $heading }}</h3>
                        <p class="mt-3 text-sm leading-relaxed text-stone-400">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
            <div class="mt-6 flex flex-wrap gap-x-8 gap-y-3 text-sm text-stone-400">
                <a href="{{ route('case-studies') }}" class="hover:text-white">Case studies →</a>
                <a href="{{ route('gallery') }}" class="hover:text-white">Watch the gallery →</a>
                <a href="{{ route('service') }}" class="hover:text-white">Installation service →</a>
            </div>
        </div>
    </section>

    {{-- Support --}}
    <section class="mx-auto max-w-7xl px-6 py-14">
        <p class="eyebrow text-brand-700">Set-up & support</p>
        <h2 class="mt-4 font-display text-4xl font-semibold text-stone-900">Everything you need after the box opens.</h2>
        <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['device-phone-mobile', 'App download', 'ATLI Cam+ & ATLI Desk', route('apps')],
                ['calculator', 'Timelapse calculator', 'Video length, interval & duration', route('calculator')],
                ['wrench-screwdriver', 'Set-up guide', 'Unbox to first shoot in 6 steps', route('setup')],
                ['question-mark-circle', 'Help Center', 'Interval, power & solar guides', route('faq')],
            ] as [$icon, $heading, $text, $url])
                <a href="{{ $url }}" class="group rounded-3xl border border-stone-200 p-7 transition hover:border-stone-900">
                    <span class="flex size-11 items-center justify-center rounded-full bg-stone-100 text-stone-900 transition group-hover:bg-ink group-hover:text-brand-300">
                        <x-dynamic-component :component="'heroicon-o-'.$icon" class="size-5" />
                    </span>
                    <p class="mt-5 font-display text-lg font-semibold text-stone-900">{{ $heading }}</p>
                    <p class="mt-1 text-sm text-stone-500">{{ $text }}</p>
                </a>
            @endforeach
        </div>
    </section>

@endsection
