@extends('layouts.site', ['title' => 'Set-up Guide'])

@php
    $steps = [
        ['Download the app', 'Install ATLI Cam+ on your phone and register with your email or mobile number. For office use, also install ATLI Desk on your PC or Mac.', route('apps'), 'App download'],
        ['Power and storage', 'Insert a good-quality microSD card (U3/V30 recommended). Connect the original power adapter (12V for the ATL Series, 5V USB-C for X500 and T330) or fit three 18650 cells in the T330. Charge fully before the first install; that takes about 3-5 hours.', null, null],
        ['Connect the camera', 'Turn the camera on and add it in ATLI Cam+. Then join it to the site Wi-Fi, or insert a data-enabled Micro-SIM in the ATL4500G for 4G. The camera\'s QR code is on the reverse of the top cover (ATL Series).', null, null],
        ['Mount and frame', 'Fix the camera with the wall mount, C-clamp or strap at a high, stable point that will still see the whole site as it grows. Use live preview in the app to frame the shot, and avoid pointing it straight into the sun.', null, null],
        ['Set interval and schedule', 'Choose an interval (20 minutes or more works well for construction) and set up to 6 daily time slots so you only shoot working hours. Use the calculator to check your final video length.', route('calculator'), 'Timelapse calculator'],
        ['Turn on backup and alerts', 'Bind Google Drive or your FTP server for automatic upload, enable power and storage alerts, and share the camera with your team.', route('faq'), 'Help Center'],
    ];
@endphp

@section('content')
    <x-page-hero eyebrow="Support · Set-up" title="Set up your ATLI camera"
        lead="From unboxing to your first scheduled shoot in six steps." />

    <section class="mx-auto max-w-4xl px-6 py-20">
        <ol class="relative space-y-12 border-l border-stone-200 pl-10">
            @foreach ($steps as $i => [$heading, $text, $link, $linkLabel])
                <li class="relative">
                    <span class="absolute -left-[3.05rem] flex size-8 items-center justify-center rounded-full bg-brand-400 text-sm font-semibold text-ink">{{ $i + 1 }}</span>
                    <h2 class="font-display text-xl text-stone-900">{{ $heading }}</h2>
                    <p class="mt-2 leading-relaxed text-stone-600">{{ $text }}</p>
                    @if ($link)
                        <a href="{{ $link }}" class="mt-3 inline-flex items-center gap-1 text-sm font-medium text-brand-700 hover:text-brand-800">{{ $linkLabel }} <x-heroicon-o-arrow-right class="size-4" /></a>
                    @endif
                </li>
            @endforeach
        </ol>

        <div class="mt-20 grid gap-6 sm:grid-cols-3">
            <a href="{{ route('faq') }}#interval" class="rounded-2xl border border-stone-200 p-6 hover:border-brand-400">
                <x-heroicon-o-clock class="size-6 text-brand-700" />
                <p class="mt-3 font-medium text-stone-900">Best timelapse interval</p>
            </a>
            <a href="{{ route('faq') }}#power" class="rounded-2xl border border-stone-200 p-6 hover:border-brand-400">
                <x-heroicon-o-bolt class="size-6 text-brand-700" />
                <p class="mt-3 font-medium text-stone-900">Power consumption</p>
            </a>
            <a href="{{ route('faq') }}#solar" class="rounded-2xl border border-stone-200 p-6 hover:border-brand-400">
                <x-heroicon-o-sun class="size-6 text-brand-700" />
                <p class="mt-3 font-medium text-stone-900">Solar deployment</p>
            </a>
        </div>

        <div class="mt-12 rounded-2xl bg-stone-950 p-8 text-white sm:flex sm:items-center sm:justify-between">
            <div>
                <h2 class="font-display text-xl">Prefer us to install it?</h2>
                <p class="mt-1 text-sm text-stone-400">Our team handles site survey, mounting, power and network setup.</p>
            </div>
            <a href="{{ route('service') }}" class="mt-5 inline-flex shrink-0 rounded-full bg-brand-400 px-6 py-2.5 text-sm font-semibold text-ink hover:bg-brand-300 sm:mt-0">Book installation</a>
        </div>
    </section>
@endsection
