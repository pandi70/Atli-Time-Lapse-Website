@extends('layouts.site', ['title' => 'App Download: ATLI Cam+ & ATLI Desk'])

@section('content')
    <x-page-hero eyebrow="Support · App download" title="ATLI Cam+ & ATLI Desk"
        lead="Two free apps to set up, control and download from your ATLI camera, on your phone or your computer. No subscription is charged for either app." />

    <section class="mx-auto max-w-7xl px-6 py-20">
        <div class="grid gap-8 lg:grid-cols-2">
            <div class="rounded-2xl border border-stone-200 p-8">
                <div class="flex items-center gap-3">
                    <x-heroicon-o-device-phone-mobile class="size-7 text-brand-700" />
                    <h2 class="font-display text-2xl text-stone-900">ATLI Cam+</h2>
                    <span class="rounded-full bg-stone-100 px-2.5 py-0.5 text-xs text-stone-600">iOS · Android</span>
                </div>
                <p class="mt-4 leading-relaxed text-stone-600">The mobile app for every ATLI camera. Pair the camera, frame the shot with live preview, set the interval and schedule, and download or share finished time-lapses straight from your phone.</p>
                <ul class="mt-5 space-y-2 text-sm text-stone-700">
                    <li class="flex gap-2"><x-heroicon-o-check class="size-4 shrink-0 text-brand-700" /> Camera setup, live preview & framing</li>
                    <li class="flex gap-2"><x-heroicon-o-check class="size-4 shrink-0 text-brand-700" /> Interval, schedule (up to 6 time slots) and exposure settings</li>
                    <li class="flex gap-2"><x-heroicon-o-check class="size-4 shrink-0 text-brand-700" /> Remote access, alerts and camera sharing</li>
                    <li class="flex gap-2"><x-heroicon-o-check class="size-4 shrink-0 text-brand-700" /> Google Drive / FTP auto-upload setup</li>
                </ul>
                <p class="mt-5 text-xs text-stone-500">Works with: ATL4500G, ATL4500, ATL3500, X500, T330, E10, X10, EON</p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="https://apps.apple.com/app/atli-cam/id6464316177" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-full bg-stone-900 px-6 py-2.5 text-sm font-medium text-white hover:bg-stone-700">Download on the App Store</a>
                    <a href="https://resdata.atliview.com/app/atliapp_android" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-full border border-stone-300 px-6 py-2.5 text-sm font-medium text-stone-800 hover:border-stone-500">Android (APK)</a>
                </div>
            </div>

            <div class="rounded-2xl border border-stone-200 p-8">
                <div class="flex items-center gap-3">
                    <x-heroicon-o-computer-desktop class="size-7 text-brand-700" />
                    <h2 class="font-display text-2xl text-stone-900">ATLI Desk</h2>
                    <span class="rounded-full bg-stone-100 px-2.5 py-0.5 text-xs text-stone-600">Windows · macOS</span>
                </div>
                <p class="mt-4 leading-relaxed text-stone-600">The desktop client for project teams. Watch several cameras remotely, manage files, and download footage to your computer much faster than over the phone.</p>
                <ul class="mt-5 space-y-2 text-sm text-stone-700">
                    <li class="flex gap-2"><x-heroicon-o-check class="size-4 shrink-0 text-brand-700" /> Multi-camera remote viewing</li>
                    <li class="flex gap-2"><x-heroicon-o-check class="size-4 shrink-0 text-brand-700" /> Full remote parameter control (shutter, ISO, exposure)</li>
                    <li class="flex gap-2"><x-heroicon-o-check class="size-4 shrink-0 text-brand-700" /> File management & fast bulk download</li>
                </ul>
                <p class="mt-5 text-xs text-stone-500">Works with: ATL4500G, ATL4500, ATL3500, T330, E10, EON. Not supported on X500 or X10 (use ATLI Cam+).</p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="https://resdata.atliview.com/storage/files/desktop/ATLI-Desk-v4.0.4-win-x64.exe" class="inline-flex items-center gap-2 rounded-full bg-stone-900 px-6 py-2.5 text-sm font-medium text-white hover:bg-stone-700"><x-heroicon-o-arrow-down-tray class="size-4" /> Windows (x64)</a>
                    <a href="https://resdata.atliview.com/storage/files/desktop/ATLI-Desk-v4.0.4-mac-arm64.dmg" class="inline-flex items-center gap-2 rounded-full border border-stone-300 px-6 py-2.5 text-sm font-medium text-stone-800 hover:border-stone-500"><x-heroicon-o-arrow-down-tray class="size-4" /> macOS (Apple silicon)</a>
                    <a href="https://resdata.atliview.com/storage/files/desktop/ATLI-Desk-v4.0.4-mac-x64.dmg" class="inline-flex items-center gap-2 rounded-full border border-stone-300 px-6 py-2.5 text-sm font-medium text-stone-800 hover:border-stone-500"><x-heroicon-o-arrow-down-tray class="size-4" /> macOS (Intel)</a>
                </div>
                <p class="mt-3 text-xs text-stone-500">Version 4.0.4</p>
            </div>
        </div>

        <div class="mt-10 flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-stone-50 p-7 text-sm">
            <p class="text-stone-700">Not sure which app you need? Compare features side by side.</p>
            <a href="https://cdn.shopify.com/s/files/1/0577/6339/7788/files/ATLI_Cam_ATLI_Desk_Feature_Comparison.pdf" target="_blank" rel="noopener" class="inline-flex items-center gap-2 font-medium text-brand-700 hover:text-brand-800"><x-heroicon-o-document-text class="size-4" /> ATLI Cam+ vs ATLI Desk (PDF)</a>
        </div>

        <p class="mt-10 text-sm text-stone-600">
            Next: follow the <a href="{{ route('setup') }}" class="text-brand-700 underline">set-up guide</a>, or see all <a href="{{ route('downloads') }}" class="text-brand-700 underline">downloads & manuals</a>.
        </p>
    </section>
@endsection
