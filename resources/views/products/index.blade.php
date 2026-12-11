@extends('layouts.site', ['title' => 'Cameras & Accessories'])

@section('content')

    <x-page-hero eyebrow="Full lineup" title="Cameras & accessories"
        lead="Construction cameras for powered sites, off-grid cameras for everywhere else, and the mounts and connectivity to go with them.">
        <div class="mt-7 flex flex-wrap gap-2">
            @foreach ($categories as $category)
                @if ($category->products->isNotEmpty())
                    <a href="#{{ $category->slug }}" class="rounded-full border border-white/15 px-4 py-2 text-sm text-stone-300 transition hover:border-brand-400 hover:text-white">{{ $category->name }}</a>
                @endif
            @endforeach
        </div>
    </x-page-hero>

    <div class="mx-auto max-w-7xl space-y-8 px-6 py-8">
        @foreach ($categories as $category)
            @if ($category->products->isNotEmpty())
                <section id="{{ $category->slug }}" class="scroll-mt-24 md:scroll-mt-32">
                    <div class="flex items-end justify-between gap-6 border-b border-stone-200 pb-3">
                        <h2 class="font-display text-xl font-semibold text-stone-900 sm:text-2xl">{{ $category->name }}</h2>
                        <span class="eyebrow text-stone-500">{{ $category->products->count() }} {{ Str::plural('item', $category->products->count()) }}</span>
                    </div>
                    @if ($category->description)
                        <p class="mt-3 max-w-3xl text-sm text-stone-600">{{ $category->description }}</p>
                    @endif

                    <div class="mt-4 grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
                        @foreach ($category->products as $product)
                            <a href="{{ route('products.show', $product) }}" class="group flex flex-col overflow-hidden rounded-2xl bg-stone-100 ring-1 ring-stone-200/80 transition duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-stone-300/60">
                                <div class="flex aspect-[4/3] items-center justify-center overflow-hidden bg-white p-3">
                                    @if ($product->image)
                                        <img src="{{ asset('storage/'.$product->image) }}" alt="{{ $product->name }}" loading="lazy" class="size-full object-contain transition duration-700 group-hover:scale-105">
                                    @else
                                        <x-heroicon-o-cube class="size-10 text-stone-300" />
                                    @endif
                                </div>
                                <div class="flex flex-1 flex-col p-4">
                                    <div class="flex items-start justify-between gap-2">
                                        <h3 class="font-display text-base font-semibold leading-snug text-stone-900">{{ $product->name }}</h3>
                                        <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-white ring-1 ring-stone-200 transition group-hover:bg-ink group-hover:text-brand-300">
                                            <x-heroicon-o-arrow-up-right class="size-3.5" />
                                        </span>
                                    </div>
                                    @if ($product->short_description)
                                        <p class="mt-1.5 line-clamp-2 flex-1 text-xs leading-relaxed text-stone-600">{{ $product->short_description }}</p>
                                    @endif
                                    <p class="mt-3 text-sm text-stone-500">
                                        @if ($product->price_prefix) {{ $product->price_prefix }} @endif
                                        <span class="font-semibold text-stone-900">{{ \App\Models\Product::money($product->sale_price ?? $product->price) }}</span>
                                        @if ($product->sale_price)
                                            <span class="ml-1 text-stone-400 line-through">{{ \App\Models\Product::money($product->price) }}</span>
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
