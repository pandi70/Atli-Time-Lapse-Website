@extends('layouts.site', ['title' => 'Request a Quote'])

@php
    $input = 'mt-1 w-full rounded-lg border border-stone-300 bg-white px-3.5 py-2.5 text-sm transition placeholder:text-stone-400 focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20';
    $label = 'block text-sm font-medium text-stone-700';
    $error = 'field-error mt-1 text-xs text-red-600';
    $fr = \App\Support\FormRules::HTML;
    $steps = [
        'details' => ['Your details', 'Name, email and mobile'],
        'project' => ['Product & site', 'What you need and where'],
        'needs' => ['Requirements', 'Power, network and timeline'],
    ];
@endphp

@section('content')
    <section class="bg-stone-950 text-white">
        <div class="mx-auto max-w-7xl px-6 py-7">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-300">Get pricing</p>
            <h1 class="mt-2 font-display text-3xl tracking-tight sm:text-4xl">Request a quote</h1>
            <p class="mt-2 max-w-2xl text-sm text-stone-400 sm:text-base">
                Takes about 2 minutes. We reply within one working day with pricing for your site, including delivery.
            </p>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-6 py-8 lg:grid lg:grid-cols-12 lg:gap-8">
        {{-- Left: progress + help. Stays in view while the form scrolls. --}}
        <aside class="hidden lg:col-span-4 lg:block">
            <div class="sticky top-32 space-y-5">
                <x-form-steps form="quoteForm" :steps="$steps" />

                <x-contact-help :email="$settings->sales_email ?: $settings->support_email">
                    <li class="flex items-center gap-2"><x-heroicon-o-check-circle class="size-4 text-emerald-600" /> No obligation, free quote</li>
                    <li class="flex items-center gap-2"><x-heroicon-o-check-circle class="size-4 text-emerald-600" /> Reply within one working day</li>
                    <li class="flex items-center gap-2"><x-heroicon-o-check-circle class="size-4 text-emerald-600" /> Installation available across India</li>
                </x-contact-help>
            </div>
        </aside>

        {{-- Right: the form --}}
        <form method="POST" action="{{ route('request-quote.store') }}" data-validate novalidate id="quoteForm"
            class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm sm:p-7 lg:col-span-8">
            @csrf
            <x-honeypot />

            {{-- 1 · Your details --}}
            <fieldset data-section="details">
                <legend class="flex items-center gap-2 text-sm font-semibold text-stone-900">
                    <span class="flex size-6 items-center justify-center rounded-full bg-brand-400 text-xs text-ink">1</span> Your details
                </legend>
                <div class="mt-4 grid gap-x-4 gap-y-4 sm:grid-cols-6">
                    <div class="sm:col-span-2">
                        <label for="first_name" class="{{ $label }}">First name</label>
                        <input type="text" name="first_name" id="first_name" value="{{ old('first_name') }}" required minlength="2" maxlength="40"
                            pattern="{{ $fr['person'] }}" data-msg-pattern="Use letters, spaces, dots, apostrophes and hyphens only." autocomplete="given-name" class="{{ $input }}">
                        <p id="first_name-error" class="{{ $error }}" @unless ($errors->has('first_name')) hidden @endunless>{{ $errors->first('first_name') }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="last_name" class="{{ $label }}">Last name</label>
                        <input type="text" name="last_name" id="last_name" value="{{ old('last_name') }}" required minlength="2" maxlength="40"
                            pattern="{{ $fr['person'] }}" data-msg-pattern="Use letters, spaces, dots, apostrophes and hyphens only." autocomplete="family-name" class="{{ $input }}">
                        <p id="last_name-error" class="{{ $error }}" @unless ($errors->has('last_name')) hidden @endunless>{{ $errors->first('last_name') }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="phone" class="{{ $label }}">Mobile number</label>
                        <input type="tel" name="phone" id="phone" value="{{ old('phone') }}" required maxlength="20" pattern="{{ $fr['mobile'] }}" data-digits="10-15"
                            data-msg-pattern="Enter a valid mobile number with 10 to 15 digits, e.g. +91 98765 43210." autocomplete="tel" inputmode="tel" placeholder="+91 98765 43210" class="{{ $input }}">
                        <p id="phone-error" class="{{ $error }}" @unless ($errors->has('phone')) hidden @endunless>{{ $errors->first('phone') }}</p>
                    </div>
                    <div class="sm:col-span-3">
                        <label for="business_email" class="{{ $label }}">Business email</label>
                        <input type="email" name="business_email" id="business_email" value="{{ old('business_email') }}" required maxlength="150"
                            pattern="{{ $fr['email'] }}" data-msg-pattern="Enter a valid email address, e.g. name@company.com." autocomplete="email" inputmode="email" placeholder="name@company.com" class="{{ $input }}">
                        <p id="business_email-error" class="{{ $error }}" @unless ($errors->has('business_email')) hidden @endunless>{{ $errors->first('business_email') }}</p>
                    </div>
                    <div class="sm:col-span-3">
                        <label for="company_name" class="{{ $label }}">Company / organization</label>
                        <input type="text" name="company_name" id="company_name" value="{{ old('company_name') }}" required minlength="2" maxlength="150"
                            pattern="{{ $fr['org'] }}" data-msg-pattern="Use letters, digits, spaces and . , &amp; ' ( ) - / only." autocomplete="organization" class="{{ $input }}">
                        <p id="company_name-error" class="{{ $error }}" @unless ($errors->has('company_name')) hidden @endunless>{{ $errors->first('company_name') }}</p>
                    </div>
                    <div class="sm:col-span-3">
                        <label for="designation" class="{{ $label }}">Designation <span class="font-normal text-stone-400">(optional)</span></label>
                        <input type="text" name="designation" id="designation" value="{{ old('designation') }}" maxlength="100" autocomplete="organization-title" placeholder="e.g. Project Manager" class="{{ $input }}">
                        <p id="designation-error" class="{{ $error }}" @unless ($errors->has('designation')) hidden @endunless>{{ $errors->first('designation') }}</p>
                    </div>
                    <div class="sm:col-span-3">
                        <label for="gstin" class="{{ $label }}">GSTIN <span class="font-normal text-stone-400">(optional, for a GST invoice)</span></label>
                        <input type="text" name="gstin" id="gstin" value="{{ old('gstin') }}" maxlength="15" pattern="[0-9A-Za-z]{15}" data-msg-pattern="A GSTIN has 15 letters and digits, e.g. 33ABCDE1234F1Z5." placeholder="e.g. 33ABCDE1234F1Z5" class="{{ $input }} uppercase">
                        <p id="gstin-error" class="{{ $error }}" @unless ($errors->has('gstin')) hidden @endunless>{{ $errors->first('gstin') }}</p>
                    </div>
                </div>
            </fieldset>

            {{-- 2 · Product & site --}}
            <fieldset class="mt-6 border-t border-stone-100 pt-5" data-section="project">
                <legend class="sr-only">Product and site</legend>
                <p class="flex items-center gap-2 text-sm font-semibold text-stone-900" aria-hidden="true">
                    <span class="flex size-6 items-center justify-center rounded-full bg-brand-400 text-xs text-ink">2</span> Product & site
                </p>
                <div class="mt-4 grid gap-x-4 gap-y-4 sm:grid-cols-6">
                    <div class="sm:col-span-4">
                        <label for="product_id" class="{{ $label }}">Product of interest <span class="font-normal text-stone-400">(optional)</span></label>
                        <div class="relative">
                            <select name="product_id" id="product_id" class="{{ $input }} appearance-none pr-9">
                                <option value="">Not sure yet / several products</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}" @selected((int) $selectedProductId === $product->id)>{{ $product->name }}</option>
                                @endforeach
                            </select>
                            <x-heroicon-o-chevron-down class="pointer-events-none absolute top-1/2 right-3 mt-0.5 size-4 -translate-y-1/2 text-stone-400" />
                        </div>
                        <p id="product_id-error" class="{{ $error }}" @unless ($errors->has('product_id')) hidden @endunless>{{ $errors->first('product_id') }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="quantity" class="{{ $label }}">Quantity <span class="font-normal text-stone-400">(optional)</span></label>
                        <input type="number" name="quantity" id="quantity" value="{{ old('quantity') }}" min="1" max="10000" step="1" inputmode="numeric" placeholder="e.g. 2" class="{{ $input }}">
                        <p id="quantity-error" class="{{ $error }}" @unless ($errors->has('quantity')) hidden @endunless>{{ $errors->first('quantity') }}</p>
                    </div>
                    <div class="sm:col-span-6 -mt-1">
                        <label class="inline-flex items-center gap-2 text-sm text-stone-700">
                            <input type="hidden" name="needs_solar" value="0">
                            <input type="checkbox" name="needs_solar" value="1" @checked(old('needs_solar')) class="size-4 rounded border-stone-300 text-brand-500 focus:ring-brand-400">
                            No mains power on site: quote with a solar power kit
                        </label>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="country" class="{{ $label }}">Country</label>
                        <input type="text" name="country" id="country" value="{{ old('country', 'India') }}" required minlength="2" maxlength="100"
                            pattern="{{ $fr['place'] }}" data-msg-pattern="Use letters, spaces, dots and hyphens only." autocomplete="country-name" class="{{ $input }}">
                        <p id="country-error" class="{{ $error }}" @unless ($errors->has('country')) hidden @endunless>{{ $errors->first('country') }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="city" class="{{ $label }}">City</label>
                        <input type="text" name="city" id="city" value="{{ old('city') }}" required minlength="2" maxlength="100"
                            pattern="{{ $fr['place'] }}" data-msg-pattern="Use letters, spaces, dots and hyphens only." autocomplete="address-level2" placeholder="e.g. Chennai" class="{{ $input }}">
                        <p id="city-error" class="{{ $error }}" @unless ($errors->has('city')) hidden @endunless>{{ $errors->first('city') }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="state_id" class="{{ $label }}">State <span class="font-normal text-stone-400">(India)</span></label>
                        <div class="relative">
                            <select name="state_id" id="state_id" autocomplete="address-level1" class="{{ $input }} appearance-none pr-9">
                                <option value="">Select state</option>
                                @foreach ($states as $state)
                                    <option value="{{ $state->id }}" @selected((int) old('state_id') === $state->id)>{{ $state->name }}</option>
                                @endforeach
                            </select>
                            <x-heroicon-o-chevron-down class="pointer-events-none absolute top-1/2 right-3 mt-0.5 size-4 -translate-y-1/2 text-stone-400" />
                        </div>
                        <p id="state_id-error" class="{{ $error }}" @unless ($errors->has('state_id')) hidden @endunless>{{ $errors->first('state_id') }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="postal_code" class="{{ $label }}">PIN code <span class="font-normal text-stone-400">(required in India)</span></label>
                        <input type="text" name="postal_code" id="postal_code" value="{{ old('postal_code') }}" maxlength="10"
                            pattern="{{ $fr['postal'] }}" data-msg-pattern="3 to 10 letters, digits, spaces or hyphens." autocomplete="postal-code" placeholder="e.g. 600083" class="{{ $input }}">
                        <p id="postal_code-error" class="{{ $error }}" @unless ($errors->has('postal_code')) hidden @endunless>{{ $errors->first('postal_code') }}</p>
                    </div>
                </div>
            </fieldset>

            {{-- 3 · Requirements --}}
            <fieldset class="mt-6 border-t border-stone-100 pt-5" data-section="needs">
                <legend class="sr-only">Requirements</legend>
                <p class="flex items-center gap-2 text-sm font-semibold text-stone-900" aria-hidden="true">
                    <span class="flex size-6 items-center justify-center rounded-full bg-brand-400 text-xs text-ink">3</span> Requirements
                </p>

                <div class="mt-3">
                    <p class="text-xs text-stone-500" id="quick-picks-help">Tap what applies, it's added to your message:</p>
                    <div class="mt-2 flex flex-wrap gap-1.5" role="group" aria-describedby="quick-picks-help">
                        @foreach (['Mains (AC) power on site', 'No power: solar / battery', '4G signal available', 'Wi-Fi available', 'No network on site', 'Project 6–12 months', 'Project 1–2 years', 'Need installation'] as $pick)
                            <button type="button" data-quick-pick="{{ $pick }}" data-target="requirements" aria-pressed="false"
                                class="rounded-full border border-stone-300 px-3 py-1 text-xs text-stone-700 transition hover:border-brand-400 aria-pressed:border-brand-400 aria-pressed:bg-brand-50 aria-pressed:text-stone-900">
                                + {{ $pick }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="mt-3">
                    <label for="requirements" class="{{ $label }}">Project requirements & site details</label>
                    <textarea name="requirements" id="requirements" rows="4" required minlength="10" maxlength="5000" data-counter data-autogrow
                        placeholder="e.g. 20-floor residential tower in Chennai, 18-month build, AC power on the site office roof, good 4G signal."
                        class="{{ $input }} resize-none">{{ old('requirements') }}</textarea>
                    <p id="requirements-error" class="{{ $error }}" @unless ($errors->has('requirements')) hidden @endunless>{{ $errors->first('requirements') }}</p>
                </div>
            </fieldset>

            <div class="mt-6 flex flex-col-reverse gap-3 border-t border-stone-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-stone-500"><span class="text-red-500">*</span> Required fields. We only use your details to prepare your quote.</p>
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-full bg-brand-400 px-7 py-3 text-sm font-semibold text-ink transition hover:bg-brand-300">
                    Request my quote <x-heroicon-o-arrow-right class="size-4" />
                </button>
            </div>
        </form>
    </div>

@endsection
