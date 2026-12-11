@extends('layouts.site', ['title' => 'Help Center & FAQ'])

@php
    $faqs = [
        'Getting started' => [
            ['Do I need to register an account in the app?', 'Yes. Register in ATLI Cam+ with your email or mobile number. Your account keeps cameras in sync across devices and is where camera alerts are delivered.'],
            ['Does the camera need internet to work?', 'No. Shooting and local preview work without any network. You only need Wi-Fi (or 4G on the ATL4500G) for remote access and automatic cloud upload.'],
            ['Is there a subscription fee?', 'No. ATLI does not charge for the ATLI Cam+ app or ATLI Desk, and remote access and cloud upload are currently free. ATLI does not run its own cloud; footage goes to your Google Drive or your own FTP server.'],
            ['Does the shoot stop if I close the app?', 'No. Once a task is set, the camera shoots independently. Closing the app or switching off your phone has no effect.'],
            ['Can more than one person manage a camera?', 'Yes. The main administrator can share the camera with other registered accounts, so project managers, consultants and clients can each log in.'],
            ['What\'s the difference between time-lapse and CCTV?', 'CCTV records continuous real-time video, which produces very large files. Time-lapse captures frames at an interval to show slow change, like a building going up, in a short, small video.'],
        ],
        'Shooting & storage' => [
            ['How many schedule time slots can I set?', 'ATL4500G, ATL4500, ATL3500 and T330 support up to 6 time slots per day (daily, weekly or custom days). X10 supports up to 4.'],
            ['What file formats does the camera produce?', 'MP4 (H.264) video and JPEG photos. RAW is not supported.'],
            ['Why is my video split into several files?', 'Long videos are split automatically: up to 5 minutes per file in 4K and 10 minutes per file in 1080P.'],
            ['My final video plays too fast or too slow.', 'Too fast: shorten the shooting interval. Too slow: lengthen the interval, or speed it up in editing.'],
            ['Night footage looks poor. What can I do?', 'Increase the shutter time to let in more light, or add a fill light. The ATL4500 series uses a Sony STARVIS low-light sensor for better night results.'],
            ['How do I export and back up footage?', 'Four ways: copy from the microSD card with a card reader; download nearby through the app; download remotely; or bind Google Drive / FTP for automatic upload.'],
            ['The camera won\'t read my memory card.', 'Make sure it\'s formatted FAT32 or exFAT and is a genuine, good-quality card (U3/V30 or better recommended). Fake high-capacity cards are a common cause. Try reformatting on a computer or replacing it.'],
        ],
        'Power, hardware & warranty' => [
            ['How much power does each camera use?', 'Approximately: ATL4500G/ATL4500 5 W, ATL3500 4 W, T330 2 W.'],
            ['Which power adapter should I use?', 'ATL4500G, ATL4500 and ATL3500: 12V, 1-3A (DC 5525 plug). T330, X500, E10 and X10: 5V, 1-3A. Too high a voltage can damage the board, too low can stop it starting. The current rating must be equal to or above the requirement. Use the original adapter where possible.'],
            ['The camera won\'t switch on.', 'Check the battery charge and age, the cable (damaged or non-original), and that the adapter matches the voltage above. First full charge takes about 3-5 hours.'],
            ['What batteries does the T330 use?', 'Three good-quality button-top 18650 Li-ion cells (not included). Never mix old and new cells, or cells of different capacity or brand.'],
            ['Why is remote access slow?', 'It depends on the site network and interference. Dual-band Wi-Fi cameras are usually faster than single-band ones; on 4G it depends on signal strength.'],
            ['How long is the warranty?', 'One year from the date of purchase. Physical damage and unauthorised opening or repair are not covered. Please register your camera so we have your purchase details on file.'],
        ],
    ];
@endphp

@section('content')
    <x-page-hero eyebrow="Support · Help Center" title="Help Center & FAQ"
        lead="Best practices for interval, power and solar, plus answers to the questions we hear most." />

    <div class="mx-auto max-w-7xl px-6 py-10 lg:grid lg:grid-cols-12 lg:gap-10">
        {{-- Left: section menu, stays in place while the content scrolls --}}
        <aside class="lg:col-span-3">
            <nav class="lg:sticky lg:top-32" aria-label="Help Center sections" data-scrollspy>
                <p class="hidden px-3 text-xs font-semibold uppercase tracking-[0.2em] text-stone-500 lg:block">On this page</p>
                <ul class="-mx-6 flex gap-2 overflow-x-auto px-6 pb-2 text-sm lg:mx-0 lg:mt-3 lg:flex-col lg:gap-1 lg:overflow-visible lg:px-0 lg:pb-0">
                    @foreach (['interval' => ['Best timelapse interval', 'clock'], 'power' => ['Power consumption', 'bolt'], 'solar' => ['Solar power deployment', 'sun'], 'faq' => ['General FAQ', 'question-mark-circle']] as $anchor => [$label, $icon])
                        <li class="shrink-0">
                            <a href="#{{ $anchor }}" data-spy-link="{{ $anchor }}"
                                class="flex items-center gap-2.5 whitespace-nowrap rounded-full border border-stone-300 px-4 py-2 text-stone-700 transition hover:border-brand-400 hover:text-stone-900 lg:rounded-lg lg:border-0 lg:border-l-2 lg:border-transparent lg:px-3 lg:py-2.5 lg:hover:bg-stone-50">
                                <x-dynamic-component :component="'heroicon-o-'.$icon" class="size-4 shrink-0 text-stone-400" />
                                {{ $label }}
                            </a>
                        </li>
                    @endforeach
                    <li class="shrink-0 lg:mt-2 lg:border-t lg:border-stone-200 lg:pt-2">
                        <a href="{{ route('setup') }}" class="flex items-center gap-2.5 whitespace-nowrap rounded-full border border-stone-300 px-4 py-2 text-stone-700 transition hover:border-brand-400 hover:text-stone-900 lg:rounded-lg lg:border-0 lg:px-3 lg:py-2.5 lg:hover:bg-stone-50">
                            <x-heroicon-o-wrench-screwdriver class="size-4 shrink-0 text-stone-400" /> Set-up tutorial
                            <x-heroicon-o-arrow-up-right class="ml-auto size-3.5 text-stone-400" />
                        </a>
                    </li>
                </ul>

                <div class="mt-6 hidden rounded-xl bg-stone-50 p-4 text-sm lg:block">
                    <p class="font-medium text-stone-900">Still need help?</p>
                    <p class="mt-1 text-stone-600">Our team answers within one working day.</p>
                    <a href="{{ route('contact') }}" class="mt-3 inline-flex items-center gap-1 font-medium text-brand-700 hover:text-brand-800">Contact support <x-heroicon-o-arrow-right class="size-3.5" /></a>
                </div>
            </nav>
        </aside>

        {{-- Right: scrolling content --}}
        <div class="mt-6 space-y-6 lg:col-span-9 lg:mt-0">
            <article id="interval" class="scroll-mt-24 md:scroll-mt-32 rounded-2xl border border-stone-200 bg-white p-6 sm:p-8">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-700">Best practices</p>
                <h2 class="mt-3 font-display text-2xl text-stone-900 sm:text-3xl">Choosing the best timelapse interval</h2>
                <div class="mt-6 space-y-4 leading-relaxed text-stone-700">
                    <p>The interval is the time between two shots. A short interval gives smooth motion for fast subjects; a long interval compresses months into minutes. One rule always applies: <strong>the interval must be longer than the shutter speed.</strong></p>
                    <div class="overflow-hidden rounded-xl border border-stone-200">
                        <table class="w-full text-sm">
                            <thead class="bg-stone-50 text-left text-stone-500"><tr><th class="px-4 py-3 font-medium">Subject</th><th class="px-4 py-3 font-medium">Suggested interval</th></tr></thead>
                            <tbody class="divide-y divide-stone-200">
                                <tr><td class="px-4 py-3">Moving clouds, traffic, crowds</td><td class="px-4 py-3">1 – 3 seconds</td></tr>
                                <tr><td class="px-4 py-3">Sunrise / sunset</td><td class="px-4 py-3">2 – 3 seconds</td></tr>
                                <tr><td class="px-4 py-3">Stars / night sky</td><td class="px-4 py-3">20 – 30 seconds</td></tr>
                                <tr><td class="px-4 py-3">Plant growth</td><td class="px-4 py-3">10 minutes or more</td></tr>
                                <tr class="bg-brand-50/50"><td class="px-4 py-3 font-medium">Construction projects</td><td class="px-4 py-3 font-medium">20 minutes or more</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <p><strong>Formula:</strong> video length (s) = shooting hours × 3,600 ÷ interval (s) ÷ 25 fps.</p>
                    <p>Example: a 180-day project shooting 24 h a day at a 30-minute interval gives 8,640 frames, about <strong>5 min 46 s</strong> of video. At 60 minutes it's about 2 min 53 s. Use the <a href="{{ route('calculator') }}" class="text-brand-700 underline">timelapse calculator</a> to try your own numbers.</p>
                    <p>For construction, limit shooting to working hours (for example 8 AM – 6 PM) so the final film isn't full of dark, empty frames.</p>
                </div>
            </article>

            <article id="power" class="scroll-mt-24 md:scroll-mt-32 rounded-2xl border border-stone-200 bg-white p-6 sm:p-8">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-700">Best practices</p>
                <h2 class="mt-3 font-display text-2xl text-stone-900 sm:text-3xl">Calculating power consumption</h2>
                <div class="mt-6 space-y-4 leading-relaxed text-stone-700">
                    <p>For an off-grid or battery deployment, size your power supply from the camera's daily energy use (watt-hours per day), then add a safety margin.</p>
                    <ol class="list-decimal space-y-2 pl-5">
                        <li><strong>Find the draw.</strong> ATL4500G/ATL4500 ≈ 5 W, ATL3500 ≈ 4 W, T330 ≈ 2 W.</li>
                        <li><strong>Daily energy</strong> = power (W) × hours powered per day. An ATL4500G running all features 24 h uses roughly <strong>75 – 80 Wh/day</strong>.</li>
                        <li><strong>Project energy</strong> = daily energy × days without recharge (autonomy).</li>
                        <li><strong>Add 20–30% margin</strong> for cable losses, heat and battery ageing.</li>
                    </ol>
                    <p><strong>Low-power cameras use far less.</strong> In power-saving mode the camera sleeps between shots and wakes for each frame. At a 10-minute interval, a low-power camera can use around 1.3 Wh per day, so about 40 Wh covers a month.</p>
                    <p>Measured battery life: the T330 lasts about 5 days at a 10 s interval and about 30 days at 30 min or longer (3× 3400 mAh 18650s, power saving on). The X500 lasts about 46 days at a 60 s interval with power saving, or about 120 days at 5 min.</p>
                </div>
            </article>

            <article id="solar" class="scroll-mt-24 md:scroll-mt-32 rounded-2xl border border-stone-200 bg-white p-6 sm:p-8">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-700">Best practices</p>
                <h2 class="mt-3 font-display text-2xl text-stone-900 sm:text-3xl">Solar power deployment</h2>
                <div class="mt-6 space-y-4 leading-relaxed text-stone-700">
                    <p><strong>X500 and T330</strong> are made for solar. The X500 ships with a 5V 5W panel (it supports up to 5V/30W) and the T330 accepts a 5V/6V panel. Point the panel south (in India), clear of shade, and angle it roughly at your latitude.</p>
                    <p><strong>ATL4500G / ATL4500 recommended kit</strong> (about 75–80 Wh/day):</p>
                    <ul class="list-disc space-y-2 pl-5">
                        <li><strong>Panel:</strong> 12V 100W monocrystalline</li>
                        <li><strong>Battery:</strong> 12V 30Ah LiFePO4, which gives more than 4 days with no sun</li>
                        <li><strong>Controller:</strong> 10A MPPT charge controller with a dedicated <em>Load</em> output</li>
                        <li><strong>Cabling:</strong> MC4 solar extension; battery cables with ring terminals and an in-line fuse on the positive; a 5.5 × 2.5 mm DC pigtail to the camera's 12V input</li>
                    </ul>
                    <p class="rounded-xl border-l-4 border-brand-400 bg-brand-50/50 px-5 py-4 text-sm">Connect the camera to the controller's <strong>Load</strong> terminals, not directly to the battery, so the controller can protect the battery from deep discharge.</p>
                    <p>That sizing assumes good daily sunshine. For long monsoon spells, or if you also power a 4G/Wi-Fi router on site, go up to a 120W+ panel and a 50–60Ah+ LiFePO4 battery.</p>
                    <p>Need a ready-made kit or installation? <a href="{{ route('service') }}" class="text-brand-700 underline">Request site service</a>.</p>
                </div>
            </article>

            <section id="faq" class="scroll-mt-24 md:scroll-mt-32 rounded-2xl border border-stone-200 bg-stone-50 p-6 sm:p-8">
                <h2 class="font-display text-2xl text-stone-900 sm:text-3xl">Frequently asked questions</h2>
                @foreach ($faqs as $group => $items)
                    <h3 class="mt-8 text-xs font-semibold uppercase tracking-widest text-stone-500">{{ $group }}</h3>
                    <div class="mt-4 divide-y divide-stone-200 rounded-xl border border-stone-200 bg-white">
                        @foreach ($items as [$q, $a])
                            <details class="group px-5 py-4">
                                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-medium text-stone-900 [&::-webkit-details-marker]:hidden">
                                    {{ $q }} <x-heroicon-o-plus class="size-4 shrink-0 text-stone-400 transition group-open:rotate-45" />
                                </summary>
                                <p class="mt-3 text-sm leading-relaxed text-stone-600">{{ $a }}</p>
                            </details>
                        @endforeach
                    </div>
                @endforeach
                <p class="mt-8 text-sm text-stone-600">
                    Product-specific questions are answered on each <a href="{{ route('products.index') }}" class="text-brand-700 underline">camera page</a>.
                    Still stuck? <a href="{{ route('contact') }}" class="text-brand-700 underline">Contact support</a>.
                </p>
            </section>
        </div>
    </div>
@endsection
