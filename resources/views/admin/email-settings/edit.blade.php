@extends('admin.layouts.app')

@section('title', 'Email Configuration')

@section('content')
    <div class="page-head">
        <h1><x-admin.icon name="envelope" class="head-icon" /> Email Configuration</h1>

        <details class="relative">
            <summary class="btn btn-light cursor-pointer list-none">
                Send test email
            </summary>
            <form data-validate novalidate method="POST" action="{{ route('admin.email-settings.test') }}" class="absolute right-0 z-10 mt-2 w-72 space-y-3 rounded-lg bg-white p-4 shadow-lg ring-1 ring-slate-200">
                @csrf
                <label for="recipient" class="form-label">Send to</label>
                <input type="email" name="recipient" id="recipient" maxlength="150" autocomplete="email" required value="{{ $settings->support_email }}"
                    class="form-control">
                <button type="submit" class="btn btn-primary w-full justify-center">
                    Send
                </button>
            </form>
        </details>
    </div>

    <form data-validate novalidate
        method="POST"
        action="{{ route('admin.email-settings.update') }}"
        class="max-w-3xl space-y-5 card card-body"
    >
        @csrf
        @method('PUT')

        <div>
            <h3 class="section-title">SMTP settings</h3>
            <p class="help">Leave blank to keep using the server's default mail configuration (.env).</p>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="mail_mailer" class="form-label">Mailer</label>
                <select name="mail_mailer" id="mail_mailer"
                    class="form-control">
                    <option value="">— Server default —</option>
                    <option value="smtp" {{ old('mail_mailer', $settings->mail_mailer) === 'smtp' ? 'selected' : '' }}>SMTP</option>
                    <option value="log" {{ old('mail_mailer', $settings->mail_mailer) === 'log' ? 'selected' : '' }}>Log (for testing, writes to the log file instead of sending)</option>
                </select>
            </div>

            <div>
                <label for="mail_host" class="form-label">SMTP host</label>
                <input type="text" name="mail_host" id="mail_host" maxlength="255" pattern="[A-Za-z0-9.\-]+" data-msg-pattern="Letters, digits, dots and hyphens only, e.g. smtp.gmail.com." placeholder="smtp.mailtrap.io" value="{{ old('mail_host', $settings->mail_host) }}"
                    class="form-control">
            </div>

            <div>
                <label for="mail_port" class="form-label">Port</label>
                <input type="number" name="mail_port" id="mail_port" min="1" max="65535" step="1" placeholder="587" value="{{ old('mail_port', $settings->mail_port) }}"
                    class="form-control">
            </div>

            <div>
                <label for="mail_encryption" class="form-label">Encryption</label>
                <select name="mail_encryption" id="mail_encryption"
                    class="form-control">
                    <option value="tls" {{ old('mail_encryption', $settings->mail_encryption) === 'tls' ? 'selected' : '' }}>TLS</option>
                    <option value="ssl" {{ old('mail_encryption', $settings->mail_encryption) === 'ssl' ? 'selected' : '' }}>SSL</option>
                    <option value="" {{ old('mail_encryption', $settings->mail_encryption) === '' ? 'selected' : '' }}>None</option>
                </select>
            </div>

            <div>
                <label for="mail_username" class="form-label">Username</label>
                <input type="text" name="mail_username" id="mail_username" maxlength="255" value="{{ old('mail_username', $settings->mail_username) }}"
                    class="form-control">
            </div>

            <div>
                <label for="mail_password" class="form-label">Password</label>
                <input type="password" name="mail_password" id="mail_password" maxlength="255" placeholder="{{ $settings->mail_password ? '••••••••' : '' }}"
                    class="form-control">
                <p class="help mt-1">Leave blank to keep the current password.</p>
            </div>

            <div>
                <label for="mail_from_address" class="form-label">From address</label>
                <input type="email" name="mail_from_address" id="mail_from_address" maxlength="150" autocomplete="email" placeholder="hello@example.com" value="{{ old('mail_from_address', $settings->mail_from_address) }}"
                    class="form-control">
            </div>

            <div>
                <label for="mail_from_name" class="form-label">From name</label>
                <input type="text" name="mail_from_name" id="mail_from_name" minlength="2" maxlength="100" value="{{ old('mail_from_name', $settings->mail_from_name) }}"
                    class="form-control">
            </div>
        </div>

        <button type="submit" class="btn btn-primary">
            Save
        </button>
    </form>
@endsection
