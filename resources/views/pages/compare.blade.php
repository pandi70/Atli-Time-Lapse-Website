@extends('layouts.site', ['title' => 'Camera Comparison: ATL Series'])

@php
    $models = [
        'atl4500g' => 'ATL4500G',
        'atl4500' => 'ATL4500',
        'atl3500' => 'ATL3500',
    ];
    $rows = [
        'Best for' => ['Remote sites with no Wi-Fi', 'Client presentation & marketing', 'Internal documentation & monitoring'],
        'Resolution' => ['4K UHD', '4K UHD', '1080P Full HD'],
        'Video resolution' => ['3840 × 2160', '3840 × 2160', '1920 × 1080'],
        'Photo resolution' => ['3840 × 2160', '3840 × 2160', '2688 × 1520'],
        'Image sensor' => ['1/2.8" Sony STARVIS', '1/2.8" Sony STARVIS', '1/3" OmniVision CMOS'],
        'Field of view' => ['110°', '110°', '110°'],
        'Aperture / focal length' => ['F2.4 / 2.8 mm', 'F2.4 / 2.8 mm', 'F2.4 / 2.8 mm'],
        'Focus range' => ['2 m – infinity', '2 m – infinity', '3 m – infinity'],
        'Shutter speed' => ['1/20,000 s – 15 s', '1/20,000 s – 15 s', '1/20,000 s – 1.4 s'],
        'ISO' => ['100 – 3200', '100 – 3200', '100 – 4000'],
        'Capture modes' => ['Time-lapse, photo', 'Time-lapse, photo', 'Time-lapse, photo, video'],
        'Capture interval' => ['1 s – 24 h', '1 s – 24 h', '0.5 s – 24 h'],
        'Connectivity' => ['4G LTE Cat 4 + dual-band Wi-Fi', 'Dual-band Wi-Fi (2.4/5 GHz)', 'Dual-band Wi-Fi (2.4/5 GHz)'],
        'Live view' => ['Yes', 'Yes', 'No'],
        'Cloud sync' => ['Google Drive, FTP', 'Google Drive, FTP', 'Google Drive, FTP'],
        'Schedule' => ['Up to 6 time slots/day', 'Up to 6 time slots/day', 'Up to 6 time slots/day'],
        'Built-in backup battery' => ['10,500 mAh', '10,500 mAh', '4,400 mAh'],
        'Power input' => ['DC 12V ⎓ 2A', 'DC 12V ⎓ 2A', 'DC 12V ⎓ 2A (solar supported)'],
        'Weatherproofing' => ['IP67', 'IP67', 'IP67'],
        'Memory card' => ['microSD up to 512 GB', 'microSD up to 512 GB', 'microSD (128 GB included)'],
        'Operating temperature' => ['-10°C to 50°C', '-10°C to 50°C', '-10°C to 50°C'],
    ];
@endphp

@section('content')
    <x-page-hero eyebrow="Support · Camera comparison" title="ATL Series camera comparison"
        lead="All three ATL Series cameras share an IP67 aluminium housing, a 110° lens, remote control from the app or PC, automatic cloud sync and scheduled capture. Here's where they differ." />

    <section class="mx-auto max-w-7xl px-6 py-10">
        <div class="grid gap-6 md:grid-cols-3">
            @foreach ([
                ['Remote site, no Wi-Fi?', 'ATL4500G', 'atl4500g', 'Independent 4G LTE plus 4K. Insert a data SIM and the camera uploads on its own.'],
                ['Need footage for clients & marketing?', 'ATL4500', 'atl4500', 'Professional 4K over the site\'s existing Wi-Fi.'],
                ['Documenting progress internally?', 'ATL3500', 'atl3500', 'Cost-effective 1080P with Wi-Fi. Best value for large deployments.'],
            ] as [$question, $name, $slug, $why])
                <a href="{{ route('products.show', $slug) }}" class="group rounded-2xl border border-stone-200 p-7 transition hover:border-brand-400">
                    <p class="text-sm text-stone-500">{{ $question }}</p>
                    <p class="mt-2 font-display text-2xl text-stone-900">{{ $name }}</p>
                    <p class="mt-3 text-sm leading-relaxed text-stone-600">{{ $why }}</p>
                    <span class="mt-5 inline-flex items-center gap-1 text-sm font-medium text-brand-700">View camera <x-heroicon-o-arrow-right class="size-4 transition group-hover:translate-x-1" /></span>
                </a>
            @endforeach
        </div>

        <p class="mt-7 flex items-center gap-1.5 text-xs text-stone-500 md:hidden" aria-hidden="true">
            <x-heroicon-o-arrows-right-left class="size-4" /> Swipe the table sideways to see every model.
        </p>
        <div class="mt-2 overflow-x-auto rounded-2xl border border-stone-200 md:mt-7" tabindex="0" role="region" aria-label="Camera comparison table">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="bg-stone-50">
                    <tr>
                        <th class="sticky left-0 z-10 bg-stone-50 px-5 py-4 font-medium text-stone-500 shadow-[6px_0_8px_-6px_rgba(0,0,0,0.15)]">Specification</th>
                        @foreach ($models as $slug => $name)
                            <th class="px-5 py-4"><a href="{{ route('products.show', $slug) }}" class="font-display text-base text-stone-900 hover:text-brand-700">{{ $name }}</a></th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    @foreach ($rows as $label => $values)
                        <tr>
                            <th scope="row" class="sticky left-0 z-10 bg-white px-5 py-3 font-medium text-stone-500 shadow-[6px_0_8px_-6px_rgba(0,0,0,0.15)]">{{ $label }}</th>
                            @foreach ($values as $value)
                                <td class="px-5 py-3 text-stone-800">{{ $value }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-8 grid gap-8 md:grid-cols-2">
            <div class="rounded-2xl bg-stone-50 p-7">
                <h2 class="font-display text-xl text-stone-900">ATL4500G vs ATL4500</h2>
                <p class="mt-3 text-sm leading-relaxed text-stone-600">Same 4K camera. The ATL4500G adds a 4G LTE Cat 4 cellular module (Micro-SIM, carrier-unlocked), so it can upload and be managed remotely from sites with no Wi-Fi at all. The cellular module can't be added to an ATL4500 later, so choose up front.</p>
            </div>
            <div class="rounded-2xl bg-stone-50 p-7">
                <h2 class="font-display text-xl text-stone-900">ATL4500 series vs ATL3500</h2>
                <p class="mt-3 text-sm leading-relaxed text-stone-600">The ATL4500 series records 4K on a 1/2.8" Sony STARVIS low-light sensor and supports live view while recording. The ATL3500 records 1080P on a 1/3" sensor but adds a video mode and power-saving mode, at a lower price.</p>
            </div>
        </div>

        <p class="mt-8 text-sm text-stone-600">
            Looking at an off-grid or battery camera instead? See the <a href="{{ route('products.show', 'x500') }}" class="text-brand-700 underline">X500</a> and <a href="{{ route('products.show', 't330') }}" class="text-brand-700 underline">T330</a>, or take the <a href="{{ route('choose-camera') }}" class="text-brand-700 underline">camera selector</a>.
        </p>
    </section>
@endsection
