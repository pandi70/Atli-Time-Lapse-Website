<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') — {{ $settings->company_name }} Admin</title>
    @if ($settings->favicon_path)
        <link rel="icon" href="{{ asset('storage/'.$settings->favicon_path) }}">
    @endif

    @fonts
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="admin antialiased">
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    @include('admin.partials.sidebar')

    <div class="main-wrap">
        @php
            $user = auth()->user();
            $initial = strtoupper(substr($user->name ?? 'A', 0, 1));
            $pendingLeads = $newQuoteRequestsCount + $newPartnerApplicationsCount;
        @endphp
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="topbar-hamburger" id="menuToggle" aria-label="Toggle menu">
                    <x-heroicon-o-bars-3 />
                </button>
                <span class="topbar-title">@yield('title', 'Dashboard')</span>
            </div>

            <div class="topbar-right">
                <a href="{{ route('home') }}" target="_blank" rel="noopener" class="view-site-btn">
                    <x-heroicon-o-arrow-top-right-on-square /> <span>View Site</span>
                </a>
                <div class="topbar-divider"></div>

                <a href="{{ $newQuoteRequestsCount ? route('admin.quote-requests.index') : ($newPartnerApplicationsCount ? route('admin.partner-applications.index') : '#') }}"
                   class="topbar-icon-btn"
                   title="{{ $pendingLeads ? $newQuoteRequestsCount.' new quote request(s), '.$newPartnerApplicationsCount.' new partner application(s)' : 'No new requests' }}">
                    <x-heroicon-o-bell />
                    @if ($pendingLeads)
                        <span class="bell-count">{{ $pendingLeads > 9 ? '9+' : $pendingLeads }}</span>
                    @endif
                </a>
                <div class="topbar-divider"></div>

                <div class="user-dropdown-wrap">
                    <div class="topbar-user" id="userBtn">
                        <div class="t-avatar">{{ $initial }}</div>
                        <span class="t-name">{{ $user->name ?? 'Admin' }}</span>
                        <x-heroicon-o-chevron-down class="t-chevron" />
                    </div>

                    <div class="user-dropdown" id="userDropdown">
                        <div class="ud-header">
                            <div class="ud-avatar">{{ $initial }}</div>
                            <div>
                                <span class="ud-name">{{ $user->name ?? 'Admin' }}</span>
                                <span class="ud-role">{{ $user->email ?? 'Administrator' }}</span>
                            </div>
                        </div>
                        <a href="{{ route('admin.company-settings.edit') }}" class="ud-item">
                            <x-heroicon-o-building-office /> Company Settings
                        </a>
                        <a href="{{ route('admin.email-settings.edit') }}" class="ud-item">
                            <x-heroicon-o-envelope /> Email Configuration
                        </a>
                        <form method="POST" action="{{ route('admin.logout') }}">
                            @csrf
                            <button type="submit" class="ud-item logout">
                                <x-heroicon-o-arrow-right-on-rectangle /> Sign Out
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="content" id="pageContent">
            @yield('content')
        </main>
    </div>

    {{-- Flash messages and delete confirmations use SweetAlert2 (falls back to plain banners / confirm()). --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.14.5/sweetalert2.all.min.js"></script>
    @php
        $flash = array_filter([
            'success' => session('status') ?? session('success'),
            'error' => session('error'),
            'errors' => $errors->any() ? array_values(array_unique($errors->all())) : null,
        ]);
    @endphp
    <script>
    (function () {
        const flash = @json((object) $flash);
        const esc = t => String(t).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

        if (!window.Swal) {
            const box = document.getElementById('pageContent');
            const banner = (cls, text) => box.insertAdjacentHTML('afterbegin', `<div class="alert alert-${cls}">${esc(text)}</div>`);
            if (flash.errors) banner('danger', flash.errors.join(' '));
            if (flash.error) banner('danger', flash.error);
            if (flash.success) banner('success', flash.success);
            document.addEventListener('submit', e => { const m = e.target.dataset.confirm; if (m && !confirm(m)) e.preventDefault(); }, true);
            return;
        }

        const base = { confirmButtonColor: '#1e293b', cancelButtonColor: '#94a3b8', reverseButtons: true };
        const toast = Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3500, timerProgressBar: true, showCloseButton: true });

        const queue = [];
        if (flash.errors) queue.push(() => Swal.fire({ ...base, icon: 'error', title: 'Please check the form',
            html: flash.errors.length === 1 ? esc(flash.errors[0]) : '<ul style="text-align:left;margin:0;padding-left:20px;line-height:1.7;list-style:disc">' + flash.errors.map(e => `<li>${esc(e)}</li>`).join('') + '</ul>' }));
        if (flash.error) queue.push(() => Swal.fire({ ...base, icon: 'error', title: 'Something went wrong', text: flash.error }));
        if (flash.success) queue.push(() => toast.fire({ icon: 'success', title: flash.success }));
        queue.reduce((p, show) => p.then(show), Promise.resolve());

        // <form data-confirm="Delete this record?"> asks before submitting.
        document.addEventListener('submit', e => {
            const form = e.target, message = form.dataset.confirm;
            if (!message || form.dataset.confirmed) return;
            e.preventDefault();
            Swal.fire({ ...base, icon: 'warning', title: 'Are you sure?', text: message, showCancelButton: true,
                confirmButtonText: 'Yes, delete', cancelButtonText: 'No, go back', confirmButtonColor: '#dc2626' })
                .then(r => { if (r.isConfirmed) { form.dataset.confirmed = '1'; form.requestSubmit(); } });
        }, true);
    })();

    (function () {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const isMobile = () => window.innerWidth <= 768;
        const closeMobile = () => { sidebar.classList.remove('open'); overlay.classList.remove('open'); };

        document.getElementById('menuToggle').addEventListener('click', () => {
            if (isMobile()) {
                const open = !sidebar.classList.contains('open');
                sidebar.classList.toggle('open', open);
                overlay.classList.toggle('open', open);
            } else {
                document.body.classList.toggle('sidebar-collapsed');
            }
        });
        overlay.addEventListener('click', closeMobile);
        window.addEventListener('resize', () => { if (!isMobile()) closeMobile(); });

        const userBtn = document.getElementById('userBtn');
        const userDropdown = document.getElementById('userDropdown');
        userBtn.addEventListener('click', e => { e.stopPropagation(); userBtn.classList.toggle('open'); userDropdown.classList.toggle('open'); });
        document.addEventListener('click', () => { userBtn.classList.remove('open'); userDropdown.classList.remove('open'); });
    })();
    </script>
    @stack('scripts')
</body>
</html>
