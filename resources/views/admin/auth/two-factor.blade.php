@php $settings = \App\Models\CompanySetting::current(); @endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Two-factor sign-in — {{ $settings->company_name }}</title>
    @if ($settings->favicon_path)
        <link rel="icon" href="{{ asset('storage/'.$settings->favicon_path) }}">
    @endif
    @fonts
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #f0f4f8; padding: 24px; }
        .box { width: 100%; max-width: 400px; background: #fff; border-radius: 16px; padding: 36px 32px; box-shadow: 0 10px 30px rgba(15,37,64,.08); }
        .icon { width: 48px; height: 48px; background: #1a3a5c; color: #fff; border-radius: 11px; display: flex; align-items: center; justify-content: center; margin-bottom: 18px; }
        .icon svg { width: 24px; height: 24px; }
        h1 { font-size: 1.4rem; font-weight: 800; color: #1e2d3d; margin-bottom: 6px; }
        p { color: #64748b; font-size: .9rem; line-height: 1.6; margin-bottom: 24px; }
        label { display: block; margin-bottom: 6px; font-weight: 600; font-size: .84rem; color: #1e2d3d; }
        input { width: 100%; padding: 12px 14px; border: 1.5px solid #e2e8f0; border-radius: 10px; font-size: 1.2rem; letter-spacing: .2em; text-align: center; font-family: inherit; }
        input:focus { outline: none; border-color: #1a3a5c; box-shadow: 0 0 0 3px rgba(26,58,92,.09); }
        .error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 10px 14px; border-radius: 10px; margin-bottom: 18px; font-size: .86rem; }
        button { width: 100%; margin-top: 18px; padding: 13px; border: none; border-radius: 10px; background: #1a3a5c; color: #fff; font-weight: 700; font-size: .95rem; cursor: pointer; font-family: inherit; }
        button:hover { background: #0f2540; }
        .back { display: block; text-align: center; margin-top: 18px; color: #64748b; font-size: .86rem; text-decoration: none; }
        .hint { font-size: .8rem; margin: 10px 0 0; }
    </style>
</head>
<body>
    <div class="box">
        <div class="icon"><x-heroicon-o-shield-check /></div>
        <h1>Two-factor sign-in</h1>
        <p>Enter the 6-digit code from your authenticator app.</p>

        @if ($errors->any())<div class="error">{{ $errors->first() }}</div>@endif

        <form method="POST" action="{{ route('admin.two-factor.verify') }}">
            @csrf
            <label for="code">Authentication code</label>
            <input type="text" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="20" required autofocus placeholder="123456">
            <p class="hint">Lost your phone? Enter one of your recovery codes instead (format XXXXX-XXXXX).</p>
            <button type="submit">Verify and sign in</button>
        </form>
        <a class="back" href="{{ route('admin.login') }}">← Back to sign in</a>
    </div>
</body>
</html>
