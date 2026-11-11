@extends('layouts.site', ['title' => 'Service'])

@php
    $process = [
        ['Requirement assessment', 'We understand your project timeline, site and the footage you need.'],
        ['Site survey', 'We visit to choose camera positions, and plan power and network.'],
        ['Installation', 'Cameras, mounts, solar or mains power, and 4G/Wi-Fi are installed and secured.'],
        ['Testing', 'Framing, schedule, upload and alerts are verified on site.'],
        ['Monitoring', 'We track uptime and send periodic progress updates.'],
        ['Maintenance', 'Lens cleaning, firmware updates and fast troubleshooting.'],
        ['Delivery', 'The final edited time-lapse film is delivered at project completion.'],
    ];
@endphp

@section('content')
    <x-page-hero eyebrow="Support · Service" title="Installation, repair & project service"
        lead="From a single repair to end-to-end construction time-lapse, with survey, installation, maintenance and the final film handled by our team." />

    <section class="mx-auto max-w-7xl px-6 py-20">
        <h2 class="font-display text-3xl tracking-tight text-stone-900">How project service works</h2>
        <ol class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($process as $i => [$heading, $text])
                <li class="rounded-2xl border border-stone-200 p-6">
                    <span class="text-xs font-semibold text-brand-700">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                    <h3 class="mt-2 font-medium text-stone-900">{{ $heading }}</h3>
                    <p class="mt-1 text-sm leading-relaxed text-stone-600">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    <section class="border-t border-stone-200 bg-stone-50 py-20">
        <div class="mx-auto grid max-w-6xl gap-16 px-6 lg:grid-cols-5">
            <div class="lg:col-span-3">
                <h2 class="font-display text-2xl text-stone-900">Request service</h2>
                @if (session('status'))
                    <div class="mt-6 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800">
                        <x-heroicon-o-check-circle class="mt-0.5 size-5 shrink-0" /> {{ session('status') }}
                    </div>
                @endif
                <form method="POST" action="{{ route('service.store') }}" class="mt-6 grid gap-5 sm:grid-cols-2">
                    @csrf
                    <x-form-field name="name" label="Full name" required />
                    <x-form-field name="phone" label="Phone" type="tel" required />
                    <x-form-field name="email" label="Email" type="email" required />
                    <x-form-field name="request_type" label="What do you need?" :options="$serviceTypes" required />
                    <x-form-field name="model" label="Camera model" :options="$cameras->all()" />
                    <x-form-field name="serial_number" label="Serial number" />
                    <x-form-field name="location" label="Site location" class="sm:col-span-2" hint="City / site address" />
                    <x-form-field name="message" label="Details" type="textarea" required class="sm:col-span-2" />
                    <div class="sm:col-span-2">
                        <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-brand-400 px-7 py-3 text-sm font-semibold text-ink transition hover:bg-brand-300">
                            Send request <x-heroicon-o-paper-airplane class="size-4" />
                        </button>
                    </div>
                </form>
            </div>
            <aside class="lg:col-span-2">
                <div class="rounded-2xl bg-white p-7 ring-1 ring-stone-200">
                    <h2 class="font-display text-lg text-stone-900">Need help right now?</h2>
                    <dl class="mt-5 space-y-4 text-sm">
                        @if ($settings->phone)
                            <div><dt class="text-xs uppercase tracking-widest text-stone-500">Toll-free</dt><dd class="mt-1 text-stone-900">{{ $settings->phone }}</dd></div>
                        @endif
                        @if ($settings->whatsapp)
                            <div><dt class="text-xs uppercase tracking-widest text-stone-500">WhatsApp</dt><dd class="mt-1"><a href="https://wa.me/91{{ preg_replace('/\D/', '', $settings->whatsapp) }}" class="text-stone-900 underline" target="_blank" rel="noopener">{{ $settings->whatsapp }}</a></dd></div>
                        @endif
                        @if ($settings->support_email)
                            <div><dt class="text-xs uppercase tracking-widest text-stone-500">Email</dt><dd class="mt-1"><a href="mailto:{{ $settings->support_email }}" class="text-stone-900 underline">{{ $settings->support_email }}</a></dd></div>
                        @endif
                    </dl>
                    <p class="mt-6 text-sm text-stone-600">Many issues are solved in minutes in the <a href="{{ route('faq') }}" class="text-brand-700 underline">Help Center</a>.</p>
                </div>
            </aside>
        </div>
    </section>
@endsection
