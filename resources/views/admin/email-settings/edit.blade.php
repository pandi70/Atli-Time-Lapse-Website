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

    {{-- FR-7.2 two-way sync: the shared mailbox the CRM reads customer replies from. --}}
    <div class="max-w-3xl card mt-6" id="inbound">
        <div class="card-header">
            <h2><x-admin.icon name="inbox" /> Inbound email: two-way sync</h2>
            @if ($inboundSource === 'settings' || $inboundSource === 'env')
                <span class="badge badge-green">On{{ $inboundSource === 'env' ? ' (.env)' : '' }}</span>
            @elseif ($inboundSource === 'paused')
                <span class="badge badge-gray">Paused</span>
            @else
                <span class="badge badge-gray">Off</span>
            @endif
        </div>
        <div class="card-body space-y-4">
            <p class="help">
                Customer replies to CRM emails go to <strong>{{ $quotesEmail }}</strong> (each email's Reply-To carries the lead reference).
                Every 5 minutes the CRM reads new mail from this mailbox and puts each reply on its lead's timeline.
                Replies it cannot match land in <a class="link" href="{{ route('admin.crm.emails.unmatched') }}">Unmatched Email</a>@if ($unmatchedCount) ({{ $unmatchedCount }} waiting)@endif.
            </p>

            @if ($inbound->imap_last_run_at)
                <div class="crm-alert {{ $inbound->imap_last_status === 'ok' ? 'green' : 'red' }}">
                    <x-admin.icon name="{{ $inbound->imap_last_status === 'ok' ? 'check-circle' : 'exclamation-triangle' }}" />
                    <div class="grow"><strong>Last sync {{ \App\Support\Crm\India::ist($inbound->imap_last_run_at) }}:</strong> {{ $inbound->imap_last_message }}</div>
                </div>
            @elseif ($inboundSource !== 'off')
                <p class="help">No sync has run yet. The schedule runs every 5 minutes once the server cron job is set up, or click <strong>Fetch now</strong>.</p>
            @endif

            @if ($inboundSource === 'env')
                <p class="help">The mailbox is currently set in the server's .env file (CRM_IMAP_*). Saving details here replaces it.</p>
            @endif

            <form method="POST" action="{{ route('admin.email-settings.inbound') }}" class="space-y-4" autocomplete="off">
                @csrf
                @method('PUT')
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="imap_host" class="form-label">IMAP host</label>
                        <input type="text" name="imap_host" id="imap_host" maxlength="255" placeholder="imappro.zoho.in" class="form-control" value="{{ old('imap_host', $inbound->imap_host) }}">
                        @error('imap_host')<p class="text-red-600 small">{{ $message }}</p>@enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="imap_port" class="form-label">Port</label>
                            <input type="number" name="imap_port" id="imap_port" min="1" max="65535" placeholder="993" class="form-control" value="{{ old('imap_port', $inbound->imap_port ?: 993) }}">
                            @error('imap_port')<p class="text-red-600 small">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="imap_encryption" class="form-label">Encryption</label>
                            <select name="imap_encryption" id="imap_encryption" class="form-control">
                                @foreach (['ssl' => 'SSL', 'tls' => 'STARTTLS', '' => 'None'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('imap_encryption', $inbound->imap_encryption ?? 'ssl') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="imap_username" class="form-label">Username</label>
                        <input type="text" name="imap_username" id="imap_username" maxlength="255" autocomplete="off" placeholder="{{ $quotesEmail }}" class="form-control" value="{{ old('imap_username', $inbound->imap_username) }}">
                        @error('imap_username')<p class="text-red-600 small">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="imap_password" class="form-label">Password / app password</label>
                        <input type="password" name="imap_password" id="imap_password" maxlength="255" autocomplete="new-password" class="form-control" placeholder="{{ $inbound->imap_password ? '••••••••' : '' }}">
                        @error('imap_password')<p class="text-red-600 small">{{ $message }}</p>@enderror
                        <p class="help mt-1">Stored encrypted. Leave blank to keep the current password.</p>
                    </div>
                    <div>
                        <label for="imap_folder" class="form-label">Folder</label>
                        <input type="text" name="imap_folder" id="imap_folder" maxlength="100" placeholder="INBOX" class="form-control" value="{{ old('imap_folder', $inbound->imap_folder ?: 'INBOX') }}">
                    </div>
                </div>
                <label class="form-check"><input type="checkbox" name="imap_enabled" value="1" @checked(old('imap_enabled', $inbound->imap_enabled))> Sync this mailbox every 5 minutes</label>
                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary"><x-admin.icon name="check" /> Save inbound settings</button>
                    <button type="submit" class="btn btn-light" formaction="{{ route('admin.email-settings.inbound.test') }}" formmethod="POST" name="_method" value="POST"><x-admin.icon name="wifi" /> Test connection</button>
                    <button type="submit" class="btn btn-light" formaction="{{ route('admin.email-settings.inbound.fetch') }}" formmethod="POST" name="_method" value="POST"><x-admin.icon name="arrow-path" /> Fetch now</button>
                </div>
                <p class="help">Test and Fetch use the saved settings: save first after a change. The mailbox must allow IMAP access; with Zoho or Gmail, create an app password for it.</p>
            </form>
        </div>
    </div>
@endsection
