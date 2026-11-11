@extends('layouts.site', ['title' => 'Warranty Registration'])

@section('content')
    <x-page-hero eyebrow="Support · Warranty" title="Warranty registration"
        lead="Every ATLI camera comes with a one-year warranty from the date of purchase. Register it now so your purchase details are on file if you ever need service." />

    <div class="mx-auto grid max-w-6xl gap-16 px-6 py-20 lg:grid-cols-5">
        <div class="lg:col-span-3">
            @if (session('status'))
                <div class="mb-8 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800">
                    <x-heroicon-o-check-circle class="mt-0.5 size-5 shrink-0" /> {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('warranty.store') }}" class="grid gap-5 sm:grid-cols-2">
                @csrf
                <x-form-field name="name" label="Full name" required />
                <x-form-field name="company" label="Company" />
                <x-form-field name="email" label="Email" type="email" required />
                <x-form-field name="phone" label="Phone" type="tel" required />
                <x-form-field name="model" label="Camera model" :options="$cameras->all()" required />
                <x-form-field name="serial_number" label="Serial number" required hint="Printed on the label / QR code (under the top cover on ATL Series)." />
                <x-form-field name="purchase_date" label="Purchase date" type="date" required />
                <x-form-field name="purchased_from" label="Purchased from" required hint="ATLI India, or the dealer's name." />
                <x-form-field name="invoice_number" label="Invoice number" class="sm:col-span-2" />
                <div class="sm:col-span-2">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-brand-400 px-7 py-3 text-sm font-semibold text-ink transition hover:bg-brand-300">
                        Register warranty <x-heroicon-o-shield-check class="size-4" />
                    </button>
                </div>
            </form>
        </div>

        <aside class="lg:col-span-2">
            <div class="rounded-2xl bg-stone-50 p-7">
                <h2 class="font-display text-lg text-stone-900">Warranty terms</h2>
                <ul class="mt-4 space-y-3 text-sm leading-relaxed text-stone-600">
                    <li class="flex gap-2"><x-heroicon-o-check class="mt-0.5 size-4 shrink-0 text-brand-700" /> 1 year from the date on your purchase invoice.</li>
                    <li class="flex gap-2"><x-heroicon-o-check class="mt-0.5 size-4 shrink-0 text-brand-700" /> Covers manufacturing defects under normal use.</li>
                    <li class="flex gap-2"><x-heroicon-o-x-mark class="mt-0.5 size-4 shrink-0 text-stone-400" /> Not covered: physical damage, or opening and repair by anyone not authorised by ATLI.</li>
                    <li class="flex gap-2"><x-heroicon-o-document-text class="mt-0.5 size-4 shrink-0 text-brand-700" /> Keep your invoice; it's required for every claim.</li>
                </ul>
                <p class="mt-6 text-sm text-stone-600">Something not working? <a href="{{ route('service') }}" class="text-brand-700 underline">Raise a service request</a>.</p>
            </div>
        </aside>
    </div>
@endsection
