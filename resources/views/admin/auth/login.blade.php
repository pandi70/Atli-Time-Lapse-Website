@php
    $settings = \App\Models\CompanySetting::current();
    $company = $settings->company_name ?: config('app.name');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Sign in — {{ $company }}</title>
    @if ($settings->favicon_path)
        <link rel="icon" href="{{ asset('storage/'.$settings->favicon_path) }}">
    @endif
    @fonts
    <style>
        :root {
            --navy: #0f2540; --navy-2: #1a3a5c; --amber: #e8a020;
            --ink: #0f172a; --muted: #64748b; --line: #e2e8f0; --bg: #eef2f6;
        }
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        html, body { height: 100%; }
        body {
            font-family: 'Inter', system-ui, sans-serif; color: var(--ink); background: var(--bg);
            min-height: 100vh; min-height: 100dvh; display: grid; place-items: center; padding: 24px;
            background-image: radial-gradient(circle at 1px 1px, rgba(15,37,64,.07) 1px, transparent 0);
            background-size: 22px 22px;
        }
        svg { display: block; }
        a { color: inherit; }

        /* ---------- Shell ---------- */
        .shell {
            width: min(1080px, 100%); height: min(640px, calc(100dvh - 48px)); min-height: 520px;
            display: grid; grid-template-columns: 1.08fr 1fr; background: #fff;
            border-radius: 20px; overflow: hidden; border: 1px solid rgba(15,37,64,.08);
            box-shadow: 0 30px 70px -30px rgba(15,37,64,.35), 0 2px 6px rgba(15,37,64,.05);
        }

        /* ---------- Visual side ---------- */
        .visual {
            position: relative; color: #fff; padding: 40px 44px; display: flex; flex-direction: column; justify-content: space-between;
            background:
                linear-gradient(180deg, rgba(10,25,46,.55) 0%, rgba(10,25,46,.35) 35%, rgba(10,25,46,.92) 78%, #0a192e 100%),
                url("{{ asset('storage/products/atli/atl4500g.webp') }}") center 30% / cover no-repeat,
                linear-gradient(145deg, var(--navy-2), var(--navy));
        }
        .brand { display: flex; align-items: center; gap: 12px; }
        .brand-mark { width: 42px; height: 42px; border-radius: 10px; background: var(--amber); display: grid; place-items: center; color: #fff; flex-shrink: 0; }
        .brand-mark svg { width: 22px; height: 22px; }
        .brand-name { font-weight: 700; font-size: 1rem; letter-spacing: -.01em; }
        .brand-sub { font-size: .72rem; color: rgba(255,255,255,.65); letter-spacing: .08em; text-transform: uppercase; margin-top: 1px; }

        .pitch h2 { font-size: clamp(1.45rem, 2.3vw, 1.9rem); font-weight: 800; line-height: 1.2; letter-spacing: -.02em; }
        .pitch h2 em { font-style: normal; color: var(--amber); }
        .pitch p { margin-top: 10px; font-size: .9rem; line-height: 1.6; color: rgba(255,255,255,.72); max-width: 420px; }

        .flow { margin-top: 24px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .step { display: inline-flex; align-items: center; gap: 7px; padding: 7px 11px; border-radius: 999px; font-size: .76rem; font-weight: 600;
                background: rgba(255,255,255,.08); border: 1px solid rgba(255,255,255,.16); backdrop-filter: blur(4px); }
        .step svg { width: 14px; height: 14px; color: var(--amber); }
        .arrow { width: 14px; height: 14px; color: rgba(255,255,255,.4); }

        /* ---------- Form side ---------- */
        .panel { display: flex; flex-direction: column; padding: 32px 56px; }
        .panel-top { display: flex; justify-content: flex-end; }
        .back { display: inline-flex; align-items: center; gap: 6px; font-size: .82rem; color: var(--muted); text-decoration: none; padding: 6px 10px; border-radius: 8px; transition: background .2s, color .2s; }
        .back svg { width: 15px; height: 15px; }
        .back:hover { color: var(--navy-2); background: #f1f5f9; }

        .form-wrap { flex: 1; display: flex; flex-direction: column; justify-content: center; width: 100%; max-width: 380px; margin: 0 auto; }
        .eyebrow { font-size: .72rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: var(--amber); }
        .form-wrap h1 { font-size: 1.6rem; font-weight: 800; letter-spacing: -.02em; margin-top: 6px; }
        .subtitle { color: var(--muted); font-size: .88rem; margin-top: 4px; margin-bottom: 28px; }

        .error-box { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 10px 14px; border-radius: 10px; margin-bottom: 18px; font-size: .85rem; }
        .field { margin-bottom: 16px; }
        .field label { display: block; margin-bottom: 6px; font-weight: 600; font-size: .82rem; color: #1e293b; }
        .control { position: relative; }
        .control .icon { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); width: 17px; height: 17px; color: #94a3b8; pointer-events: none; }
        .control input {
            width: 100%; height: 46px; padding: 0 44px 0 40px; border: 1.5px solid var(--line); border-radius: 10px; background: #f8fafc;
            font: inherit; font-size: .92rem; color: var(--ink); transition: border-color .2s, box-shadow .2s, background .2s;
        }
        .control input::placeholder { color: #a0aec0; }
        .control input:focus { outline: none; border-color: var(--navy-2); background: #fff; box-shadow: 0 0 0 4px rgba(26,58,92,.1); }
        .reveal { position: absolute; right: 6px; top: 50%; transform: translateY(-50%); width: 34px; height: 34px; border: 0; background: none; border-radius: 8px; color: #94a3b8; cursor: pointer; display: grid; place-items: center; }
        .reveal:hover, .reveal:focus-visible { color: var(--navy-2); background: #eef2f6; outline: none; }
        .reveal svg { width: 18px; height: 18px; }

        .row { display: flex; align-items: center; justify-content: space-between; margin: 4px 0 22px; }
        .remember { display: inline-flex; align-items: center; gap: 8px; font-size: .85rem; color: var(--muted); cursor: pointer; }
        .remember input { width: 16px; height: 16px; accent-color: var(--navy-2); cursor: pointer; }

        .btn {
            width: 100%; height: 48px; border: 0; border-radius: 10px; background: var(--navy); color: #fff; cursor: pointer;
            font: inherit; font-weight: 700; font-size: .95rem; display: flex; align-items: center; justify-content: center; gap: 9px;
            transition: background .2s, transform .15s, box-shadow .2s;
        }
        .btn svg { width: 18px; height: 18px; }
        .btn:hover { background: var(--navy-2); box-shadow: 0 10px 24px -10px rgba(15,37,64,.6); transform: translateY(-1px); }
        .btn:focus-visible { outline: 3px solid rgba(232,160,32,.6); outline-offset: 2px; }
        .btn[disabled] { opacity: .75; cursor: progress; transform: none; }

        .secure { display: flex; align-items: center; justify-content: center; gap: 7px; margin-top: 18px; font-size: .78rem; color: var(--muted); }
        .secure svg { width: 15px; height: 15px; color: #16a34a; }

        .panel-foot { display: flex; justify-content: space-between; gap: 12px; font-size: .74rem; color: #94a3b8; padding-top: 12px; border-top: 1px solid #f1f5f9; }

        /* ---------- Short desktop screens ---------- */
        @media (max-height: 700px) and (min-width: 861px) {
            body { padding: 12px; }
            .shell { height: calc(100dvh - 24px); min-height: 0; }
            .visual { padding: 28px 36px; }
            .panel { padding: 22px 48px; }
            .subtitle { margin-bottom: 20px; }
            .flow { margin-top: 16px; }
        }

        /* ---------- Tablet / phone: one column, still fits the screen ---------- */
        @media (max-width: 860px) {
            body { padding: 0; display: block; background: #fff; }
            .shell { width: 100%; height: auto; min-height: 100vh; min-height: 100dvh; grid-template-columns: 1fr; grid-template-rows: auto 1fr; border-radius: 0; border: 0; box-shadow: none; }
            .visual { padding: 22px 24px 20px; gap: 14px;
                      background: linear-gradient(180deg, rgba(10,25,46,.78), rgba(10,25,46,.94)), url("{{ asset('storage/products/atli/atl4500g.webp') }}") center 35% / cover no-repeat, var(--navy); }
            .pitch h2 { font-size: 1.25rem; }
            .pitch p, .flow { display: none; }
            .panel { padding: 16px 24px 18px; }
            .form-wrap { max-width: 420px; }
            .subtitle { margin-bottom: 22px; }
            .panel-foot { justify-content: center; }
            .panel-foot span + span { display: none; }
        }
    </style>
</head>
<body>
    <main class="shell">
        <section class="visual" aria-label="{{ $company }}">
            <div class="brand">
                @if ($settings->logo_path)
                    <img src="{{ asset('storage/'.$settings->logo_path) }}" alt="{{ $company }}" style="height:42px;width:auto">
                @else
                    <div class="brand-mark"><x-heroicon-s-camera /></div>
                @endif
                <div>
                    <div class="brand-name">{{ $company }}</div>
                    <div class="brand-sub">CRM &amp; Admin</div>
                </div>
            </div>

            <div class="pitch">
                <h2>Every enquiry, quote and order, <em>in one place.</em></h2>
                <p>Track leads from the website, email and phone through GST quotations and customer replies to the purchase order.</p>
                <div class="flow" aria-hidden="true">
                    <span class="step"><x-heroicon-o-funnel /> Lead</span>
                    <x-heroicon-o-chevron-right class="arrow" />
                    <span class="step"><x-heroicon-o-document-currency-rupee /> Quote</span>
                    <x-heroicon-o-chevron-right class="arrow" />
                    <span class="step"><x-heroicon-o-arrows-right-left /> Follow-up</span>
                    <x-heroicon-o-chevron-right class="arrow" />
                    <span class="step"><x-heroicon-o-clipboard-document-check /> Order</span>
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-top">
                <a href="{{ route('home') }}" class="back"><x-heroicon-o-arrow-left /> Back to website</a>
            </div>

            <div class="form-wrap">
                <div class="eyebrow">Staff sign-in</div>
                <h1>Welcome back</h1>
                <p class="subtitle">Sign in with your work email to continue.</p>

                @if ($errors->any())
                    {{-- Shown as a SweetAlert below; this box only appears if the library could not load. --}}
                    <div class="error-box" id="loginError" style="display:none" role="alert">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('admin.login.store') }}" id="loginForm">
                    @csrf
                    <div class="field">
                        <label for="email">Work email</label>
                        <div class="control">
                            <x-heroicon-o-envelope class="icon" />
                            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus maxlength="150" autocomplete="username" placeholder="name@company.com">
                        </div>
                    </div>
                    <div class="field">
                        <label for="password">Password</label>
                        <div class="control">
                            <x-heroicon-o-lock-closed class="icon" />
                            <input type="password" id="password" name="password" required maxlength="255" autocomplete="current-password" placeholder="Enter your password">
                            <button type="button" class="reveal" id="togglePassword" aria-label="Show password" aria-pressed="false">
                                <x-heroicon-o-eye class="eye-show" />
                                <x-heroicon-o-eye-slash class="eye-hide" style="display:none" />
                            </button>
                        </div>
                    </div>

                    <div class="row">
                        <label class="remember"><input type="checkbox" name="remember"> Keep me signed in</label>
                    </div>

                    <button type="submit" class="btn" id="loginBtn"><x-heroicon-o-arrow-right-on-rectangle /> <span>Sign in</span></button>
                </form>

                <div class="secure"><x-heroicon-s-shield-check /> Secure connection · authorised staff only</div>
            </div>

            <div class="panel-foot">
                <span>&copy; {{ date('Y') }} {{ $company }}</span>
                <span>Need access? Contact your administrator.</span>
            </div>
        </section>
    </main>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.14.5/sweetalert2.all.min.js"></script>
    <script>
    (function () {
        const pw = document.getElementById('password');
        const toggle = document.getElementById('togglePassword');
        toggle.addEventListener('click', function () {
            const show = pw.type === 'password';
            pw.type = show ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', String(show));
            toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            toggle.querySelector('.eye-show').style.display = show ? 'none' : '';
            toggle.querySelector('.eye-hide').style.display = show ? '' : 'none';
            pw.focus();
        });

        document.getElementById('loginForm').addEventListener('submit', function () {
            const btn = document.getElementById('loginBtn');
            btn.disabled = true;
            btn.querySelector('span').textContent = 'Signing in…';
        });

        const error = @json($errors->any() ? $errors->first() : null);
        if (!error) return;
        if (!window.Swal) { const box = document.getElementById('loginError'); if (box) box.style.display = ''; return; }
        Swal.fire({ icon: 'error', title: 'Sign in failed', text: error, confirmButtonColor: '#0f2540' })
            .then(() => pw.focus());
    })();
    </script>
</body>
</html>
