@extends('layouts.site')

@section('content')

    <section class="bg-stone-950 text-white">
        <div class="mx-auto max-w-7xl px-6 py-24">
            <span class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-400">Get in touch</span>
            <h1 class="mt-5 font-display text-4xl tracking-tight sm:text-5xl">Contact us</h1>
            <p class="mt-5 max-w-2xl text-lg text-stone-400">Questions about a camera, a bulk order, or a partnership? Send us a message.</p>
        </div>
    </section>

    <div class="mx-auto grid max-w-5xl gap-16 px-6 py-24 lg:grid-cols-5">
        <div class="lg:col-span-3">
            @if (session('status'))
                <div class="mb-8 flex items-start gap-3 rounded-xl border border-stone-200 bg-stone-50 px-5 py-4 text-sm text-stone-700">
                    <x-heroicon-o-check-circle class="mt-0.5 size-5 shrink-0 text-stone-500" />
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('contact.store') }}" class="rounded-2xl bg-white p-6 shadow-sm sm:p-8">
                @csrf

                <div class="space-y-5">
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
                        <label for="email" class="block text-sm font-medium text-stone-700">Email</label>
                        <input
                            type="email" name="email" id="email" value="{{ old('email') }}" required
                            class="mt-1.5 w-full rounded-lg border border-stone-300 bg-white px-4 py-2.5 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20"
                        >
                        @error('email')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="message" class="block text-sm font-medium text-stone-700">Message</label>
                        <textarea
                            name="message" id="message" rows="6" required
                            class="mt-1.5 w-full rounded-lg border border-stone-300 bg-white px-4 py-2.5 text-sm transition focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-400/20"
                        >{{ old('message') }}</textarea>
                        @error('message')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <button type="submit" class="mt-6 inline-flex items-center gap-2 rounded-full bg-brand-400 px-7 py-3 text-sm font-semibold text-ink transition hover:bg-brand-300">
                    Send message
                    <x-heroicon-o-paper-airplane class="size-4" />
                </button>
            </form>
        </div>

        <div class="lg:col-span-2">
            <div class="border-l border-stone-200 pl-8">
                <h2 class="font-display text-lg text-stone-900">Other ways to reach us</h2>
                <dl class="mt-6 space-y-6 text-sm">
                    @if ($settings->support_email)
                        <div>
                            <dt class="text-xs uppercase tracking-widest text-stone-500">Support</dt>
                            <dd class="mt-1"><a href="mailto:{{ $settings->support_email }}" class="text-stone-900 underline decoration-stone-300 underline-offset-4 hover:decoration-stone-900">{{ $settings->support_email }}</a></dd>
                        </div>
                    @endif
                    @if ($settings->sales_email)
                        <div>
                            <dt class="text-xs uppercase tracking-widest text-stone-500">Sales</dt>
                            <dd class="mt-1"><a href="mailto:{{ $settings->sales_email }}" class="text-stone-900 underline decoration-stone-300 underline-offset-4 hover:decoration-stone-900">{{ $settings->sales_email }}</a></dd>
                        </div>
                    @endif
                    @if ($settings->phone)
                        <div>
                            <dt class="text-xs uppercase tracking-widest text-stone-500">Phone</dt>
                            <dd class="mt-1 text-stone-900">{{ $settings->phone }}</dd>
                        </div>
                    @endif
                    @if ($settings->address)
                        <div>
                            <dt class="text-xs uppercase tracking-widest text-stone-500">Address</dt>
                            <dd class="mt-1 text-stone-900">{{ $settings->address }}</dd>
                        </div>
                    @endif
                </dl>
            </div>
        </div>
    </div>

@endsection
