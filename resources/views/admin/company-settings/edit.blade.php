@extends('admin.layouts.app')

@section('title', 'Company Settings')

@section('content')
    <h1 class="page-title"><x-admin.icon name="building-office" class="head-icon" /> Company Settings</h1>

    <form data-validate novalidate
        method="POST"
        action="{{ route('admin.company-settings.update') }}"
        enctype="multipart/form-data"
        class="max-w-3xl"
    >
        @csrf
        @method('PUT')

        <section class="card card-body">
            <h3 class="section-title">Branding</h3>
            <p class="help">Shown in the site header, browser tab, and admin panel.</p>

            <div class="mt-4 grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="company_name" class="form-label">Company name</label>
                    <input type="text" name="company_name" id="company_name" minlength="2" maxlength="150" pattern="{{ \App\Support\FormRules::HTML['org'] }}" data-msg-pattern="Use letters, digits, spaces and . , &amp; ' ( ) - / only." required value="{{ old('company_name', $settings->company_name) }}"
                        class="form-control">
                </div>

                <div>
                    <label for="tagline" class="form-label">Tagline</label>
                    <input type="text" name="tagline" id="tagline" minlength="3" maxlength="255" value="{{ old('tagline', $settings->tagline) }}"
                        class="form-control">
                </div>

                <div>
                    <label for="logo" class="form-label">Website logo</label>
                    <p id="logo-help" class="help">Shown in the site header and footer. PNG, JPG, WebP or SVG · max 2 MB.</p>
                    @if ($settings->logo_path)
                        <img src="{{ asset('storage/'.$settings->logo_path) }}" class="mt-2 h-20 object-contain">
                    @endif
                    <input type="file" id="logo" name="logo" data-max-size="2048" accept="image/png,image/jpeg,image/webp,image/svg+xml" aria-describedby="logo-help"
                        class="mt-2 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-slate-200">
                </div>

                <div>
                    <label for="favicon" class="form-label">Browser tab icon (favicon)</label>
                    <p id="favicon-help" class="help">Square image, ideally 32×32 or 512×512 PNG. PNG, ICO, SVG, JPG or WebP · max 1 MB.</p>
                    @if ($settings->favicon_path)
                        <img src="{{ asset('storage/'.$settings->favicon_path) }}" class="mt-2 h-10 object-contain">
                    @endif
                    <input type="file" id="favicon" name="favicon" data-max-size="1024" accept="image/png,image/x-icon,image/vnd.microsoft.icon,image/svg+xml,image/jpeg,image/webp" aria-describedby="favicon-help"
                        class="mt-2 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-slate-200">
                </div>
            </div>
        </section>

        <section class="card card-body">
            <h3 class="section-title">Contact</h3>

            <div class="mt-4 grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="support_email" class="form-label">Support email</label>
                    <input type="email" name="support_email" id="support_email" maxlength="150" autocomplete="email" value="{{ old('support_email', $settings->support_email) }}"
                        class="form-control">
                </div>

                <div>
                    <label for="sales_email" class="form-label">Sales email</label>
                    <input type="email" name="sales_email" id="sales_email" maxlength="150" autocomplete="email" value="{{ old('sales_email', $settings->sales_email) }}"
                        class="form-control">
                </div>

                <div>
                    <label for="phone" class="form-label">Phone (shown on the website)</label>
                    <input type="text" name="phone" id="phone" maxlength="50" data-digits="8-20" data-msg-pattern="Enter a phone number with at least 8 digits." value="{{ old('phone', $settings->phone) }}"
                        class="form-control" aria-describedby="phone-help">
                    <p id="phone-help" class="help mt-1">Displayed as typed, e.g. <code>1800-123-5376 (2854-ATLI)</code>.</p>
                </div>

                <div>
                    <label for="phone_dial" class="form-label">Dial number (for tap-to-call) <span class="muted">optional</span></label>
                    <input type="tel" name="phone_dial" id="phone_dial" maxlength="30" placeholder="e.g. 18001235376 or +914412345678,25"
                        pattern="\+?[0-9][0-9\s\-,;]{5,28}" data-msg-pattern="Digits only, with an optional leading + and , or ; before an extension."
                        value="{{ old('phone_dial', $settings->phone_dial) }}" class="form-control" aria-describedby="phone_dial-help">
                    <p id="phone_dial-help" class="help mt-1">
                        What phones dial when a visitor taps the number. Leave blank to use the phone above without the part in brackets.
                        @if ($settings->dialNumber())
                            Currently dials <strong>{{ $settings->dialNumber() }}</strong>.
                        @endif
                    </p>
                </div>

                <div>
                    <label for="whatsapp" class="form-label">WhatsApp number</label>
                    <input type="text" name="whatsapp" id="whatsapp" maxlength="20" pattern="{{ \App\Support\FormRules::HTML['phone'] }}" data-msg-pattern="Enter a valid phone number with 10 to 15 digits." data-digits="10-15" value="{{ old('whatsapp', $settings->whatsapp) }}" placeholder="97898 62273"
                        class="form-control">
                </div>

                <div class="sm:col-span-2">
                    <label for="address" class="form-label">Address</label>
                    <input type="text" name="address" id="address" minlength="5" maxlength="255" value="{{ old('address', $settings->address) }}"
                        class="form-control">
                </div>
            </div>
        </section>

        <section class="card card-body">
            <h3 class="section-title">Social links</h3>

            <div class="mt-4 grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="facebook_url" class="form-label">Facebook URL</label>
                    <input type="url" name="facebook_url" id="facebook_url" maxlength="255" placeholder="https://facebook.com/…" value="{{ old('facebook_url', $settings->facebook_url) }}"
                        class="form-control">
                </div>

                <div>
                    <label for="instagram_url" class="form-label">Instagram URL</label>
                    <input type="url" name="instagram_url" id="instagram_url" maxlength="255" placeholder="https://instagram.com/…" value="{{ old('instagram_url', $settings->instagram_url) }}"
                        class="form-control">
                </div>

                <div>
                    <label for="youtube_url" class="form-label">YouTube URL</label>
                    <input type="url" name="youtube_url" id="youtube_url" maxlength="255" placeholder="https://youtube.com/…" value="{{ old('youtube_url', $settings->youtube_url) }}"
                        class="form-control">
                </div>

                <div>
                    <label for="linkedin_url" class="form-label">LinkedIn URL</label>
                    <input type="url" name="linkedin_url" id="linkedin_url" maxlength="255" placeholder="https://linkedin.com/…" value="{{ old('linkedin_url', $settings->linkedin_url) }}"
                        class="form-control">
                </div>
            </div>
        </section>

        <section class="card card-body">
            <h3 class="section-title">Tracking &amp; analytics</h3>

            <div class="mt-4 grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="gtm_id" class="form-label">Google Tag Manager container ID</label>
                    <input type="text" name="gtm_id" id="gtm_id" maxlength="20" placeholder="GTM-XXXXXXX"
                        pattern="GTM-[A-Z0-9]{4,12}" data-msg-pattern="Enter a container ID like GTM-KZRXCLBX (capital letters and digits)."
                        value="{{ old('gtm_id', $settings->gtm_id) }}" class="form-control" style="text-transform:uppercase"
                        oninput="this.value = this.value.toUpperCase().replace(/\s+/g, '')">
                    <p class="help mt-1">Adds the Google Tag Manager script to every page of the public website (not the admin). Leave blank to turn tracking off.</p>
                </div>
                <div>
                    <span class="form-label">Status</span>
                    @if ($settings->gtm_id)
                        <p class="mt-2 text-sm"><span class="badge badge-green">On</span> Tracking is on with <strong>{{ $settings->gtm_id }}</strong></p>
                    @else
                        <p class="mt-2 text-sm text-slate-500">Tracking is off.</p>
                    @endif
                </div>
            </div>
        </section>

        <button type="submit" class="btn btn-primary">
            Save
        </button>
    </form>
@endsection
