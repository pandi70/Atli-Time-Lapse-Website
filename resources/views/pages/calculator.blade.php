@extends('layouts.site', ['title' => 'Timelapse Calculator'])

@section('content')
    <x-page-hero eyebrow="Support · Timelapse calculator" title="Timelapse calculator"
        lead="Work out how long your final video will be, which interval to set, or how long a project you can cover, before you mount the camera." />

    <section class="mx-auto max-w-5xl px-6 py-20" id="calc">
        <div class="flex flex-wrap gap-2" role="tablist">
            <button type="button" data-mode="length" class="mode rounded-full px-5 py-2 text-sm font-medium">Video length</button>
            <button type="button" data-mode="interval" class="mode rounded-full px-5 py-2 text-sm font-medium">Interval</button>
            <button type="button" data-mode="duration" class="mode rounded-full px-5 py-2 text-sm font-medium">Project duration</button>
        </div>

        <div class="mt-8 grid gap-10 lg:grid-cols-5">
            <form class="space-y-5 lg:col-span-3" onsubmit="return false">
                <div>
                    <label for="model" class="block text-sm font-medium text-stone-700">Camera model</label>
                    <select id="model" class="mt-1.5 w-full rounded-lg border border-stone-300 px-4 py-2.5 text-sm">
                        <option value="25|4k">ATL4500G / ATL4500 (4K)</option>
                        <option value="25|hd">ATL3500 (1080P)</option>
                        <option value="30|4k">X500 (4K)</option>
                        <option value="25|hd">T330 (1080P)</option>
                    </select>
                </div>

                <div data-for="length duration">
                    <label class="block text-sm font-medium text-stone-700">Shooting interval</label>
                    <div class="mt-1.5 flex gap-2">
                        <input id="interval" type="number" min="0" step="any" value="10" class="w-full rounded-lg border border-stone-300 px-4 py-2.5 text-sm">
                        <select id="intervalUnit" class="rounded-lg border border-stone-300 px-3 text-sm">
                            <option value="1">seconds</option><option value="60" selected>minutes</option><option value="3600">hours</option>
                        </select>
                    </div>
                </div>

                <div data-for="interval duration">
                    <label class="block text-sm font-medium text-stone-700">Target video length</label>
                    <div class="mt-1.5 flex gap-2">
                        <input id="clip" type="number" min="0" step="any" value="3" class="w-full rounded-lg border border-stone-300 px-4 py-2.5 text-sm">
                        <select id="clipUnit" class="rounded-lg border border-stone-300 px-3 text-sm">
                            <option value="1">seconds</option><option value="60" selected>minutes</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="hours" class="block text-sm font-medium text-stone-700">Shooting hours per day</label>
                    <input id="hours" type="number" min="0" max="24" step="any" value="10" class="mt-1.5 w-full rounded-lg border border-stone-300 px-4 py-2.5 text-sm">
                    <p class="mt-1 text-xs text-stone-500">e.g. 10 for an 8 AM – 6 PM site schedule.</p>
                </div>

                <div data-for="length interval">
                    <label for="days" class="block text-sm font-medium text-stone-700">Shooting days</label>
                    <input id="days" type="number" min="0" step="1" value="365" class="mt-1.5 w-full rounded-lg border border-stone-300 px-4 py-2.5 text-sm">
                </div>
            </form>

            <div class="lg:col-span-2">
                <div class="rounded-2xl bg-stone-950 p-7 text-white">
                    <p class="text-xs font-semibold uppercase tracking-widest text-brand-300">Result</p>
                    <dl id="results" class="mt-5 space-y-4"></dl>
                    <p id="error" class="mt-4 hidden text-sm text-amber-300">Please enter numbers greater than 0 in every field.</p>
                </div>
                <p class="mt-4 text-xs leading-relaxed text-stone-500">
                    Video length = shooting time ÷ interval ÷ frame rate (25 fps; X500 30 fps). File size is an estimate based on typical bitrates
                    (about 32 Mbps for 4K, 5 Mbps for 1080P) and varies with the scene and light.
                    Cameras split long videos automatically into segments of 5 min (4K) or 10 min (1080P).
                </p>
            </div>
        </div>

        <p class="mt-14 text-sm text-stone-600">Not sure what interval to use? See <a href="{{ route('faq') }}#interval" class="text-brand-700 underline">best timelapse interval</a>.</p>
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
            const fmtInterval = (seconds) => seconds >= 3600 ? `${(seconds / 3600).toFixed(2)} hours`
                : seconds >= 60 ? `${(seconds / 60).toFixed(2)} minutes` : `${seconds.toFixed(2)} seconds`;
            const fmtSize = (bytes) => bytes >= 1e9 ? `${(bytes / 1e9).toFixed(2)} GB` : `${(bytes / 1e6).toFixed(0)} MB`;
            const num = (id) => parseFloat($(id).value);

            const render = () => {
                document.querySelectorAll('.mode').forEach((b) => {
                    const on = b.dataset.mode === mode;
                    b.className = `mode rounded-full px-5 py-2 text-sm font-medium ${on ? 'bg-brand-400 text-ink' : 'border border-stone-300 text-stone-700'}`;
                });
                document.querySelectorAll('[data-for]').forEach((el) => el.hidden = !el.dataset.for.split(' ').includes(mode));

                const [fps, res] = $('model').value.split('|');
                const bitrate = res === '4k' ? 32e6 : 5e6;
                const hours = num('hours'), days = num('days');
                const interval = num('interval') * num('intervalUnit');
                const clip = num('clip') * num('clipUnit');
                const needed = { length: [interval, hours, days], interval: [clip, hours, days], duration: [clip, interval, hours] }[mode];

                const ok = needed.every((v) => v > 0) && hours <= 24;
                $('error').classList.toggle('hidden', ok);
                if (!ok) { $('results').innerHTML = ''; return; }

                let rows;
                if (mode === 'length') {
                    const frames = Math.floor(days * hours * 3600 / interval);
                    const seconds = frames / fps;
                    rows = [['Video length', fmtDuration(seconds)], ['Total frames', frames.toLocaleString()], ['Est. video size', fmtSize(seconds * bitrate / 8)]];
                } else if (mode === 'interval') {
                    const frames = clip * fps;
                    const seconds = days * hours * 3600 / frames;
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
