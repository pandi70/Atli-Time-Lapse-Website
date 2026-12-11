@php
    $cameraMenu = [
        ['ATL4500G', 'atl4500g', '4K · 4G LTE + Wi-Fi'],
        ['ATL4500', 'atl4500', '4K · Wi-Fi'],
        ['ATL3500', 'atl3500', '1080P · Wi-Fi'],
        ['X500', 'x500', '4K · Battery + Solar'],
        ['T330', 't330', '1080P · 18650 batteries'],
    ];
    // The 7 header topics from the ATLI 2026 site map: Camera (mega menu), the
    // four dropdowns below, then Blog and Become a Partner as direct links.
    $navMenus = [
        'Set-up' => [
            ['Set-up guide', route('setup'), 'Unbox to first shoot in 6 steps'],
            ['App download', route('apps'), 'ATLI Cam+ & ATLI Desk'],
            ['Timelapse calculator', route('calculator'), 'Length, interval & duration'],
            ['Tutorials', route('faq'), 'Help Center how-to guides'],
        ],
        'Best Practices' => [
            ['Best timelapse interval', route('faq').'#interval', 'Pick the right interval per project'],
            ['Power consumption', route('faq').'#power', 'Battery & power budget'],
            ['Solar power deployment', route('faq').'#solar', 'Off-grid solar set-ups'],
            ['FAQ', route('faq').'#faq', 'Common questions answered'],
        ],
        'Industry' => [
            ['Construction & Real Estate', route('solutions.construction'), 'Site monitoring & progress films'],
            ['Case studies', route('case-studies'), 'Real projects, real footage'],
            ['Gallery', route('gallery'), 'Construction time-lapse films'],
        ],
        'Shop & Commerce' => [
            ['Pricing', route('products.index'), 'Cameras & accessories'],
            ['Request a quote', route('request-quote'), 'Project pricing & bulk orders'],
            ['Contact form', route('contact'), 'Talk to ATLI India'],
            ['Warranty registration', route('warranty'), '1-year warranty'],
            ['Service', route('service'), 'Installation & repair'],
        ],
    ];
    $navLinks = [
        ['Blog', route('blog')],
        ['Become a Partner', route('become-a-partner')],
    ];

    // Which header item to highlight for the current page.
    $sectionRoutes = [
        'Why ATLI' => ['about'],
        'Camera' => ['products.*', 'compare', 'choose-camera', 'downloads'],
        'Set-up' => ['setup', 'apps', 'calculator'],
        'Best Practices' => ['faq'],
        'Industry' => ['solutions.*', 'case-studies', 'gallery'],
        'Shop & Commerce' => ['request-quote*', 'warranty*', 'service*'],
        'Blog' => ['blog'],
        'Become a Partner' => ['become-a-partner*'],
        'Contact' => ['contact*'],
    ];
    $activeSection = collect($sectionRoutes)->search(fn ($patterns) => request()->routeIs(...$patterns)) ?: null;
    $navClass = fn ($label) => $activeSection === $label ? 'font-medium text-brand-300' : 'hover:text-white';
    $isCurrent = fn ($href) => ! str_contains($href, '#') && rtrim($href, '/') === rtrim(url()->current(), '/');
    $footerMenus = [
        'Camera' => array_merge(
            array_map(fn ($c) => [$c[0], route('products.show', $c[1])], $cameraMenu),
            [['Compare ATL Series', route('compare')], ['Choose your camera', route('choose-camera')], ['Manuals & downloads', route('downloads')]]
        ),
    ] + array_map(fn ($items) => array_map(fn ($i) => [$i[0], $i[1]], $items), $navMenus);
    $waNumber = $settings->whatsapp ? '91'.preg_replace('/\D/', '', $settings->whatsapp) : null;
    $socials = array_filter([
        'Facebook' => $settings->facebook_url,
        'Instagram' => $settings->instagram_url,
        'YouTube' => $settings->youtube_url,
        'LinkedIn' => $settings->linkedin_url,
    ]);
    $nameParts = explode(' ', $settings->company_name, 2);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    @include('partials.gtm-head')
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title.' | '.$settings->company_name : $settings->company_name.': Professional Time-Lapse Cameras' }}</title>
    <meta name="description" content="{{ $settings->tagline }}">
    <meta name="theme-color" content="#0b0b0c">
    @if ($settings->favicon_path ?? false)
        <link rel="icon" href="{{ asset('storage/'.$settings->favicon_path) }}">
    @endif

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white font-sans text-stone-900 antialiased">
    @include('partials.gtm-body')
    {{-- Contact bar + navbar stay fixed together at the top while scrolling --}}
    <header class="sticky top-0 z-40 border-b border-white/10 bg-ink/90 text-white backdrop-blur-xl">
        {{-- Utility bar --}}
        <div class="hidden border-b border-white/5 bg-black text-xs text-stone-400 md:block">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-2">
                <div class="flex items-center gap-6">
                    @if ($settings->phone)
                        <a href="tel:{{ $settings->dialNumber() }}" class="flex items-center gap-1.5 transition hover:text-white"><x-heroicon-o-phone class="size-3.5" /> {{ $settings->phone }}</a>
                    @endif
                    @if ($waNumber)
                        <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener" class="flex items-center gap-1.5 transition hover:text-white"><x-heroicon-o-chat-bubble-left-right class="size-3.5" /> WhatsApp {{ $settings->whatsapp }}</a>
                    @endif
                    @if ($settings->support_email)
                        <a href="mailto:{{ $settings->support_email }}" class="flex items-center gap-1.5 transition hover:text-white"><x-heroicon-o-envelope class="size-3.5" /> {{ $settings->support_email }}</a>
                    @endif
                </div>
                <div class="flex items-center gap-6">
                    <a href="{{ route('warranty') }}" class="transition hover:text-white">Warranty registration</a>
                    <a href="{{ route('contact') }}" class="transition {{ $activeSection === 'Contact' ? 'text-brand-300' : 'hover:text-white' }}">Contact</a>
                </div>
            </div>
        </div>
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-6 py-4">
            <a href="{{ route('home') }}" class="flex shrink-0 items-baseline gap-2" aria-label="{{ $settings->company_name }} home">
                @if ($settings->logo_path ?? false)
                    <img src="{{ asset('storage/'.$settings->logo_path) }}" alt="{{ $settings->company_name }}" class="h-8 w-auto">
                @else
                    <span class="font-display text-2xl font-bold tracking-[0.08em]">{{ strtoupper($nameParts[0]) }}</span>
                    @isset($nameParts[1])
                        <span class="eyebrow text-brand-300">{{ $nameParts[1] }}</span>
                    @endisset
                @endif
            </a>

            <nav class="hidden items-center gap-4 text-sm text-stone-300 lg:flex xl:gap-6">

                {{-- Camera mega menu --}}
                <div class="group">
                    <button type="button" class="flex items-center gap-1 py-2 transition group-hover:text-white {{ $navClass('Camera') }}">
                        Camera <x-heroicon-o-chevron-down class="size-3.5 transition group-hover:rotate-180" />
                    </button>
                    <div class="invisible absolute inset-x-0 top-full opacity-0 transition duration-200 group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100">
                        <div class="border-y border-white/10 bg-ink/95 backdrop-blur-xl">
                            <div class="mx-auto grid max-w-7xl grid-cols-6 gap-4 px-6 py-8">
                                @foreach ($cameraMenu as [$name, $slug, $hint])
                                    <a href="{{ route('products.show', $slug) }}" class="group/item rounded-xl p-3 transition hover:bg-white/5">
                                        <div class="aspect-[4/3] overflow-hidden rounded-lg bg-white">
                                            <img src="{{ asset('storage/products/atli/'.$slug.'.webp') }}" alt="" loading="lazy" class="size-full object-contain transition duration-500 group-hover/item:scale-105">
                                        </div>
                                        <p class="mt-3 font-display font-semibold text-white">{{ $name }}</p>
                                        <p class="text-xs text-stone-400">{{ $hint }}</p>
                                    </a>
                                @endforeach
                                <div class="flex flex-col justify-center gap-3 border-l border-white/10 pl-6 text-sm">
                                    <a href="{{ route('products.index') }}" class="flex items-center gap-1 text-white hover:text-brand-300">All cameras & accessories <x-heroicon-o-arrow-right class="size-3.5" /></a>
                                    <a href="{{ route('compare') }}" class="text-stone-400 hover:text-white">Compare ATL Series</a>
                                    <a href="{{ route('choose-camera') }}" class="text-stone-400 hover:text-white">Need help choosing?</a>
                                    <a href="{{ route('downloads') }}" class="text-stone-400 hover:text-white">Manuals & downloads</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                @foreach ($navMenus as $label => $items)
                    <div class="group relative">
                        <button type="button" class="flex items-center gap-1 py-2 whitespace-nowrap transition group-hover:text-white {{ $navClass($label) }}">
                            {{ $label }} <x-heroicon-o-chevron-down class="size-3.5 transition group-hover:rotate-180" />
                        </button>
                        <div class="invisible absolute top-full left-1/2 w-80 -translate-x-1/2 pt-3 opacity-0 transition duration-200 group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100">
                            <div class="rounded-2xl border border-white/10 bg-graphite p-2 shadow-2xl shadow-black/50">
                                @foreach ($items as [$text, $href, $hint])
                                    <a href="{{ $href }}" @if ($isCurrent($href)) aria-current="page" @endif class="block rounded-xl px-4 py-2.5 transition {{ $isCurrent($href) ? 'bg-white/5' : 'hover:bg-white/5' }}">
                                        <span class="block {{ $isCurrent($href) ? 'text-brand-300' : 'text-white' }}">{{ $text }}</span>
                                        <span class="block text-xs text-stone-500">{{ $hint }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
                @foreach ($navLinks as [$text, $href])
                    <a href="{{ $href }}" @if ($activeSection === $text) aria-current="page" @endif class="whitespace-nowrap transition {{ $navClass($text) }}">{{ $text }}</a>
                @endforeach
            </nav>

            <div class="flex items-center gap-3">
                <a href="{{ route('request-quote') }}" class="btn btn-primary hidden !px-5 !py-2.5 whitespace-nowrap sm:inline-flex lg:hidden xl:inline-flex">Request a Quote</a>
                <details class="relative lg:hidden">
                    <summary class="flex size-10 cursor-pointer list-none items-center justify-center rounded-full border border-white/20 [&::-webkit-details-marker]:hidden" aria-label="Menu">
                        <x-heroicon-o-bars-3 class="size-5" />
                    </summary>
                    <div class="absolute right-0 mt-3 max-h-[75vh] w-72 overflow-y-auto rounded-2xl border border-white/10 bg-graphite p-3 text-sm shadow-2xl">
                        @php $mobileLink = fn ($href) => $isCurrent($href) ? 'bg-white/5 text-brand-300' : 'hover:bg-white/5'; @endphp
                        <a href="{{ route('home') }}#why-atli" class="block rounded-lg px-3 py-2 hover:bg-white/5">Why ATLI</a>
                        @foreach ($footerMenus as $label => $items)
                            <p class="eyebrow mt-3 px-3 {{ $activeSection === $label ? 'text-brand-300' : 'text-stone-500' }}">{{ $label }}</p>
                            @foreach ($items as [$text, $href])
                                <a href="{{ $href }}" class="block rounded-lg px-3 py-2 {{ $mobileLink($href) }}">{{ $text }}</a>
                            @endforeach
                        @endforeach
                        <div class="mt-3 border-t border-white/10 pt-3">
                            @foreach ([...$navLinks, ['Contact', route('contact')]] as [$text, $href])
                                <a href="{{ $href }}" class="block rounded-lg px-3 py-2 {{ $mobileLink($href) }}">{{ $text }}</a>
                            @endforeach
                            <a href="{{ route('request-quote') }}" class="btn btn-primary mt-2 w-full">Request a Quote</a>
                        </div>
                    </div>
                </details>
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="relative overflow-hidden bg-ink text-stone-400">
        <div class="pointer-events-none absolute -right-40 -bottom-40 size-[30rem] rounded-full bg-brand-400/10 blur-3xl"></div>

        {{-- Footer CTA band --}}
        <div class="border-b border-white/10">
            <div class="mx-auto flex max-w-7xl flex-col gap-6 px-6 py-14 md:flex-row md:items-center md:justify-between">
                <div>
                    <h2 class="font-display text-3xl font-semibold text-white">Plan your next time-lapse with us.</h2>
                    <p class="mt-2 text-stone-400">Camera selection, site survey, installation and service, across India.</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('request-quote') }}" class="btn btn-primary">Request a quote <x-heroicon-o-arrow-right class="size-4" /></a>
                    @if ($waNumber)
                        <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener" class="btn btn-ghost-dark">Chat on WhatsApp</a>
                    @endif
                </div>
            </div>
        </div>

        <div class="relative mx-auto grid max-w-7xl gap-10 px-6 py-12 sm:grid-cols-2 lg:grid-cols-6">
            <div class="lg:col-span-2">
                <a href="{{ route('home') }}" class="flex items-baseline gap-2">
                    @if ($settings->logo_path ?? false)
                        <img src="{{ asset('storage/'.$settings->logo_path) }}" alt="{{ $settings->company_name }}" class="h-7 w-auto brightness-0 invert">
                    @else
                        <span class="font-display text-2xl font-bold tracking-[0.08em] text-white">{{ strtoupper($nameParts[0]) }}</span>
                        @isset($nameParts[1])<span class="eyebrow text-brand-300">{{ $nameParts[1] }}</span>@endisset
                    @endif
                </a>
                @if ($settings->tagline)
                    <p class="mt-5 max-w-sm text-sm leading-relaxed">{{ $settings->tagline }}</p>
                @endif
                <ul class="mt-7 space-y-3 text-sm">
                    @if ($settings->address)
                        <li class="flex items-start gap-3"><x-heroicon-o-map-pin class="mt-0.5 size-4 shrink-0 text-brand-400" /> <span class="max-w-xs">{{ $settings->address }}</span></li>
                    @endif
                    @if ($settings->support_email)
                        <li class="flex items-start gap-3"><x-heroicon-o-envelope class="mt-0.5 size-4 shrink-0 text-brand-400" /> <a href="mailto:{{ $settings->support_email }}" class="hover:text-white">{{ $settings->support_email }}</a></li>
                    @endif
                    @if ($settings->phone)
                        <li class="flex items-start gap-3"><x-heroicon-o-phone class="mt-0.5 size-4 shrink-0 text-brand-400" /> <a href="tel:{{ $settings->dialNumber() }}" class="hover:text-white">{{ $settings->phone }}</a></li>
                    @endif
                    @if ($waNumber)
                        <li class="flex items-start gap-3"><x-heroicon-o-chat-bubble-left-right class="mt-0.5 size-4 shrink-0 text-brand-400" /> <a href="https://wa.me/{{ $waNumber }}" class="hover:text-white" rel="noopener" target="_blank">WhatsApp: {{ $settings->whatsapp }}</a></li>
                    @endif
                </ul>
                @if ($socials)
                    <div class="mt-7 flex flex-wrap gap-2">
                        @foreach ($socials as $name => $url)
                            <a href="{{ $url }}" target="_blank" rel="noopener" class="rounded-full border border-white/15 px-4 py-1.5 text-xs transition hover:border-brand-400 hover:text-white">{{ $name }}</a>
                        @endforeach
                    </div>
                @endif
            </div>
            @foreach (array_diff_key($footerMenus, array_flip(['Best Practices', 'Industry', 'Shop & Commerce'])) as $label => $items)
                <div>
                    <h3 class="eyebrow text-stone-500">{{ $label }}</h3>
                    <ul class="mt-5 space-y-3 text-sm">
                        @foreach ($items as [$text, $href])
                            <li><a href="{{ $href }}" class="transition hover:text-white">{{ $text }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach

            {{-- Mini contact form --}}
            <div id="footer-contact" class="scroll-mt-24 md:scroll-mt-32 sm:col-span-2">
                <h3 class="eyebrow text-stone-500">Quick enquiry</h3>
                <p class="mt-5 text-sm">Send us a message and the ATLI India team will get back to you.</p>

                    @php $footerErrors = $errors->footer; @endphp
                    <form method="POST" action="{{ route('contact.store') }}" class="mt-5 space-y-3" data-validate novalidate>
                        @csrf
                        <input type="hidden" name="source" value="footer">
                        <x-honeypot />
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="footer-first_name" class="sr-only">First name</label>
                                <input id="footer-first_name" type="text" name="first_name" value="{{ $footerErrors->any() ? old('first_name') : '' }}" required minlength="2" maxlength="40" pattern="{{ \App\Support\FormRules::HTML['person'] }}" data-msg-pattern="Use letters, spaces, dots, apostrophes and hyphens only." autocomplete="given-name" placeholder="First name"
                                    class="w-full rounded-xl border bg-white/5 px-4 py-2.5 text-sm text-white placeholder:text-stone-500 focus:border-brand-400 focus:outline-none {{ $footerErrors->has('first_name') ? 'border-red-400' : 'border-white/15' }}">
                            </div>
                            <div>
                                <label for="footer-last_name" class="sr-only">Last name</label>
                                <input id="footer-last_name" type="text" name="last_name" value="{{ $footerErrors->any() ? old('last_name') : '' }}" required minlength="2" maxlength="40" pattern="{{ \App\Support\FormRules::HTML['person'] }}" data-msg-pattern="Use letters, spaces, dots, apostrophes and hyphens only." autocomplete="family-name" placeholder="Last name"
                                    class="w-full rounded-xl border bg-white/5 px-4 py-2.5 text-sm text-white placeholder:text-stone-500 focus:border-brand-400 focus:outline-none {{ $footerErrors->has('last_name') ? 'border-red-400' : 'border-white/15' }}">
                            </div>
                            <div>
                                <label for="footer-email" class="sr-only">Email address</label>
                                <input id="footer-email" type="email" name="email" value="{{ $footerErrors->any() ? old('email') : '' }}" required maxlength="150" pattern="{{ \App\Support\FormRules::HTML['email'] }}" data-msg-pattern="Enter a valid email address, e.g. name@company.com." autocomplete="email" inputmode="email" placeholder="Email address"
                                    class="w-full rounded-xl border bg-white/5 px-4 py-2.5 text-sm text-white placeholder:text-stone-500 focus:border-brand-400 focus:outline-none {{ $footerErrors->has('email') ? 'border-red-400' : 'border-white/15' }}">
                            </div>
                            <div>
                                <label for="footer-phone" class="sr-only">Mobile number</label>
                                <input id="footer-phone" type="tel" name="phone" value="{{ $footerErrors->any() ? old('phone') : '' }}" required maxlength="20" pattern="{{ \App\Support\FormRules::HTML['mobile'] }}" data-msg-pattern="Enter a valid mobile number with 10 to 15 digits." data-digits="10-15" autocomplete="tel" inputmode="tel" placeholder="Mobile number"
                                    class="w-full rounded-xl border bg-white/5 px-4 py-2.5 text-sm text-white placeholder:text-stone-500 focus:border-brand-400 focus:outline-none {{ $footerErrors->has('phone') ? 'border-red-400' : 'border-white/15' }}">
                            </div>
                        </div>
                        <label for="footer-message" class="sr-only">Message</label>
                        <textarea id="footer-message" name="message" rows="3" required minlength="10" maxlength="5000" placeholder="How can we help? e.g. camera for a 2-year building project"
                            class="w-full resize-none rounded-xl border bg-white/5 px-4 py-2.5 text-sm text-white placeholder:text-stone-500 focus:border-brand-400 focus:outline-none {{ $footerErrors->has('message') ? 'border-red-400' : 'border-white/15' }}">{{ $footerErrors->any() ? old('message') : '' }}</textarea>
                        @if ($footerErrors->any())
                            <p class="text-xs text-red-400">{{ $footerErrors->first() }}</p>
                        @endif
                        <button type="submit" class="btn btn-primary !px-6 !py-2.5">Send message <x-heroicon-o-paper-airplane class="size-4" /></button>
                    </form>
            </div>
        </div>
        <div class="relative border-t border-white/10">
            <div class="mx-auto flex max-w-7xl flex-col gap-2 px-6 py-6 text-xs text-stone-500 sm:flex-row sm:justify-between">
                <p>&copy; {{ date('Y') }} {{ $settings->company_name }}. All rights reserved.</p>
                <p class="flex flex-wrap gap-x-5 gap-y-1">
                    <a href="{{ route('home') }}#why-atli" class="hover:text-white">Why ATLI</a>
                    @foreach ($navLinks as [$text, $href])
                        <a href="{{ $href }}" class="hover:text-white">{{ $text }}</a>
                    @endforeach
                    <span>Official ATLI time-lapse cameras in India</span>
                </p>
            </div>
        </div>
    </footer>

    @if ($waNumber)
        <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener" aria-label="Chat on WhatsApp"
           class="fixed right-5 bottom-5 z-50 flex size-14 items-center justify-center rounded-full bg-[#25D366] text-white shadow-xl shadow-black/20 ring-4 ring-white transition hover:scale-105">
            <svg viewBox="0 0 24 24" class="size-7" fill="currentColor" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.21 3.08.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35zM12.05 21.5h-.01a9.4 9.4 0 0 1-4.8-1.31l-.34-.2-3.57.94.95-3.48-.22-.36a9.43 9.43 0 0 1-1.45-5.03c0-5.2 4.24-9.44 9.45-9.44a9.4 9.4 0 0 1 6.68 2.77 9.38 9.38 0 0 1 2.76 6.68c0 5.21-4.24 9.44-9.45 9.44zm8.04-17.48A11.3 11.3 0 0 0 12.05.7C5.78.7.68 5.8.68 12.06c0 2 .52 3.96 1.52 5.68L.58 23.7l6.1-1.6a11.34 11.34 0 0 0 5.37 1.37h.01c6.26 0 11.36-5.1 11.36-11.36 0-3.04-1.18-5.89-3.33-8.04z"/></svg>
        </a>
    @endif

    @if ($errors->footer->any())
        {{-- After a failed footer enquiry, bring the visitor back down to the errors. --}}
        <script>document.getElementById('footer-contact')?.scrollIntoView();</script>
    @endif
    @include('partials.toast')
</body>
</html>
