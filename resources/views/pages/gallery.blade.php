@extends('layouts.site', ['title' => 'Gallery: Construction'])

@php
    $videos = [
        ['qvpSszbUIJQ', 'Huawei Campus Construction', 'ATL4500 · 4K'],
        ['EgDl_-LQdN4', 'Municipal Infrastructure Retrofit', 'ATL4500G · 4G LTE'],
        ['QV2cyb-71XU', 'Avianca Cargo Fleet Renewal', 'ATL4500 · 4K'],
    ];
@endphp

@section('content')
    <x-page-hero eyebrow="Industry · Gallery" title="Construction gallery"
        lead="Progress films captured on ATLI construction cameras. Months of work, compressed into minutes." />

    <section class="mx-auto max-w-7xl px-6 py-20">
        <div class="grid gap-10 md:grid-cols-2">
            @foreach ($videos as [$id, $name, $meta])
                <figure>
                    <div class="aspect-video overflow-hidden rounded-2xl bg-stone-900">
                        <iframe class="size-full" src="https://www.youtube-nocookie.com/embed/{{ $id }}" title="{{ $name }}" loading="lazy"
                            allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen></iframe>
                    </div>
                    <figcaption class="mt-3">
                        <span class="font-display text-lg text-stone-900">{{ $name }}</span>
                        <span class="ml-2 text-xs uppercase tracking-widest text-stone-500">{{ $meta }}</span>
                    </figcaption>
                </figure>
            @endforeach
        </div>

        <p class="mt-14 text-sm text-stone-600">
            More projects in our <a href="{{ route('case-studies') }}" class="text-brand-700 underline">case studies</a>.
            @if ($settings->youtube_url)
                Subscribe on <a href="{{ $settings->youtube_url }}" target="_blank" rel="noopener" class="text-brand-700 underline">YouTube</a> for new films.
            @endif
        </p>
    </section>
@endsection
