@extends('layouts.site')

@section('content')

    <section class="bg-stone-950 text-white">
        <div class="mx-auto max-w-7xl px-6 py-24">
            <span class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-400">Get pricing</span>
            <h1 class="mt-5 font-display text-4xl tracking-tight sm:text-5xl">Request a quote</h1>
            <p class="mt-5 max-w-2xl text-lg text-stone-400">
                Tell us about your hardware needs and project site, and we'll follow up with a customized quote including shipping.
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

        <form method="POST" action="{{ route('request-quote.store') }}" class="rounded-2xl bg-white p-6 shadow-sm sm:p-8">
            @csrf

            <div class="grid gap-x-6 gap-y-5 sm:grid-cols-2">
                <div>
                    <label for="first_name" class="block text-sm font-medium text-stone-700">First name</label>
                    <input
                        type="text" name="first_name" id="first_name" value="{{ old('first_name') }}" required
                        class="mt-1.5 w-full rounded-lg border border-stone-300 bg-white px-4 py-2.5 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20"
                    >
                    @error('first_name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="last_name" class="block text-sm font-medium text-stone-700">Last name</label>
                    <input
                        type="text" name="last_name" id="last_name" value="{{ old('last_name') }}" required
                        class="mt-1.5 w-full rounded-lg border border-stone-300 bg-white px-4 py-2.5 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20"
                    >
                    @error('last_name')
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
                    <label for="company_name" class="block text-sm font-medium text-stone-700">Company / organization</label>
                    <input
                        type="text" name="company_name" id="company_name" value="{{ old('company_name') }}" required
                        class="mt-1.5 w-full rounded-lg border border-stone-300 bg-white px-4 py-2.5 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20"
                    >
                    @error('company_name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="product_id" class="block text-sm font-medium text-stone-700">Product of interest <span class="font-normal text-stone-400">(optional)</span></label>
                    <div class="relative mt-1.5">
                        <select
                            name="product_id" id="product_id"
                            class="w-full appearance-none rounded-lg border border-stone-300 bg-white px-4 py-2.5 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20"
                        >
                            <option value="">Select a model...</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}" @selected((int) $selectedProductId === $product->id)>{{ $product->name }}</option>
                            @endforeach
                        </select>
                        <x-heroicon-o-chevron-down class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-stone-400" />
                    </div>
                    @error('product_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="quantity" class="block text-sm font-medium text-stone-700">Estimated quantity <span class="font-normal text-stone-400">(optional)</span></label>
                    <input
                        type="number" name="quantity" id="quantity" value="{{ old('quantity') }}" min="1" placeholder="e.g. 10"
                        class="mt-1.5 w-full rounded-lg border border-stone-300 bg-white px-4 py-2.5 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20"
                    >
                    @error('quantity')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="country" class="block text-sm font-medium text-stone-700">Country / region</label>
                    <input
                        type="text" name="country" id="country" value="{{ old('country') }}" required placeholder="e.g. United Kingdom"
                        class="mt-1.5 w-full rounded-lg border border-stone-300 bg-white px-4 py-2.5 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20"
                    >
                    @error('country')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="city" class="block text-sm font-medium text-stone-700">City</label>
                    <input
                        type="text" name="city" id="city" value="{{ old('city') }}" required
                        class="mt-1.5 w-full rounded-lg border border-stone-300 bg-white px-4 py-2.5 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20"
                    >
                    @error('city')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="postal_code" class="block text-sm font-medium text-stone-700">Zip / postal code <span class="font-normal text-stone-400">(optional)</span></label>
                    <input
                        type="text" name="postal_code" id="postal_code" value="{{ old('postal_code') }}"
                        class="mt-1.5 w-full rounded-lg border border-stone-300 bg-white px-4 py-2.5 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20"
                    >
                    @error('postal_code')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="requirements" class="block text-sm font-medium text-stone-700">Project requirements & environment</label>
                    <textarea
                        name="requirements" id="requirements" rows="5" required
                        placeholder="Please describe your site environment, available power source (AC/Solar), and connectivity conditions..."
                        class="mt-1.5 w-full rounded-lg border border-stone-300 bg-white px-4 py-2.5 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20"
                    >{{ old('requirements') }}</textarea>
                    @error('requirements')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <button type="submit" class="mt-6 inline-flex items-center gap-2 rounded-full bg-brand-400 px-7 py-3 text-sm font-semibold text-ink transition hover:bg-brand-300">
                Request a quote
                <x-heroicon-o-arrow-right class="size-4" />
            </button>
        </form>
    </div>

@endsection
