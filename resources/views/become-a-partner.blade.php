@extends('layouts.site', ['title' => 'Become a Partner'])

@section('content')

    <section class="bg-stone-950 text-white">
        <div class="mx-auto max-w-7xl px-6 py-10">
            <span class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-400">Partner with us</span>
            <h1 class="mt-5 font-display text-4xl tracking-tight sm:text-5xl">Become a partner</h1>
            <p class="mt-5 max-w-2xl text-lg text-stone-400">
                Distributors, resellers, and system integrators — tell us about your business and we'll follow up about working together.
            </p>
        </div>
    </section>

    <div class="mx-auto max-w-3xl px-6 py-10">
        <form method="POST" action="{{ route('become-a-partner.store') }}" data-validate novalidate class="rounded-2xl bg-white p-6 shadow-sm sm:p-8">
            @csrf
            <x-honeypot />

            <div class="grid gap-x-6 gap-y-5 sm:grid-cols-2">
                <x-form-field name="first_name" label="First name" required minlength="2" maxlength="40" :pattern="\App\Support\FormRules::HTML['person']" data-msg-pattern="Use letters, spaces, dots, apostrophes and hyphens only." autocomplete="given-name" hint="Up to 40 characters." />

                <x-form-field name="last_name" label="Last name" required minlength="2" maxlength="40" :pattern="\App\Support\FormRules::HTML['person']" data-msg-pattern="Use letters, spaces, dots, apostrophes and hyphens only." autocomplete="family-name" hint="Up to 40 characters." />

                <div>
                    <label for="business_email" class="block text-sm font-medium text-stone-700">Business email</label>
                    <input
                        type="email" name="business_email" id="business_email" value="{{ old('business_email') }}" maxlength="150" pattern="{{ \App\Support\FormRules::HTML['email'] }}" data-msg-pattern="Enter a valid email address, e.g. name@company.com." autocomplete="email" inputmode="email" required
                        class="mt-1.5 w-full rounded-lg border border-stone-300 bg-white px-4 py-2.5 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20"
                    >
                    <p id="business_email-error" class="field-error mt-1 text-sm text-red-600" @unless ($errors->has('business_email')) hidden @endunless>{{ $errors->first('business_email') }}</p>
                </div>

                <x-form-field name="phone" label="Mobile number" type="tel" required maxlength="20" :pattern="\App\Support\FormRules::HTML['mobile']" data-msg-pattern="Enter a valid mobile number with 10 to 15 digits, e.g. +91 98765 43210." data-digits="10-15" autocomplete="tel" inputmode="tel" placeholder="+91 98765 43210" />

                <div>
                    <label for="company_name" class="block text-sm font-medium text-stone-700">Company name</label>
                    <input
                        type="text" name="company_name" id="company_name" value="{{ old('company_name') }}" minlength="2" maxlength="150" pattern="{{ \App\Support\FormRules::HTML['org'] }}" data-msg-pattern="Use letters, digits, spaces and . , &amp; ' ( ) - / only." autocomplete="organization" required
                        class="mt-1.5 w-full rounded-lg border border-stone-300 bg-white px-4 py-2.5 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20"
                    >
                    <p id="company_name-error" class="field-error mt-1 text-sm text-red-600" @unless ($errors->has('company_name')) hidden @endunless>{{ $errors->first('company_name') }}</p>
                </div>

                <div>
                    <label for="website" class="block text-sm font-medium text-stone-700">Website <span class="font-normal text-stone-400">(optional)</span></label>
                    <input
                        type="text" inputmode="url" name="website" id="website" value="{{ old('website') }}" maxlength="255" autocomplete="url"
                        pattern="(https?://)?[A-Za-z0-9\-]+(\.[A-Za-z0-9\-]+)*\.[A-Za-z]{2,}(/\S*)?" data-msg-pattern="Enter a website address, e.g. www.yourcompany.com." data-normalize-url
                        placeholder="e.g. www.yourcompany.com" aria-describedby="website-hint website-error"
                        class="mt-1.5 w-full rounded-lg border border-stone-300 bg-white px-4 py-2.5 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20"
                    >
                    <p id="website-hint" class="mt-1 text-xs text-stone-500">No need to type https://, we add it for you.</p>
                    <p id="website-error" class="field-error mt-1 text-sm text-red-600" @unless ($errors->has('website')) hidden @endunless>{{ $errors->first('website') }}</p>
                </div>

                <div>
                    <label for="region" class="block text-sm font-medium text-stone-700">Region</label>
                    <div class="relative mt-1.5">
                        <select
                            name="region" id="region" required
                            class="w-full appearance-none rounded-lg border border-stone-300 bg-white px-4 py-2.5 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20"
                        >
                            <option value="" disabled {{ old('region') ? '' : 'selected' }}>Select a region</option>
                            @foreach ($regions as $region)
                                <option value="{{ $region->name }}" @selected(old('region') === $region->name)>{{ $region->name }}</option>
                            @endforeach
                        </select>
                        <x-heroicon-o-chevron-down class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-stone-400" />
                    </div>
                    <p id="region-error" class="field-error mt-1 text-sm text-red-600" @unless ($errors->has('region')) hidden @endunless>{{ $errors->first('region') }}</p>
                </div>

                <div>
                    <label for="partner_type" class="block text-sm font-medium text-stone-700">Partner type</label>
                    <div class="relative mt-1.5">
                        <select
                            name="partner_type" id="partner_type" required
                            class="w-full appearance-none rounded-lg border border-stone-300 bg-white px-4 py-2.5 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20"
                        >
                            <option value="" disabled {{ old('partner_type') ? '' : 'selected' }}>Select a type</option>
                            @foreach (['Distributor', 'Reseller', 'System Integrator', 'Other'] as $option)
                                <option value="{{ $option }}" @selected(old('partner_type') === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                        <x-heroicon-o-chevron-down class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-stone-400" />
                    </div>
                    <p id="partner_type-error" class="field-error mt-1 text-sm text-red-600" @unless ($errors->has('partner_type')) hidden @endunless>{{ $errors->first('partner_type') }}</p>
                </div>

                <div class="sm:col-span-2">
                    <label for="message" class="block text-sm font-medium text-stone-700">Tell us about your business <span class="font-normal text-stone-400">(optional)</span></label>
                    <textarea
                        name="message" id="message" minlength="10" maxlength="5000" data-counter rows="5"
                        class="mt-1.5 w-full rounded-lg border border-stone-300 bg-white px-4 py-2.5 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20"
                    >{{ old('message') }}</textarea>
                    <p id="message-error" class="field-error mt-1 text-sm text-red-600" @unless ($errors->has('message')) hidden @endunless>{{ $errors->first('message') }}</p>
                </div>
            </div>

            <button type="submit" class="mt-6 inline-flex items-center gap-2 rounded-full bg-brand-400 px-7 py-3 text-sm font-semibold text-ink transition hover:bg-brand-300">
                Submit application
                <x-heroicon-o-arrow-right class="size-4" />
            </button>
        </form>
    </div>

@endsection
