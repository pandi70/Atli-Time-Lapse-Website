@extends('layouts.site', ['title' => $product->name])

@php
    $specs = $product->specs ?? [];
    $keyStats = collect(['Resolution', 'Field of view', 'Connectivity', 'Weatherproof', 'Battery', 'Power', 'Lens / field of view', 'Material', 'Load capacity'])
        ->filter(fn ($key) => isset($specs[$key]))
        ->take(4)
        ->mapWithKeys(fn ($key) => [$key => $specs[$key]]);
    $isCamera = $product->category?->slug !== 'accessories';
    [$tagline, $summary] = str_contains((string) $product->short_description, '. ')
        ? explode('. ', $product->short_description, 2)
        : [null, $product->short_description];
@endphp

@section('content')

    <div class="border-b border-stone-200 bg-stone-50">
        <nav class="mx-auto flex max-w-7xl items-center gap-2 px-6 py-4 text-sm text-stone-500" aria-label="Breadcrumb">
            <a href="{{ route('products.index') }}" class="transition hover:text-stone-900">Cameras</a>
            <x-heroicon-o-chevron-right class="size-3.5" />
            <a href="{{ route('products.index') }}#{{ $product->category->slug }}" class="transition hover:text-stone-900">{{ $product->category->name }}</a>
            <x-heroicon-o-chevron-right class="size-3.5" />
            <span class="text-stone-900">{{ $product->name }}</span>
        </nav>
    </div>

    <section class="mx-auto max-w-7xl px-6 py-10 lg:py-10">
        <div class="grid gap-10 lg:grid-cols-12 lg:gap-14">
            <div class="lg:col-span-6" data-product-gallery>
                <div class="mx-auto max-w-xl lg:sticky lg:top-28 lg:max-w-none">
                    <div class="flex aspect-[4/3] max-h-[min(30rem,calc(100vh-12rem))] w-full items-center justify-center overflow-hidden rounded-[2rem] bg-white p-4 ring-1 ring-stone-200">
                        @if (count($product->all_images))
                            <img data-gallery-main src="{{ asset('storage/'.$product->all_images[0]) }}" alt="{{ $product->name }}" class="size-full rounded-2xl object-contain" fetchpriority="high">
                        @else
                            <x-heroicon-o-cube class="size-20 text-stone-300" />
                        @endif
                    </div>

                    @if (count($product->all_images) > 1)
                        <div class="mt-4 flex gap-3">
                            @foreach ($product->all_images as $index => $path)
                                <button type="button" data-gallery-thumb data-src="{{ asset('storage/'.$path) }}"
                                    class="size-20 shrink-0 overflow-hidden rounded-xl bg-white ring-1 transition {{ $index === 0 ? 'ring-2 ring-stone-900' : 'ring-stone-200 hover:ring-stone-400' }}">
                                    <img src="{{ asset('storage/'.$path) }}" alt="" class="size-full object-contain">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="lg:col-span-6">
                <p class="eyebrow text-brand-700">{{ $product->category->name }}</p>
                <h1 class="mt-4 font-display text-5xl font-semibold text-stone-900 sm:text-6xl">{{ $product->name }}</h1>
                @if ($tagline)
                    <p class="mt-3 text-lg text-stone-500">{{ $tagline }}</p>
                @endif

                <p class="mt-8 flex items-baseline gap-2">
                    @if ($product->price_prefix) <span class="text-sm text-stone-500">{{ $product->price_prefix }}</span> @endif
                    <span class="font-display text-3xl font-semibold text-stone-900">{{ \App\Models\Product::money($product->sale_price ?? $product->price) }}</span>
                    @if ($product->sale_price)
                        <span class="text-base text-stone-400 line-through">{{ \App\Models\Product::money($product->price) }}</span>
                    @endif
                </p>
                <p class="mt-2 text-xs text-stone-500">
                    Prices in Indian rupees (INR). For GST, installation, delivery or bulk pricing,
                    <a href="{{ route('request-quote', ['product_id' => $product->id]) }}" class="text-brand-700 underline">request a quote</a>.
                </p>

                @if ($keyStats->isNotEmpty())
                    <dl class="mt-8 grid grid-cols-2 gap-px overflow-hidden rounded-2xl bg-stone-200 ring-1 ring-stone-200">
                        @foreach ($keyStats as $label => $value)
                            <div class="bg-white p-4">
                                <dt class="text-xs text-stone-500">{{ $label }}</dt>
                                <dd class="mt-1 text-sm font-semibold text-stone-900">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif

                @if ($summary)
                    <p class="mt-8 text-lg leading-relaxed text-stone-700">{{ $summary }}</p>
                @endif
                @if ($product->description)
                    <p class="mt-4 leading-relaxed text-stone-600">{{ $product->description }}</p>
                @endif

                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ route('request-quote', ['product_id' => $product->id]) }}" class="btn btn-primary">Request a quote <x-heroicon-o-arrow-right class="size-4" /></a>
                    @if ($settings->whatsapp)
                        <a href="https://wa.me/91{{ preg_replace('/\D/', '', $settings->whatsapp) }}?text={{ urlencode('Hi ATLI India, I\'m interested in the '.$product->name.'.') }}" target="_blank" rel="noopener" class="btn btn-ghost">Ask on WhatsApp</a>
                    @endif
                </div>

                @if ($isCamera)
                    <ul class="mt-7 grid gap-4 border-y border-stone-200 py-6 text-sm text-stone-700 sm:grid-cols-3">
                        <li class="flex items-center gap-2"><x-heroicon-o-shield-check class="size-5 text-brand-600" /> 1-year warranty</li>
                        <li class="flex items-center gap-2"><x-heroicon-o-credit-card class="size-5 text-brand-600" /> No subscription</li>
                        <li class="flex items-center gap-2"><x-heroicon-o-map-pin class="size-5 text-brand-600" /> Support in India</li>
                    </ul>
                @endif

                @if (! empty($specs))
                    <details class="group mt-7" open>
                        <summary class="flex cursor-pointer list-none items-center justify-between [&::-webkit-details-marker]:hidden">
                            <h2 class="eyebrow text-stone-900">Full specifications</h2>
                            <x-heroicon-o-chevron-down class="size-4 text-stone-400 transition group-open:rotate-180" />
                        </summary>
                        <dl class="mt-5 divide-y divide-stone-100">
                            @foreach ($specs as $label => $value)
                                <div class="grid grid-cols-5 gap-4 py-3 text-sm">
                                    <dt class="col-span-2 text-stone-500">{{ $label }}</dt>
                                    <dd class="col-span-3 font-medium text-stone-900">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </details>
                @endif

                @if ($product->documents->isNotEmpty())
                    <div class="mt-7 border-t border-stone-200 pt-8">
                        <h2 class="eyebrow text-stone-900">Downloads</h2>
                        <ul class="mt-5 divide-y divide-stone-100">
                            @foreach ($product->documents as $document)
                                <li class="flex items-center justify-between gap-4 py-4">
                                    <span class="text-sm font-medium text-stone-900">{{ $document->label }}</span>
                                    <a href="{{ asset('storage/'.$document->file_path) }}" target="_blank" rel="noopener" class="btn btn-ghost !px-5 !py-1.5">Download</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($isCamera)
                    <p class="mt-7 text-sm text-stone-500">
                        Not sure it's the right fit? <a href="{{ route('compare') }}" class="font-medium text-stone-900 underline decoration-brand-400 underline-offset-4">Compare cameras</a>
                        or <a href="{{ route('choose-camera') }}" class="font-medium text-stone-900 underline decoration-brand-400 underline-offset-4">take the selector</a>.
                    </p>
                @endif
            </div>
        </div>

        @if ($related->isNotEmpty())
            <div class="mt-28 border-t border-stone-200 pt-16">
                <h2 class="font-display text-3xl font-semibold text-stone-900">You might also consider</h2>
                <div class="mt-7 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($related as $item)
                        <a href="{{ route('products.show', $item) }}" class="group overflow-hidden rounded-3xl bg-stone-100 ring-1 ring-stone-200/80 transition hover:-translate-y-1 hover:shadow-xl hover:shadow-stone-300/60">
                            <div class="flex aspect-[4/3] items-center justify-center overflow-hidden bg-white">
                                @if ($item->image)
                                    <img src="{{ asset('storage/'.$item->image) }}" alt="{{ $item->name }}" loading="lazy" class="size-full object-contain transition duration-700 group-hover:scale-105">
                                @else
                                    <x-heroicon-o-cube class="size-10 text-stone-300" />
                                @endif
                            </div>
                            <div class="p-5">
                                <h3 class="font-display text-lg font-semibold text-stone-900">{{ $item->name }}</h3>
                                <p class="mt-1 text-sm text-stone-500">{{ \App\Models\Product::money($item->sale_price ?? $item->price) }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </section>

@endsection
