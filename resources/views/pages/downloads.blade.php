@extends('layouts.site', ['title' => 'Downloads & Product Manuals'])

@php
    $specSheets = [
        ['ATL4500G / ATL4500', 'atl4500g', 'https://cdn.shopify.com/s/files/1/0577/6339/7788/files/ATL4500_Specification_20260112.pdf'],
        ['ATL3500', 'atl3500', 'https://cdn.shopify.com/s/files/1/0577/6339/7788/files/ATL3500_Specification_20260112.pdf'],
        ['X500', 'x500', 'https://cdn.shopify.com/s/files/1/0577/6339/7788/files/X500_Specification_V3.0-260806.pdf'],
        ['T330', 't330', 'https://cdn.shopify.com/s/files/1/0577/6339/7788/files/T330_-_Specification_20260210.pdf'],
    ];
    $manuals = \App\Models\ProductDocument::with('product')->orderBy('sort_order')->get();
@endphp

@section('content')
    <x-page-hero eyebrow="Support · Downloads" title="Downloads & product manuals"
        lead="Apps and specification sheets for every ATLI camera, plus user manuals as they're published." />

    <section class="mx-auto max-w-5xl px-6 py-10 space-y-10">
        <div>
            <h2 class="font-display text-2xl text-stone-900">Apps</h2>
            <div class="mt-6 grid gap-4 sm:grid-cols-2">
                <a href="{{ route('apps') }}" class="flex items-center justify-between rounded-xl border border-stone-200 p-5 hover:border-brand-400">
                    <span><span class="block font-medium text-stone-900">ATLI Cam+</span><span class="text-sm text-stone-500">iOS & Android</span></span>
                    <x-heroicon-o-arrow-right class="size-4 text-stone-400" />
                </a>
                <a href="{{ route('apps') }}" class="flex items-center justify-between rounded-xl border border-stone-200 p-5 hover:border-brand-400">
                    <span><span class="block font-medium text-stone-900">ATLI Desk</span><span class="text-sm text-stone-500">Windows & macOS</span></span>
                    <x-heroicon-o-arrow-right class="size-4 text-stone-400" />
                </a>
            </div>
        </div>

        <div>
            <h2 class="font-display text-2xl text-stone-900">Specification sheets</h2>
            <ul class="mt-6 divide-y divide-stone-200 rounded-xl border border-stone-200">
                @foreach ($specSheets as [$name, $slug, $url])
                    <li class="flex items-center justify-between gap-4 px-5 py-4">
                        <a href="{{ route('products.show', $slug) }}" class="font-medium text-stone-900 hover:text-brand-700">{{ $name }}</a>
                        <a href="{{ $url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 text-sm text-brand-700 hover:text-brand-800"><x-heroicon-o-arrow-down-tray class="size-4" /> PDF<span class="sr-only"> specification sheet for {{ $name }}</span></a>
                    </li>
                @endforeach
            </ul>
        </div>

        <div>
            <h2 class="font-display text-2xl text-stone-900">User manuals & documents</h2>
            @if ($manuals->isEmpty())
                <p class="mt-4 text-sm text-stone-600">Manuals are being added. Need one now? Email <a href="mailto:{{ $settings->support_email }}" class="text-brand-700 underline">{{ $settings->support_email }}</a> or message us on WhatsApp.</p>
            @else
                <ul class="mt-6 divide-y divide-stone-200 rounded-xl border border-stone-200">
                    @foreach ($manuals as $document)
                        <li class="flex items-center justify-between gap-4 px-5 py-4">
                            <span>
                                <span class="block font-medium text-stone-900">{{ $document->label }}</span>
                                @if ($document->product)<span class="text-sm text-stone-500">{{ $document->product->name }}</span>@endif
                            </span>
                            <a href="{{ asset('storage/'.$document->file_path) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 text-sm text-brand-700 hover:text-brand-800"><x-heroicon-o-arrow-down-tray class="size-4" /> Download<span class="sr-only"> {{ $document->label }}{{ $document->product ? ' for '.$document->product->name : '' }}</span></a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
@endsection
