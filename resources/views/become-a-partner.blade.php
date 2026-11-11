@extends('layouts.site')

@section('content')

    <section class="bg-stone-950 text-white">
        <div class="mx-auto max-w-7xl px-6 py-24">
            <span class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-400">Partner with us</span>
            <h1 class="mt-5 font-display text-4xl tracking-tight sm:text-5xl">Become a partner</h1>
            <p class="mt-5 max-w-2xl text-lg text-stone-400">
                Distributors, resellers, and system integrators — tell us about your business and we'll follow up about working together.
            </p>
        </div>
    </section>

    <div class="mx-auto max-w-3xl px-6 py-24">
        @if (session('status'))
            <div class="mb-8 flex items-start gap-3 rounded-xl border border-stone-200 bg-stone-50 px-5 py-4 text-sm text-stone-700">
                <x-heroicon-o-check-circle class="mt-0.5 size-5 shrink-0 text-stone-500" />
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('become-a-partner.store') }}" class="rounded-2xl bg-white p-6 shadow-sm sm:p-8">
            @csrf

            <div class="grid gap-x-6 gap-y-5 sm:grid-cols-2">
                <div>
                    <label for="name" class="block text-sm font-medium text-stone-700">Name</label>
                    <input
                        type="text" name="name" id="name" value="{{ old('name') }}" required
                        class="mt-1.5 w-full rounded-lg border border-stone-300 bg-white px-4 py-2.5 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20"
                    >
                    @error('name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="business_email" class="block text-sm font-medium text-stone-700">Business email</label>
                    <input
                        type="email" name="business_email" id="business_email" value="{{ old('business_email') }}" required
                        class="mt-1.5 w-full rounded-lg border border-stone-300 bg-white px-4 py-2.5 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20"
                    >
                    @error('business_email')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="company_name" class="block text-sm font-medium text-stone-700">Company name</label>
                    <input
                        type="text" name="company_name" id="company_name" value="{{ old('company_name') }}" required
                        class="mt-1.5 w-full rounded-lg border border-stone-300 bg-white px-4 py-2.5 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20"
                    >
                    @error('company_name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="website" class="block text-sm font-medium text-stone-700">Website <span class="font-normal text-stone-400">(optional)</span></label>
                    <input
                        type="url" name="website" id="website" value="{{ old('website') }}" placeholder="https://"
                        class="mt-1.5 w-full rounded-lg border border-stone-300 bg-white px-4 py-2.5 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20"
                    >
                    @error('website')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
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
                    @error('region')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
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
                    @error('partner_type')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="message" class="block text-sm font-medium text-stone-700">Tell us about your business <span class="font-normal text-stone-400">(optional)</span></label>
                    <textarea
                        name="message" id="message" rows="5"
                        class="mt-1.5 w-full rounded-lg border border-stone-300 bg-white px-4 py-2.5 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20"
                    >{{ old('message') }}</textarea>
                    @error('message')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <button type="submit" class="mt-6 inline-flex items-center gap-2 rounded-full bg-brand-400 px-7 py-3 text-sm font-semibold text-ink transition hover:bg-brand-300">
                Submit application
                <x-heroicon-o-arrow-right class="size-4" />
            </button>
        </form>
    </div>

@endsection
