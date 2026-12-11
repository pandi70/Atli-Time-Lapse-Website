@extends('layouts.site', ['title' => 'Contact Us'])

@php
    $fr = \App\Support\FormRules::HTML;
    $namePattern = 'Use letters, spaces, dots, apostrophes and hyphens only.';
    $steps = [
        'details' => ['Your details', 'Name, mobile and email'],
        'message' => ['Your message', 'Topic and question'],
    ];
    $links = [
        ['request-quote', 'Request a quote', 'Pricing for your site', 'heroicon-o-document-currency-rupee'],
        ['service', 'Request service', 'Repair, maintenance, install', 'heroicon-o-wrench-screwdriver'],
        ['warranty', 'Register warranty', 'One-year cover', 'heroicon-o-shield-check'],
        ['faq', 'Help Center', 'Answers in minutes', 'heroicon-o-question-mark-circle'],
    ];
@endphp

@section('content')
    <x-form-hero eyebrow="Get in touch" title="Contact us"
        lead="Questions about a camera, a bulk order or a partnership? Send a message and we'll reply within one working day." />

    <div class="mx-auto max-w-7xl px-6 py-8 lg:grid lg:grid-cols-12 lg:gap-8">
        <aside class="mb-6 lg:col-span-4 lg:mb-0">
            <div class="space-y-5 lg:sticky lg:top-32">
                <div class="rounded-2xl bg-stone-50 p-5 text-sm">
                    <p class="font-semibold text-stone-900">Reach us directly</p>
                    <ul class="mt-3 space-y-2.5 text-stone-600">
                        @if ($settings->phone)
                            <li class="flex items-center gap-2"><x-heroicon-o-phone class="size-4 shrink-0 text-brand-700" />
                                <a href="tel:{{ $settings->dialNumber() }}" class="hover:text-stone-900">{{ $settings->phone }}</a></li>
                        @endif
                        @if ($settings->whatsapp)
                            <li class="flex items-center gap-2"><x-heroicon-o-chat-bubble-left-right class="size-4 shrink-0 text-brand-700" />
                                <a href="https://wa.me/91{{ preg_replace('/\D/', '', $settings->whatsapp) }}" target="_blank" rel="noopener" class="hover:text-stone-900">WhatsApp {{ $settings->whatsapp }}</a></li>
                        @endif
                        @if ($settings->support_email)
                            <li class="flex items-center gap-2"><x-heroicon-o-lifebuoy class="size-4 shrink-0 text-brand-700" />
                                <span>Support: <a href="mailto:{{ $settings->support_email }}" class="break-all hover:text-stone-900">{{ $settings->support_email }}</a></span></li>
                        @endif
                        @if ($settings->sales_email)
                            <li class="flex items-center gap-2"><x-heroicon-o-envelope class="size-4 shrink-0 text-brand-700" />
                                <span>Sales: <a href="mailto:{{ $settings->sales_email }}" class="break-all hover:text-stone-900">{{ $settings->sales_email }}</a></span></li>
                        @endif
                        @if ($settings->address)
                            <li class="flex items-start gap-2"><x-heroicon-o-map-pin class="mt-0.5 size-4 shrink-0 text-brand-700" /> <span>{{ $settings->address }}</span></li>
                        @endif
                    </ul>
                </div>

                <div class="hidden lg:block">
                    <x-form-steps form="contactForm" :steps="$steps" />
                </div>

                <nav aria-label="Other ways we can help" class="grid grid-cols-2 gap-2">
                    @foreach ($links as [$route, $title, $sub, $icon])
                        <a href="{{ route($route) }}" class="rounded-xl border border-stone-200 p-3 transition hover:border-brand-400">
                            <x-dynamic-component :component="$icon" class="size-5 text-brand-700" />
                            <span class="mt-1.5 block text-sm font-medium text-stone-900">{{ $title }}</span>
                            <span class="block text-xs text-stone-500">{{ $sub }}</span>
                        </a>
                    @endforeach
                </nav>
            </div>
        </aside>

        <form method="POST" action="{{ route('contact.store') }}" data-validate novalidate id="contactForm"
            class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm sm:p-7 lg:col-span-8 lg:self-start">
            @csrf
            <x-honeypot />

            <x-form-section number="1" title="Your details" section="details" first>
                <x-form-field name="first_name" label="First name" class="sm:col-span-3" required minlength="2" maxlength="40" :pattern="$fr['person']" :data-msg-pattern="$namePattern" autocomplete="given-name" />
                <x-form-field name="last_name" label="Last name" class="sm:col-span-3" required minlength="2" maxlength="40" :pattern="$fr['person']" :data-msg-pattern="$namePattern" autocomplete="family-name" />
                <x-form-field name="email" label="Email" type="email" class="sm:col-span-3" required maxlength="150" :pattern="$fr['email']" data-msg-pattern="Enter a valid email address, e.g. name@company.com." autocomplete="email" inputmode="email" placeholder="name@company.com" />
                <x-form-field name="phone" label="Mobile number" type="tel" class="sm:col-span-3" required maxlength="20" :pattern="$fr['mobile']" data-msg-pattern="Enter a valid mobile number with 10 to 15 digits, e.g. +91 98765 43210." data-digits="10-15" autocomplete="tel" inputmode="tel" placeholder="+91 98765 43210" />
            </x-form-section>

            <x-form-section number="2" title="Your message" section="message">
                <x-quick-picks target="message" class="sm:col-span-6" label="What is it about? Tap to add a topic:"
                    :picks="['Product question', 'Bulk order', 'Partnership', 'Technical support', 'Demo request', 'Other']" />
                <div class="sm:col-span-6">
                    <label for="message" class="block text-sm font-medium text-stone-700">Message <span class="text-red-500">*</span></label>
                    <textarea name="message" id="message" rows="4" required minlength="10" maxlength="5000" data-counter data-autogrow
                        placeholder="How can we help? Include the camera model, quantity or site if relevant."
                        class="mt-1 w-full resize-none rounded-lg border border-stone-300 bg-white px-3.5 py-2.5 text-sm transition placeholder:text-stone-400 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20"
                        aria-describedby="message-error">{{ old('message') }}</textarea>
                    <p id="message-error" class="field-error mt-1 text-xs text-red-600" @unless ($errors->has('message')) hidden @endunless>{{ $errors->first('message') }}</p>
                </div>
            </x-form-section>

            <div class="mt-6 flex flex-col-reverse gap-3 border-t border-stone-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-stone-500"><span class="text-red-500">*</span> Required fields. We reply within one working day.</p>
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-full bg-brand-400 px-7 py-3 text-sm font-semibold text-ink transition hover:bg-brand-300">
                    Send message <x-heroicon-o-paper-airplane class="size-4" />
                </button>
            </div>
        </form>
    </div>
@endsection
