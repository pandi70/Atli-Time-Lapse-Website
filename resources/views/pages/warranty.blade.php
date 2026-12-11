@extends('layouts.site', ['title' => 'Warranty Registration'])

@php
    $fr = \App\Support\FormRules::HTML;
    $namePattern = 'Use letters, spaces, dots, apostrophes and hyphens only.';
    $orgPattern = "Use letters, digits, spaces and . , & ' ( ) - / only.";
    $steps = [
        'details' => ['Your details', 'Name, mobile and email'],
        'camera' => ['Camera', 'Model and serial number'],
        'purchase' => ['Purchase', 'Date, seller and invoice'],
    ];
@endphp

@section('content')
    <x-form-hero eyebrow="Support · Warranty" title="Warranty registration"
        lead="Takes about 1 minute. Every ATLI camera has a one-year warranty from the purchase date; register it so your details are on file if you ever need service." />

    <div class="mx-auto max-w-7xl px-6 py-8 lg:grid lg:grid-cols-12 lg:gap-8">
        <aside class="hidden lg:col-span-4 lg:block">
            <div class="sticky top-32 space-y-5">
                <x-form-steps form="warrantyForm" :steps="$steps" />

                <div class="rounded-2xl bg-stone-50 p-5 text-sm">
                    <p class="font-semibold text-stone-900">Warranty terms</p>
                    <ul class="mt-3 space-y-2 text-stone-600">
                        <li class="flex gap-2"><x-heroicon-o-check class="mt-0.5 size-4 shrink-0 text-brand-700" /> 1 year from the date on your invoice.</li>
                        <li class="flex gap-2"><x-heroicon-o-check class="mt-0.5 size-4 shrink-0 text-brand-700" /> Covers manufacturing defects under normal use.</li>
                        <li class="flex gap-2"><x-heroicon-o-x-mark class="mt-0.5 size-4 shrink-0 text-stone-400" /> Not covered: physical damage, or repair by anyone not authorised by ATLI.</li>
                        <li class="flex gap-2"><x-heroicon-o-document-text class="mt-0.5 size-4 shrink-0 text-brand-700" /> Keep your invoice; it's needed for every claim.</li>
                    </ul>
                </div>

                <x-contact-help>
                    <li>Something not working? <a href="{{ route('service') }}" class="text-brand-700 underline">Raise a service request</a>.</li>
                </x-contact-help>
            </div>
        </aside>

        <form method="POST" action="{{ route('warranty.store') }}" data-validate novalidate id="warrantyForm"
            class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm sm:p-7 lg:col-span-8">
            @csrf
            <x-honeypot />

            <x-form-section number="1" title="Your details" section="details" first>
                <x-form-field name="first_name" label="First name" class="sm:col-span-2" required minlength="2" maxlength="40" :pattern="$fr['person']" :data-msg-pattern="$namePattern" autocomplete="given-name" />
                <x-form-field name="last_name" label="Last name" class="sm:col-span-2" required minlength="2" maxlength="40" :pattern="$fr['person']" :data-msg-pattern="$namePattern" autocomplete="family-name" />
                <x-form-field name="phone" label="Mobile number" type="tel" class="sm:col-span-2" required maxlength="20" :pattern="$fr['mobile']" data-msg-pattern="Enter a valid mobile number with 10 to 15 digits, e.g. +91 98765 43210." data-digits="10-15" autocomplete="tel" inputmode="tel" placeholder="+91 98765 43210" />
                <x-form-field name="email" label="Email" type="email" class="sm:col-span-3" required maxlength="150" :pattern="$fr['email']" data-msg-pattern="Enter a valid email address, e.g. name@company.com." autocomplete="email" inputmode="email" placeholder="name@company.com" />
                <x-form-field name="company" label="Company" class="sm:col-span-3" data-optional minlength="2" maxlength="150" :pattern="$fr['org']" :data-msg-pattern="$orgPattern" autocomplete="organization" />
            </x-form-section>

            <x-form-section number="2" title="Camera" section="camera">
                <x-form-field name="model" label="Camera model" class="sm:col-span-3" :options="$cameras->all()" required data-empty="Select your camera…" />
                <x-form-field name="serial_number" label="Serial number" class="sm:col-span-3" required minlength="4" maxlength="50" :pattern="$fr['serial']" data-msg-pattern="Use letters, digits, hyphens and slashes only."
                    hint="On the label / QR code (under the top cover on ATL Series)." placeholder="e.g. ATL4500-12345" />
            </x-form-section>

            <x-form-section number="3" title="Purchase" section="purchase">
                <x-form-field name="purchase_date" label="Purchase date" type="date" class="sm:col-span-2" required min="2018-01-01" data-msg-range="The purchase date must be between 1 Jan 2018 and today." />
                <x-form-field name="purchased_from" label="Purchased from" class="sm:col-span-2" required minlength="2" maxlength="150" :pattern="$fr['org']" :data-msg-pattern="$orgPattern" placeholder="ATLI India or dealer" />
                <x-form-field name="invoice_number" label="Invoice number" class="sm:col-span-2" data-optional maxlength="50" :pattern="$fr['invoice']" data-msg-pattern="Use letters, digits and - / # . only." />
            </x-form-section>

            <div class="mt-6 flex flex-col-reverse gap-3 border-t border-stone-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-stone-500"><span class="text-red-500">*</span> Required fields. Keep your invoice for any claim.</p>
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-full bg-brand-400 px-7 py-3 text-sm font-semibold text-ink transition hover:bg-brand-300">
                    Register warranty <x-heroicon-o-shield-check class="size-4" />
                </button>
            </div>
        </form>
    </div>
@endsection
