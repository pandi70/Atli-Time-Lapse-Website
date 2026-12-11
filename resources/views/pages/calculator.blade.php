@extends('layouts.site', ['title' => 'Timelapse Calculator'])

@section('content')
    <x-page-hero eyebrow="Support · Timelapse calculator" title="Timelapse calculator"
        lead="Work out how long your final video will be, which interval to set, or how long a project you can cover, before you mount the camera." />

    <section class="mx-auto max-w-7xl px-6 py-10 lg:grid lg:grid-cols-12 lg:gap-10" id="calc">
        {{-- Left: what to calculate. Stays in place while the calculator scrolls. --}}
        <aside class="lg:col-span-3">
            <div class="lg:sticky lg:top-32">
                <p class="hidden px-3 text-xs font-semibold uppercase tracking-[0.2em] text-stone-500 lg:block">What do you want to calculate?</p>
                <div class="-mx-6 flex gap-2 overflow-x-auto px-6 pb-2 lg:mx-0 lg:mt-3 lg:flex-col lg:gap-1 lg:overflow-visible lg:px-0 lg:pb-0"
                    role="tablist" aria-label="What do you want to calculate?" aria-orientation="vertical">
                    @foreach ([
                        'length' => ['Video length', 'film', 'From interval & schedule'],
                        'interval' => ['Interval', 'clock', 'For a target video length'],
                        'duration' => ['Project duration', 'calendar-days', 'How long you can shoot'],
                    ] as $value => [$label, $icon, $sub])
                        <button type="button" role="tab" data-mode="{{ $value }}" aria-controls="calc-panel" class="mode">
                            <x-dynamic-component :component="'heroicon-o-'.$icon" class="size-5 shrink-0" />
                            <span class="text-left">
                                <span class="block">{{ $label }}</span>
                                <span class="mode-sub hidden text-xs font-normal lg:block">{{ $sub }}</span>
                            </span>
                        </button>
                    @endforeach
                </div>

                <div class="mt-6 hidden rounded-xl bg-stone-50 p-4 text-sm lg:block">
                    <p class="font-medium text-stone-900">Not sure what interval to use?</p>
                    <p class="mt-1 text-stone-600">See our guide to choosing the right interval for your project.</p>
                    <a href="{{ route('faq') }}#interval" class="mt-3 inline-flex items-center gap-1 font-medium text-brand-700 hover:text-brand-800">Best timelapse interval <x-heroicon-o-arrow-right class="size-3.5" /></a>
                </div>
            </div>
        </aside>

        {{-- Right: the calculator --}}
        <div class="mt-6 lg:col-span-9 lg:mt-0" id="calc-panel" role="tabpanel">
        <div class="grid gap-10 lg:grid-cols-5">
            <form class="space-y-5 lg:col-span-3" onsubmit="return false" novalidate>
                <div>
                    <label for="model" class="block text-sm font-medium text-stone-700">Camera model</label>
                    {{-- data-min / data-max: supported capture interval in seconds (from each model's specification). --}}
                    <select id="model" class="mt-1.5 w-full rounded-lg border border-stone-300 px-4 py-2.5 text-sm">
                        <option value="25|4k" data-min="1" data-max="86400">ATL4500G / ATL4500 (4K) · interval 1 s – 24 h</option>
                        <option value="25|hd" data-min="0.5" data-max="86400">ATL3500 (1080P) · interval 0.5 s – 24 h</option>
                        <option value="30|4k" data-min="1" data-max="86400">X500 (4K) · interval 1 s – 24 h</option>
                        <option value="25|hd" data-min="1" data-max="86400">T330 (1080P) · interval 1 s – 24 h</option>
                    </select>
                </div>

                <div data-for="length duration">
                    <label for="interval" class="block text-sm font-medium text-stone-700">Shooting interval</label>
                    <div class="mt-1.5 flex gap-2">
                        <input id="interval" type="number" min="0" step="any" value="10" inputmode="decimal" aria-describedby="interval-hint interval-error"
                            class="w-full rounded-lg border border-stone-300 px-4 py-2.5 text-sm">
                        <label for="intervalUnit" class="sr-only">Interval unit</label>
                        <select id="intervalUnit" class="rounded-lg border border-stone-300 px-3 text-sm">
                            <option value="1">seconds</option><option value="60" selected>minutes</option><option value="3600">hours</option>
                        </select>
                    </div>
                    <p id="interval-hint" class="mt-1 text-xs text-stone-500">This camera supports <span data-range>1 s – 24 h</span>.</p>
                    <p id="interval-error" class="mt-1 hidden text-sm text-red-600"></p>
                </div>

                <div data-for="interval duration">
                    <label for="clip" class="block text-sm font-medium text-stone-700">Target video length</label>
                    <div class="mt-1.5 flex gap-2">
                        <input id="clip" type="number" min="0" step="any" value="3" inputmode="decimal" aria-describedby="clip-error"
                            class="w-full rounded-lg border border-stone-300 px-4 py-2.5 text-sm">
                        <label for="clipUnit" class="sr-only">Video length unit</label>
                        <select id="clipUnit" class="rounded-lg border border-stone-300 px-3 text-sm">
                            <option value="1">seconds</option><option value="60" selected>minutes</option>
                        </select>
                    </div>
                    <p id="clip-error" class="mt-1 hidden text-sm text-red-600"></p>
                </div>

                <div>
                    <label for="hours" class="block text-sm font-medium text-stone-700">Shooting hours per day <span class="font-normal text-stone-400">(1 – 24)</span></label>
                    <input id="hours" type="number" min="0" max="24" step="any" value="10" inputmode="decimal" aria-describedby="hours-hint hours-error"
                        class="mt-1.5 w-full rounded-lg border border-stone-300 px-4 py-2.5 text-sm">
                    <p id="hours-hint" class="mt-1 text-xs text-stone-500">Up to 24. e.g. 10 for an 8 AM – 6 PM site schedule.</p>
                    <p id="hours-error" class="mt-1 hidden text-sm text-red-600"></p>
                </div>

                <div data-for="length interval">
                    <label for="days" class="block text-sm font-medium text-stone-700">Shooting days</label>
                    <input id="days" type="number" min="1" max="3650" step="1" value="365" inputmode="numeric" aria-describedby="days-error"
                        class="mt-1.5 w-full rounded-lg border border-stone-300 px-4 py-2.5 text-sm">
                    <p id="days-error" class="mt-1 hidden text-sm text-red-600"></p>
                </div>
            </form>

            <div class="lg:col-span-2">
                <div class="rounded-2xl bg-stone-950 p-7 text-white">
                    <p class="text-xs font-semibold uppercase tracking-widest text-brand-300">Result</p>
                    <dl id="results" class="mt-5 space-y-4" aria-live="polite" aria-atomic="true"></dl>
                    <p id="error" class="mt-4 hidden text-sm text-amber-300" role="alert"></p>
                </div>
                <p class="mt-4 text-xs leading-relaxed text-stone-500">
                    Video length = shooting time ÷ interval ÷ frame rate (25 fps; X500 30 fps). File size is an estimate based on typical bitrates
                    (about 32 Mbps for 4K, 5 Mbps for 1080P) and varies with the scene and light.
                    Cameras split long videos automatically into segments of 5 min (4K) or 10 min (1080P).
                    Interval limits come from each model's specification; X500 and T330 use 1 s – 24 h.
                </p>
            </div>
        </div>

        <p class="mt-8 text-sm text-stone-600 lg:hidden">Not sure what interval to use? See <a href="{{ route('faq') }}#interval" class="text-brand-700 underline">best timelapse interval</a>.</p>
        </div>
    </section>

    <script>
        (() => {
            const $ = (id) => document.getElementById(id);
            let mode = 'length';

            const fmtDuration = (seconds) => {
                seconds = Math.round(seconds);
                const h = Math.floor(seconds / 3600), m = Math.floor((seconds % 3600) / 60), s = seconds % 60;
                return [h ? `${h} h` : null, m ? `${m} min` : null, `${s} s`].filter(Boolean).join(' ');
            };
            const plural = (value, unit) => `${value} ${unit}${value === 1 ? '' : 's'}`;
            const fmtInterval = (seconds) => seconds >= 3600 ? plural(+(seconds / 3600).toFixed(2), 'hour')
                : seconds >= 60 ? plural(+(seconds / 60).toFixed(2), 'minute') : plural(+seconds.toFixed(3), 'second');
            const fmtSize = (bytes) => bytes >= 1e9 ? `${(bytes / 1e9).toFixed(2)} GB` : `${(bytes / 1e6).toFixed(0)} MB`;
            const num = (id) => parseFloat($(id).value);

            const fieldError = (id, message) => {
                const el = $(`${id}-error`);
                el.textContent = message || '';
                el.classList.toggle('hidden', !message);
                $(id).classList.toggle('border-red-400', !!message);
                $(id).toggleAttribute('aria-invalid', !!message);
                return !message;
            };

            const render = () => {
                document.querySelectorAll('.mode').forEach((b) => {
                    const on = b.dataset.mode === mode;
                    b.setAttribute('aria-selected', on ? 'true' : 'false');
                    // Pills on phones, a vertical menu (gold bar on the active item) on desktop.
                    const base = 'mode flex shrink-0 items-center gap-3 whitespace-nowrap rounded-full px-4 py-2 text-sm font-medium transition lg:rounded-lg lg:border-0 lg:border-l-2 lg:px-3 lg:py-3';
                    b.className = `${base} ${on
                        ? 'bg-brand-400 text-ink lg:border-brand-400 lg:bg-brand-50 lg:text-stone-900'
                        : 'border border-stone-300 text-stone-700 hover:border-brand-400 lg:border-transparent lg:hover:bg-stone-50'}`;
                    b.querySelector('svg')?.classList.toggle('text-brand-700', on);
                    b.querySelector('.mode-sub')?.classList.toggle('text-stone-500', true);
                });
                const visible = (id) => !$(id).closest('[data-for]') || $(id).closest('[data-for]').dataset.for.split(' ').includes(mode);
                document.querySelectorAll('[data-for]').forEach((el) => el.hidden = !el.dataset.for.split(' ').includes(mode));

                const option = $('model').selectedOptions[0];
                const [fps, res] = option.value.split('|');
                const minI = parseFloat(option.dataset.min), maxI = parseFloat(option.dataset.max);
                document.querySelector('[data-range]').textContent = `${fmtInterval(minI)} – ${fmtInterval(maxI)}`;
                const bitrate = res === '4k' ? 32e6 : 5e6;
                const hours = num('hours'), days = num('days');
                const interval = num('interval') * num('intervalUnit');
                const clip = num('clip') * num('clipUnit');

                // Field checks (only for the fields this mode uses).
                let ok = true;
                ok = fieldError('hours', !(hours > 0) ? 'Enter shooting hours between 1 and 24.'
                    : hours > 24 ? 'A day has at most 24 shooting hours. Enter 24 or less.' : '') && ok;
                if (visible('days')) {
                    ok = fieldError('days', !(days >= 1) ? 'Enter at least 1 shooting day.'
                        : days > 3650 ? 'Enter 3,650 days (10 years) or less.' : '') && ok;
                } else fieldError('days', '');
                if (visible('interval')) {
                    ok = fieldError('interval', !(interval > 0) ? 'Enter an interval greater than 0.'
                        : interval < minI ? `Too short: this camera's minimum interval is ${fmtInterval(minI)}.`
                        : interval > maxI ? `Too long: this camera's maximum interval is ${fmtInterval(maxI)}.` : '') && ok;
                } else fieldError('interval', '');
                if (visible('clip')) {
                    ok = fieldError('clip', !(clip > 0) ? 'Enter a video length greater than 0.' : '') && ok;
                } else fieldError('clip', '');

                $('error').classList.add('hidden');
                if (!ok) {
                    $('results').innerHTML = '<div class="text-sm text-stone-400">Fix the highlighted fields to see the result.</div>';
                    return;
                }

                let rows;
                if (mode === 'length') {
                    const frames = Math.floor(days * hours * 3600 / interval);
                    const seconds = frames / fps;
                    rows = [['Video length', fmtDuration(seconds)], ['Total frames', frames.toLocaleString()], ['Est. video size', fmtSize(seconds * bitrate / 8)]];
                } else if (mode === 'interval') {
                    const frames = clip * fps;
                    const seconds = days * hours * 3600 / frames;
                    // The calculated interval must also be one the camera can actually use.
                    if (seconds < minI || seconds > maxI) {
                        $('results').innerHTML = '';
                        $('error').textContent = seconds < minI
                            ? `This needs a ${fmtInterval(seconds)} interval, shorter than this camera's minimum of ${fmtInterval(minI)}. Choose a shorter video or more shooting days/hours.`
                            : `This needs a ${fmtInterval(seconds)} interval, longer than this camera's maximum of ${fmtInterval(maxI)}. Choose a longer video or fewer shooting days/hours.`;
                        $('error').classList.remove('hidden');
                        return;
                    }
                    rows = [['Set the interval to', fmtInterval(seconds)], ['Total frames', Math.round(frames).toLocaleString()], ['Est. video size', fmtSize(clip * bitrate / 8)]];
                } else {
                    const frames = clip * fps;
                    const captureSeconds = frames * interval;
                    rows = [['Project duration', `${(captureSeconds / (hours * 3600)).toFixed(1)} days`], ['Total capture time', `${(captureSeconds / 3600).toFixed(1)} hours`], ['Total frames', Math.round(frames).toLocaleString()], ['Est. video size', fmtSize(clip * bitrate / 8)]];
                }
                $('results').innerHTML = rows.map(([k, v], i) =>
                    `<div><dt class="text-xs uppercase tracking-widest text-stone-400">${k}</dt><dd class="${i === 0 ? 'font-display text-3xl' : 'text-lg'} mt-1">${v}</dd></div>`).join('');
            };

            document.querySelectorAll('.mode').forEach((b) => b.addEventListener('click', () => { mode = b.dataset.mode; render(); }));
            document.querySelectorAll('#calc input, #calc select').forEach((el) => el.addEventListener('input', render));
            render();
        })();
    </script>
@endsection
