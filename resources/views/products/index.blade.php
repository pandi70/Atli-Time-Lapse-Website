@extends('layouts.site', ['title' => 'Cameras & Accessories'])

@section('content')

    <x-page-hero eyebrow="Full lineup" title="Cameras & accessories"
        lead="Construction cameras for powered sites, off-grid cameras for everywhere else, and the mounts and connectivity to go with them.">
        <div class="mt-10 flex flex-wrap gap-2">
            @foreach ($categories as $category)
                @if ($category->products->isNotEmpty())
                    <a href="#{{ $category->slug }}" class="rounded-full border border-white/15 px-4 py-2 text-sm text-stone-300 transition hover:border-brand-400 hover:text-white">{{ $category->name }}</a>
                @endif
            @endforeach
        </div>
    </x-page-hero>

    <div class="mx-auto max-w-7xl space-y-24 px-6 py-24">
        @foreach ($categories as $category)
            @if ($category->products->isNotEmpty())
                <section id="{{ $category->slug }}" class="scroll-mt-28">
                    <div class="flex items-end justify-between gap-6 border-b border-stone-200 pb-6">
                        <h2 class="font-display text-3xl font-semibold text-stone-900">{{ $category->name }}</h2>
                        <span class="eyebrow text-stone-500">{{ $category->products->count() }} {{ Str::plural('item', $category->products->count()) }}</span>
                    </div>
                    @if ($category->description)
                        <p class="mt-5 max-w-2xl text-stone-600">{{ $category->description }}</p>
                    @endif

                    <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($category->products as $product)
                            <a href="{{ route('products.show', $product) }}" class="group flex flex-col overflow-hidden rounded-3xl bg-stone-100 ring-1 ring-stone-200/80 transition duration-300 hover:-translate-y-1 hover:shadow-2xl hover:shadow-stone-300/60">
                                <div class="flex aspect-[4/3] items-center justify-center overflow-hidden bg-white">
                                    @if ($product->image)
                                        <img src="{{ asset('storage/'.$product->image) }}" alt="{{ $product->name }}" loading="lazy" class="size-full object-contain transition duration-700 group-hover:scale-105">
                                    @else
                                        <x-heroicon-o-cube class="size-12 text-stone-300" />
                                    @endif
                                </div>
                                <div class="flex flex-1 flex-col p-7">
                                    <div class="flex items-start justify-between gap-4">
                                        <h3 class="font-display text-xl font-semibold text-stone-900">{{ $product->name }}</h3>
                                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-white ring-1 ring-stone-200 transition group-hover:bg-ink group-hover:text-brand-300">
                                            <x-heroicon-o-arrow-up-right class="size-4" />
                                        </span>
                                    </div>
                                    @if ($product->short_description)
                                        <p class="mt-3 line-clamp-2 flex-1 text-sm leading-relaxed text-stone-600">{{ $product->short_description }}</p>
                                    @endif
                                    <p class="mt-6 text-sm text-stone-500">
                                        @if ($product->price_prefix) {{ $product->price_prefix }} @endif
                                        <span class="font-semibold text-stone-900">${{ number_format($product->sale_price ?? $product->price, 2) }}</span>
                                        @if ($product->sale_price)
                                            <span class="ml-1 text-stone-400 line-through">${{ number_format($product->price, 2) }}</span>
                                        @endif
                                    </p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        @endforeach
    </div>

@endsection
