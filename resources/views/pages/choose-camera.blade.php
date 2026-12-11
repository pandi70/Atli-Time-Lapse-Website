@extends('layouts.site', ['title' => 'Choose your Camera'])

@php
    $cameras = [
        'atl4500g' => ['ATL4500G', '4K · 4G LTE + Wi-Fi · IP67', 'Your site has mains power but no reliable Wi-Fi. The ATL4500G uploads over its own 4G SIM, so you can check progress and pull footage from anywhere.'],
        'atl4500' => ['ATL4500', '4K · Wi-Fi · IP67', 'Your site has power and Wi-Fi, and you want 4K footage good enough for client presentations and marketing.'],
        'atl3500' => ['ATL3500', '1080P · Wi-Fi · IP67', 'Your site has power and Wi-Fi, and you mainly need a reliable internal record of progress at the best price.'],
        'x500' => ['X500', '4K · Battery + 5W solar · IP65', 'There is no power on site and you want 4K. The built-in 10,000 mAh battery and included solar panel keep it running for months. Footage is collected on site through the app; there is no internet remote access.'],
        't330' => ['T330', '1080P · 3× 18650 batteries · IP65', 'There is no power or network and you need a light, low-cost camera you can strap up quickly. Up to 30 days on one set of batteries, longer with a 5V solar panel.'],
    ];
@endphp

@section('content')
    <x-page-hero eyebrow="Solutions · Need help choosing?" title="Choose your camera"
        lead="Answer two or three quick questions about your site and we'll point you to the right ATLI camera." />

    <section class="mx-auto max-w-3xl px-6 py-10" id="selector">
        <ol class="space-y-10">
            <li data-step="power">
                <p class="text-xs font-semibold uppercase tracking-widest text-stone-500">Question 1</p>
                <h2 class="mt-2 font-display text-2xl text-stone-900">Is there mains power where the camera will be mounted?</h2>
                <div class="mt-5 flex flex-wrap gap-3">
                    <button type="button" data-answer="yes" class="answer rounded-full border border-stone-300 px-5 py-2.5 text-sm transition hover:border-brand-400">Yes, 12V/AC power is available</button>
                    <button type="button" data-answer="no" class="answer rounded-full border border-stone-300 px-5 py-2.5 text-sm transition hover:border-brand-400">No, it must run off-grid</button>
                </div>
            </li>
            <li data-step="network" hidden>
                <p class="text-xs font-semibold uppercase tracking-widest text-stone-500">Question 2</p>
                <h2 class="mt-2 font-display text-2xl text-stone-900">Is reliable Wi-Fi available at the camera position?</h2>
                <div class="mt-5 flex flex-wrap gap-3">
                    <button type="button" data-answer="yes" class="answer rounded-full border border-stone-300 px-5 py-2.5 text-sm transition hover:border-brand-400">Yes</button>
                    <button type="button" data-answer="no" class="answer rounded-full border border-stone-300 px-5 py-2.5 text-sm transition hover:border-brand-400">No, I'll need 4G</button>
                </div>
            </li>
            <li data-step="quality" hidden>
                <p class="text-xs font-semibold uppercase tracking-widest text-stone-500">Question <span data-number>3</span></p>
                <h2 class="mt-2 font-display text-2xl text-stone-900">What will the footage mainly be used for?</h2>
                <div class="mt-5 flex flex-wrap gap-3">
                    <button type="button" data-answer="4k" class="answer rounded-full border border-stone-300 px-5 py-2.5 text-sm transition hover:border-brand-400">Client presentations & marketing (4K)</button>
                    <button type="button" data-answer="hd" class="answer rounded-full border border-stone-300 px-5 py-2.5 text-sm transition hover:border-brand-400">Internal records & monitoring (1080P is fine)</button>
                </div>
            </li>
        </ol>

        @foreach ($cameras as $slug => [$name, $tags, $why])
            <div data-result="{{ $slug }}" hidden class="mt-8 rounded-2xl border-2 border-brand-400 bg-brand-50/40 p-8">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-800">Our recommendation</p>
                <h2 class="mt-2 font-display text-3xl text-stone-900">{{ $name }}</h2>
                <p class="mt-1 text-sm text-stone-500">{{ $tags }}</p>
                <p class="mt-4 leading-relaxed text-stone-700">{{ $why }}</p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('products.show', $slug) }}" class="rounded-full bg-brand-400 px-6 py-2.5 text-sm font-semibold text-ink hover:bg-brand-300">View {{ $name }}</a>
                    <a href="{{ route('request-quote') }}" class="rounded-full border border-stone-300 px-6 py-2.5 text-sm font-medium text-stone-800 hover:border-stone-500">Request a quote</a>
                </div>
            </div>
        @endforeach

        <button type="button" id="restart" hidden class="mt-8 text-sm text-stone-500 underline">Start again</button>

        <p class="mt-7 text-sm text-stone-600">
            Still unsure? Compare the <a href="{{ route('compare') }}" class="text-brand-700 underline">ATL Series side by side</a>,
            or talk to us on <a href="{{ route('contact') }}" class="text-brand-700 underline">phone, email or WhatsApp</a>.
        </p>
    </section>

    <script>
        (() => {
            const root = document.getElementById('selector');
            const step = (name) => root.querySelector(`[data-step="${name}"]`);
            const answers = {};

            const decide = () => {
                if (answers.power === 'no') return answers.quality === '4k' ? 'x500' : 't330';
                if (answers.network === 'no') return 'atl4500g';
                return answers.quality === '4k' ? 'atl4500' : 'atl3500';
            };

            const show = (slug) => {
                root.querySelectorAll('[data-result]').forEach((el) => el.hidden = el.dataset.result !== slug);
                document.getElementById('restart').hidden = false;
                root.querySelector(`[data-result="${slug}"]`).scrollIntoView({ behavior: 'smooth', block: 'center' });
            };

            root.querySelectorAll('.answer').forEach((button) => button.addEventListener('click', () => {
                const li = button.closest('[data-step]');
                li.querySelectorAll('.answer').forEach((b) => b.classList.remove('border-brand-400', 'bg-brand-400', 'text-ink'));
                button.classList.add('border-brand-400', 'bg-brand-400', 'text-ink');
                answers[li.dataset.step] = button.dataset.answer;
                root.querySelectorAll('[data-result]').forEach((el) => el.hidden = true);

                if (li.dataset.step === 'power') {
                    delete answers.network; delete answers.quality;
                    step('network').hidden = answers.power === 'no';
                    step('quality').hidden = answers.power !== 'no';
                    step('quality').querySelector('[data-number]').textContent = answers.power === 'no' ? '2' : '3';
                    [step('network'), step('quality')].forEach((s) => s.querySelectorAll('.answer').forEach((b) => b.classList.remove('border-brand-400', 'bg-brand-400', 'text-ink')));
                } else if (li.dataset.step === 'network') {
                    if (answers.network === 'no') { step('quality').hidden = true; show(decide()); }
                    else { step('quality').hidden = false; }
                } else {
                    show(decide());
                }
            }));

            document.getElementById('restart').addEventListener('click', () => window.location.reload());
        })();
    </script>
@endsection
