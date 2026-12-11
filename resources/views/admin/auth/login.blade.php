@php $settings = \App\Models\CompanySetting::current(); @endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login — {{ $settings->company_name }}</title>
    @if ($settings->favicon_path)
        <link rel="icon" href="{{ asset('storage/'.$settings->favicon_path) }}">
    @endif
    @fonts
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; min-height: 100vh; display: flex; background: #f0f4f8; }
        svg { display: block; }

        .left-panel {
            width: 44%;
            background: linear-gradient(145deg, #1a3a5c 0%, #0f2540 60%, #08192e 100%);
            display: flex; flex-direction: column; justify-content: space-between;
            padding: 48px 52px; position: relative; overflow: hidden;
        }
        .left-panel::before {
            content: ''; position: absolute; inset: 0; pointer-events: none;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none'%3E%3Cg fill='%23ffffff' fill-opacity='0.025'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        .left-panel::after {
            content: ''; position: absolute; bottom: -120px; right: -80px;
            width: 340px; height: 340px; border-radius: 50%; background: rgba(232,160,32,0.07); pointer-events: none;
        }
        .lp-brand { display: flex; align-items: center; gap: 14px; position: relative; z-index: 1; }
        .lp-logo { width: 48px; height: 48px; background: #e8a020; border-radius: 11px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: #fff; }
        .lp-logo svg { width: 24px; height: 24px; }
        .lp-brand-text strong { color: #fff; font-size: 1rem; display: block; }
        .lp-brand-text span { color: rgba(255,255,255,0.45); font-size: 0.78rem; }

        .lp-main { position: relative; z-index: 1; }
        .lp-main h2 { font-size: 2rem; font-weight: 800; color: #fff; line-height: 1.25; margin-bottom: 16px; }
        .lp-main h2 span { color: #e8a020; }
        .lp-main p { color: rgba(255,255,255,0.6); font-size: 0.92rem; line-height: 1.7; margin-bottom: 36px; }
        .feature-list { display: flex; flex-direction: column; gap: 14px; }
        .feature-item { display: flex; align-items: center; gap: 12px; }
        .feature-dot { width: 32px; height: 32px; border-radius: 8px; background: rgba(232,160,32,0.15); border: 1px solid rgba(232,160,32,0.3); display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: #e8a020; }
        .feature-dot svg { width: 15px; height: 15px; }
        .feature-item span { color: rgba(255,255,255,0.72); font-size: 0.88rem; }

        .lp-footer { position: relative; z-index: 1; }
        .lp-footer a { display: inline-flex; align-items: center; gap: 6px; color: rgba(255,255,255,0.35); font-size: 0.8rem; text-decoration: none; transition: color 0.2s; }
        .lp-footer a:hover { color: rgba(255,255,255,0.7); }
        .lp-footer svg { width: 14px; height: 14px; }

        .right-panel { flex: 1; display: flex; align-items: center; justify-content: center; padding: 48px 40px; }
        .login-box { width: 100%; max-width: 400px; }
        .login-box h1 { font-size: 1.65rem; font-weight: 800; color: #1e2d3d; margin-bottom: 6px; }
        .login-box .subtitle { color: #64748b; font-size: 0.9rem; margin-bottom: 36px; }

        .error-box { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 10px; margin-bottom: 24px; font-size: 0.87rem; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 600; font-size: 0.84rem; color: #1e2d3d; }
        .input-wrap { position: relative; }
        .input-wrap .input-icon { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8; width: 17px; height: 17px; pointer-events: none; }
        .input-wrap input {
            width: 100%; padding: 12px 14px 12px 42px; border: 1.5px solid #e2e8f0; border-radius: 10px;
            font-size: 0.93rem; font-family: 'Inter', sans-serif; color: #1e2d3d; background: #fff;
            transition: border-color 0.25s, box-shadow 0.25s;
        }
        .input-wrap input:focus { outline: none; border-color: #1a3a5c; box-shadow: 0 0 0 3px rgba(26,58,92,0.09); }

        .remember-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; }
        .remember-label { display: flex; align-items: center; gap: 8px; font-size: 0.86rem; color: #64748b; cursor: pointer; }
        .remember-label input { width: 15px; height: 15px; accent-color: #1a3a5c; cursor: pointer; }

        .btn-login {
            width: 100%; padding: 13px; border: none; border-radius: 10px; background: #1a3a5c; color: #fff;
            font-weight: 700; font-size: 0.95rem; cursor: pointer; font-family: 'Inter', sans-serif;
            display: flex; align-items: center; justify-content: center; gap: 9px;
            transition: background 0.25s, transform 0.2s, box-shadow 0.25s;
        }
        .btn-login svg { width: 18px; height: 18px; }
        .btn-login:hover { background: #0f2540; transform: translateY(-1px); box-shadow: 0 6px 20px rgba(26,58,92,0.25); }

        .divider { text-align: center; margin: 20px 0; color: #cbd5e1; font-size: 0.8rem; position: relative; }
        .divider::before, .divider::after { content: ''; position: absolute; top: 50%; width: 42%; height: 1px; background: #e2e8f0; }
        .divider::before { left: 0; } .divider::after { right: 0; }
        .back-link { display: flex; align-items: center; justify-content: center; gap: 7px; color: #64748b; font-size: 0.86rem; text-decoration: none; padding: 10px; border-radius: 8px; transition: all 0.2s; }
        .back-link svg { width: 15px; height: 15px; }
        .back-link:hover { color: #1a3a5c; background: #f8fafc; }

        @media (max-width: 768px) {
            body { flex-direction: column; }
            .left-panel { width: 100%; padding: 32px 24px; }
            .lp-main h2 { font-size: 1.5rem; }
            .lp-main p { margin-bottom: 0; }
            .feature-list, .lp-footer { display: none; }
            .right-panel { padding: 36px 24px; }
        }
    </style>
</head>
<body>
    <div class="left-panel">
        <div class="lp-brand">
            <div class="lp-logo"><x-heroicon-s-camera /></div>
            <div class="lp-brand-text">
                <strong>{{ $settings->company_name }}</strong>
                <span>Admin Panel</span>
            </div>
        </div>

        <div class="lp-main">
            <h2>Manage your<br><span>camera catalogue</span><br>with ease.</h2>
            <p>Full control over the ATLI India website: products, enquiries, partners and settings.</p>
            <div class="feature-list">
                @foreach ([
                    ['camera', 'Products, Categories & Downloads'],
                    ['document-text', 'Quote Requests from the website'],
                    ['briefcase', 'Partner Applications'],
                    ['building-office', 'Company Details & Branding'],
                    ['envelope', 'Email (SMTP) Configuration'],
                ] as [$icon, $text])
                    <div class="feature-item">
                        <div class="feature-dot"><x-dynamic-component :component="'heroicon-o-'.$icon" /></div>
                        <span>{{ $text }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="lp-footer">
            <a href="{{ route('home') }}"><x-heroicon-o-arrow-top-right-on-square /> View Website</a>
        </div>
    </div>

    <div class="right-panel">
        <div class="login-box">
            <h1>Welcome back</h1>
            <p class="subtitle">Sign in to the admin panel to continue.</p>

            @if ($errors->any())
                {{-- Shown as a SweetAlert below; this box only appears if the library could not load. --}}
                <div class="error-box" id="loginError" style="display:none">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('admin.login.store') }}">
                @csrf
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <div class="input-wrap">
                        <x-heroicon-o-envelope class="input-icon" />
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus maxlength="150" autocomplete="username" placeholder="admin@example.com">
                    </div>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrap">
                        <x-heroicon-o-lock-closed class="input-icon" />
                        <input type="password" id="password" name="password" required maxlength="255" autocomplete="current-password" placeholder="••••••••">
                    </div>
                </div>

                <div class="remember-row">
                    <label class="remember-label"><input type="checkbox" name="remember"> Remember me</label>
                </div>

                <button type="submit" class="btn-login"><x-heroicon-o-arrow-right-on-rectangle /> Sign In</button>
            </form>

            <div class="divider">or</div>
            <a href="{{ route('home') }}" class="back-link"><x-heroicon-o-arrow-left /> Back to Website</a>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.14.5/sweetalert2.all.min.js"></script>
    <script>
    (function () {
        const error = @json($errors->any() ? $errors->first() : null);
        if (!error) return;
        if (!window.Swal) { const box = document.getElementById('loginError'); if (box) box.style.display = ''; return; }
        Swal.fire({ icon: 'error', title: 'Sign in failed', text: error, confirmButtonColor: '#1e293b' })
            .then(() => document.getElementById('password')?.focus());
    })();
    </script>
</body>
</html>
