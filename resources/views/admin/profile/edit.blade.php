@extends('admin.layouts.app')

@section('title', 'My Profile')

@section('content')
    <div class="page-head">
        <div>
            <h1><x-admin.icon name="user-circle" class="head-icon" /> My Profile</h1>
            <p class="page-sub">Your sign-in details for this admin panel.</p>
        </div>
    </div>

    <div class="profile-hero card card-body">
        <span class="inbox-avatar lg" style="--c:#1a3a5c">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
        <div>
            <strong>{{ $user->name }}</strong>
            <span class="muted">{{ $user->email }}</span>
            <span class="muted small">Admin since {{ $user->created_at?->format('F Y') }}</span>
        </div>
    </div>

    <div class="grid-2 max-w-5xl">
        <form data-validate novalidate method="POST" action="{{ route('admin.profile.update') }}" class="card">
            @csrf
            @method('PUT')
            <div class="card-header"><h2><x-admin.icon name="identification" /> Account details</h2></div>
            <div class="card-body space-y-4">
                <div>
                    <label for="name" class="form-label">Name</label>
                    <input type="text" name="name" id="name" minlength="2" maxlength="40" pattern="{{ \App\Support\FormRules::HTML['person'] }}" data-msg-pattern="Use letters, spaces, dots, apostrophes and hyphens only." autocomplete="name" required value="{{ old('name', $user->name) }}" class="form-control">
                </div>
                <div>
                    <label for="email" class="form-label">Email (used to sign in)</label>
                    <input type="email" name="email" id="email" maxlength="150" autocomplete="email" required value="{{ old('email', $user->email) }}" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary"><x-admin.icon name="check" /> Save details</button>
            </div>
        </form>

        <form data-validate novalidate method="POST" action="{{ route('admin.profile.password') }}" class="card" autocomplete="off">
            @csrf
            @method('PUT')
            <div class="card-header"><h2><x-admin.icon name="key" /> Change password</h2></div>
            <div class="card-body space-y-4">
                <div>
                    <label for="current_password" class="form-label">Current password</label>
                    <input type="password" name="current_password" id="current_password" maxlength="255" required autocomplete="current-password" class="form-control">
                </div>
                <div>
                    <label for="password" class="form-label">New password</label>
                    <input type="password" name="password" id="password" minlength="8" maxlength="72" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,72}" data-msg-pattern="Use 8+ characters with upper and lower case letters, a number and a symbol." required autocomplete="new-password" class="form-control">
                    <p class="help mt-1">At least 8 characters with upper and lower case letters, a number and a symbol.</p>
                </div>
                <div>
                    <label for="password_confirmation" class="form-label">Confirm new password</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" data-match="password" data-msg-match="The passwords do not match." required autocomplete="new-password" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary"><x-admin.icon name="lock-closed" /> Update password</button>
            </div>
        </form>
    </div>

    {{-- How this user appears on CRM emails (quotes, replies). Mail still goes through the shared CRM mailbox. --}}
    @php($mailFrom = config('mail.from.address'))
    <form method="POST" action="{{ route('admin.profile.email') }}" class="card max-w-5xl mt-6" id="email-identity">
        @csrf
        @method('PUT')
        <div class="card-header"><h2><x-admin.icon name="envelope" /> Email identity</h2></div>
        <div class="card-body space-y-4">
            <p class="help">Quotes and emails you send from the CRM go out through the company mailbox under your name, so every customer reply comes back to the lead automatically.</p>
            <div class="grid-2">
                <div>
                    <label for="email_sender_name" class="form-label">Sender name</label>
                    <input type="text" name="email_sender_name" id="email_sender_name" maxlength="100" class="form-control"
                        placeholder="{{ $user->name }} – {{ \App\Models\CompanySetting::current()->company_name }}" value="{{ old('email_sender_name', $user->email_sender_name) }}">
                    @error('email_sender_name')<p class="text-red-600 small">{{ $message }}</p>@enderror
                    <p class="help mt-1">Customers see: <strong>{{ $user->emailSenderName() }}</strong>@if ($mailFrom) &lt;{{ $mailFrom }}&gt;@endif</p>
                </div>
                <div>
                    <label for="email_signature" class="form-label">Signature</label>
                    <textarea name="email_signature" id="email_signature" rows="4" maxlength="1000" class="form-control"
                        placeholder="{{ $user->emailSignature() }}">{{ old('email_signature', $user->email_signature) }}</textarea>
                    @error('email_signature')<p class="text-red-600 small">{{ $message }}</p>@enderror
                    <p class="help mt-1">Added under "Warm regards," on new quote and lead emails. Leave blank to use your name, the company name and phone.</p>
                </div>
            </div>
            <label class="form-check"><input type="checkbox" name="email_copy_me" value="1" @checked(old('email_copy_me', $user->email_copy_me))>
                Send me a copy (BCC to {{ $user->email }}) of every quote and email I send to a customer</label>
            <button type="submit" class="btn btn-primary"><x-admin.icon name="check" /> Save email identity</button>
        </div>
    </form>

    {{-- Optional TOTP two-factor authentication (SRS §6); recommended for Central Admin. --}}
    <div class="card max-w-5xl mt-6" id="two-factor">
        <div class="card-header"><h2><x-admin.icon name="shield" /> Two-factor authentication</h2>
            @if ($user->hasTwoFactor())<span class="badge badge-green">On</span>@else<span class="badge badge-gray">Off</span>@endif</div>
        <div class="card-body space-y-4 small">
            @if ($recoveryCodes)
                <div class="crm-alert amber"><x-admin.icon name="key" />
                    <div class="grow"><strong>Save these recovery codes now.</strong> Each works once if you lose your phone. They are not shown again.
                        <pre class="mt-2" style="font-size:.9rem;line-height:1.6">{{ implode("\n", $recoveryCodes) }}</pre></div></div>
            @endif

            @if ($user->hasTwoFactor())
                <p>Signing in asks for a 6-digit code from your authenticator app after your password. Turned on {{ $user->two_factor_confirmed_at->format('d M Y') }}.
                    {{ count($user->two_factor_recovery_codes ?? []) }} recovery codes left.</p>
                <div class="grid-2">
                    <form method="POST" action="{{ route('admin.profile.two-factor.recovery') }}" class="space-y-2">@csrf
                        <input type="password" name="current_password" class="form-control" required autocomplete="current-password" placeholder="Current password">
                        <button class="btn btn-light">New recovery codes</button>
                    </form>
                    <form method="POST" action="{{ route('admin.profile.two-factor.disable') }}" class="space-y-2">@csrf @method('DELETE')
                        <input type="password" name="current_password" class="form-control" required autocomplete="current-password" placeholder="Current password">
                        <button class="btn btn-light text-red-600">Turn off two-factor</button>
                    </form>
                </div>
                @error('current_password')<p class="text-red-600">{{ $message }}</p>@enderror
            @elseif ($pendingSecret)
                <ol class="list-decimal pl-5 space-y-1">
                    <li>Open Google Authenticator, Microsoft Authenticator or a similar app and choose <em>Enter a setup key</em>.</li>
                    <li>Account: <strong>{{ $user->email }}</strong>, key: <code style="font-size:1rem;letter-spacing:.08em">{{ trim(chunk_split($pendingSecret, 4, ' ')) }}</code>, type: time-based.
                        On a phone you can <a class="link" href="{{ $otpUri }}">open the setup link</a> directly.</li>
                    <li>Enter the 6-digit code the app shows.</li>
                </ol>
                <form method="POST" action="{{ route('admin.profile.two-factor.confirm') }}" class="flex gap-2 items-start max-w-md">@csrf
                    <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="10" required class="form-control" placeholder="123456">
                    <button class="btn btn-primary">Confirm</button>
                </form>
                @error('code')<p class="text-red-600">{{ $message }}</p>@enderror
                <form method="POST" action="{{ route('admin.profile.two-factor.disable') }}" class="flex gap-2 max-w-md">@csrf @method('DELETE')
                    <input type="password" name="current_password" class="form-control" required autocomplete="current-password" placeholder="Current password to cancel">
                    <button class="btn btn-light">Cancel setup</button>
                </form>
            @else
                <p>Add a second step to sign-in: after your password, enter a 6-digit code from an authenticator app on your phone.
                    @if ($user->isCentralAdmin())<strong>Recommended for Central Admin accounts.</strong>@endif</p>
                <form method="POST" action="{{ route('admin.profile.two-factor.enable') }}">@csrf
                    <button class="btn btn-primary"><x-admin.icon name="lock-closed" /> Set up two-factor</button>
                </form>
            @endif
        </div>
    </div>
@endsection
