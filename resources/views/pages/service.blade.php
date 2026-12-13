@extends('layouts.site', ['title' => 'Service'])

@php
    $fr = \App\Support\FormRules::HTML;
    $namePattern = 'Use letters, spaces, dots, apostrophes and hyphens only.';
    $steps = [
        'type' => ['Request type', 'What you need'],
        'details' => ['Your details', 'Name, mobile and email'],
        'issue' => ['Camera & details', 'Site and what is happening'],
    ];
    $typeIcons = ['heroicon-o-map-pin', 'heroicon-o-wrench-screwdriver', 'heroicon-o-sparkles', 'heroicon-o-film'];
    $process = [
        ['Requirement assessment', 'Your timeline, site and the footage you need.'],
        ['Site survey', 'Camera positions, power and network planned.'],
        ['Installation', 'Cameras, mounts, power and 4G/Wi-Fi installed.'],
        ['Testing', 'Framing, schedule, upload and alerts verified.'],
        ['Monitoring', 'Uptime tracked, periodic progress updates.'],
        ['Maintenance', 'Lens cleaning, firmware, fast troubleshooting.'],
        ['Delivery', 'The final edited time-lapse film.'],
    ];
@endphp

@section('content')
    <x-form-hero eyebrow="Support · Service" title="Request service"
        lead="Repairs, maintenance, installation or a full project time-lapse service. Takes about 2 minutes; our team replies within one working day." />

    <div class="mx-auto max-w-7xl px-6 py-8 lg:grid lg:grid-cols-12 lg:gap-8">
        <aside class="hidden lg:col-span-4 lg:block">
            <div class="sticky top-32 space-y-5">
                <x-form-steps form="serviceForm" :steps="$steps" />
                <x-contact-help title="Need help right now?">
                    <li>Many issues are solved in minutes in the <a href="{{ route('faq') }}" class="text-brand-700 underline">Help Center</a>.</li>
                </x-contact-help>
            </div>
        </aside>

        <form method="POST" action="{{ route('service.store') }}" data-validate novalidate id="serviceForm"
            class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm sm:p-7 lg:col-span-8">
            @csrf
            <x-honeypot />

            <x-form-section number="1" title="What do you need?" section="type" first cols="sm:grid-cols-2">
                @foreach ($serviceTypes as $i => $type)
                    <label class="group flex min-w-0 cursor-pointer items-center gap-3 rounded-xl border border-stone-200 px-4 py-3 text-sm transition hover:border-brand-400 has-checked:border-brand-400 has-checked:bg-brand-50 has-focus-visible:ring-2 has-focus-visible:ring-brand-400/40">
                        <input type="radio" name="request_type" value="{{ $type }}" class="sr-only" required @checked(old('request_type') === $type)
                            data-msg-required="Choose what you need help with." aria-describedby="request_type-error">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-stone-100 text-brand-700">
                            <x-dynamic-component :component="$typeIcons[$i] ?? 'heroicon-o-wrench'" class="size-5" />
                        </span>
                        <span class="flex-1 font-medium leading-snug text-stone-900">{{ $type }}</span>
                        <span class="hidden size-5 shrink-0 items-center justify-center rounded-full bg-brand-400 text-ink group-has-checked:flex" aria-hidden="true"><x-heroicon-o-check class="size-3.5" /></span>
                    </label>
                @endforeach
                <p id="request_type-error" class="field-error text-xs text-red-600 sm:col-span-2" @unless ($errors->has('request_type')) hidden @endunless>{{ $errors->first('request_type') }}</p>
            </x-form-section>

            <x-form-section number="2" title="Your details" section="details">
                <x-form-field name="first_name" label="First name" class="sm:col-span-2" required minlength="2" maxlength="40" :pattern="$fr['person']" :data-msg-pattern="$namePattern" autocomplete="given-name" />
                <x-form-field name="last_name" label="Last name" class="sm:col-span-2" required minlength="2" maxlength="40" :pattern="$fr['person']" :data-msg-pattern="$namePattern" autocomplete="family-name" />
                <x-form-field name="phone" label="Mobile number" type="tel" class="sm:col-span-2" required maxlength="20" :pattern="$fr['mobile']" data-msg-pattern="Enter a valid mobile number with 10 to 15 digits, e.g. +91 98765 43210." data-digits="10-15" autocomplete="tel" inputmode="tel" placeholder="+91 98765 43210" />
                <x-form-field name="email" label="Email" type="email" class="sm:col-span-6" required maxlength="150" :pattern="$fr['email']" data-msg-pattern="Enter a valid email address, e.g. name@company.com." autocomplete="email" inputmode="email" placeholder="name@company.com" />
            </x-form-section>

            <x-form-section number="3" title="Camera & details" section="issue">
                <x-form-field name="model" label="Camera model" class="sm:col-span-2" :options="$cameras->all()" data-optional data-empty="Select / not sure" />
                <x-form-field name="serial_number" label="Serial number" class="sm:col-span-2" data-optional minlength="4" maxlength="50" :pattern="$fr['serial']" data-msg-pattern="Use letters, digits, hyphens and slashes only."
                    hint="On the label / QR code." />
                <x-form-field name="location" label="Site location" class="sm:col-span-2" data-optional minlength="2" maxlength="255" hint="City / site address." placeholder="e.g. Whitefield, Bengaluru" />

                <x-quick-picks target="message" class="sm:col-span-6"
                    :picks="['Camera offline', 'No images uploading', 'Battery / solar issue', 'Lens cleaning', 'Re-aim camera', 'Need site survey']" />
                <div class="sm:col-span-6">
                    <label for="message" class="block text-sm font-medium text-stone-700">Details <span class="text-red-500">*</span></label>
                    <textarea name="message" id="message" rows="4" required minlength="10" maxlength="5000" data-counter data-autogrow
                        placeholder="What is happening, when it started, any error lights or app messages."
                        class="mt-1 w-full resize-none rounded-lg border border-stone-300 bg-white px-3.5 py-2.5 text-sm transition placeholder:text-stone-400 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20"
                        aria-describedby="message-error">{{ old('message') }}</textarea>
                    <p id="message-error" class="field-error mt-1 text-xs text-red-600" @unless ($errors->has('message')) hidden @endunless>{{ $errors->first('message') }}</p>
                </div>
            </x-form-section>

            <div class="mt-6 flex flex-col-reverse gap-3 border-t border-stone-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-stone-500"><span class="text-red-500">*</span> Required fields. We reply within one working day.</p>
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-full bg-brand-400 px-7 py-3 text-sm font-semibold text-ink transition hover:bg-brand-300">
                    Send request <x-heroicon-o-paper-airplane class="size-4" />
                </button>
            </div>
        </form>
    </div>

    <section class="border-t border-stone-200 bg-stone-50">
        <div class="mx-auto max-w-7xl px-6 py-8">
            <h2 class="font-display text-2xl tracking-tight text-stone-900">How project service works</h2>
            <ol class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-7">
                @foreach ($process as $i => [$heading, $text])
                    <li class="rounded-xl border border-stone-200 bg-white p-4">
                        <span class="text-xs font-semibold text-brand-700">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <h3 class="mt-1 text-sm font-medium text-stone-900">{{ $heading }}</h3>
                        <p class="mt-1 text-xs leading-relaxed text-stone-600">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <script>
        // Tailor hints and the message placeholder to the chosen request type.
        (() => {
            const form = document.getElementById('serviceForm');
            if (!form) return;
            const serialHint = document.getElementById('serial_number-hint');
            const locationHint = document.getElementById('location-hint');
            const message = document.getElementById('message');
            const tips = {
                'Installation & site survey': ['Not needed for a new installation.', 'Full site address, so we can plan the survey.', 'Site type, mounting point, power and network available.'],
                'Repair / technical issue': ['Needed for repairs: on the label / QR code.', 'Where the camera is now (city / site).', 'What is wrong, when it started, any error lights or app messages.'],
                'Maintenance visit': ['Helps us bring the right parts.', 'Full site address for the visit.', 'What needs checking: cleaning, battery, mount, re-aiming.'],
                'Project time-lapse service': ['Only if you already have an ATLI camera.', 'Project site address.', 'Project length, start date and the kind of film you need.'],
            };
            const defaults = [serialHint?.textContent, locationHint?.textContent, message?.placeholder];
            const apply = () => {
                const t = tips[form.querySelector('input[name="request_type"]:checked')?.value] || defaults;
                if (serialHint) serialHint.textContent = t[0];
                if (locationHint) locationHint.textContent = t[1];
                if (message) message.placeholder = t[2];
            };
            form.querySelectorAll('input[name="request_type"]').forEach((r) => r.addEventListener('change', apply));
            apply();
        })();
    </script>
@endsection
