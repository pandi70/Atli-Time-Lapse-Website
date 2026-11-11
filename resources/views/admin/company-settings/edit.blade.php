@extends('admin.layouts.app')

@section('title', 'Company Settings')

@section('content')
    <h1 class="page-title"><x-heroicon-o-building-office class="head-icon" /> Company Settings</h1>

    <form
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
                    <input type="text" name="company_name" id="company_name" required value="{{ old('company_name', $settings->company_name) }}"
                        class="form-control">
                </div>

                <div>
                    <label for="tagline" class="form-label">Tagline</label>
                    <input type="text" name="tagline" id="tagline" value="{{ old('tagline', $settings->tagline) }}"
                        class="form-control">
                </div>

                <div>
                    <label class="form-label">Logo</label>
                    @if ($settings->logo_path)
                        <img src="{{ asset('storage/'.$settings->logo_path) }}" class="mt-2 h-20 object-contain">
                    @endif
                    <input type="file" name="logo" accept="image/*"
                        class="mt-2 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-slate-200">
                </div>

                <div>
                    <label class="form-label">Favicon</label>
                    <p class="help">Square image, ideally 32x32 or 512x512 PNG.</p>
                    @if ($settings->favicon_path)
                        <img src="{{ asset('storage/'.$settings->favicon_path) }}" class="mt-2 h-10 object-contain">
                    @endif
                    <input type="file" name="favicon" accept="image/*"
                        class="mt-2 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-slate-200">
                </div>
            </div>
        </section>

        <section class="card card-body">
            <h3 class="section-title">Contact</h3>

            <div class="mt-4 grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="support_email" class="form-label">Support email</label>
                    <input type="email" name="support_email" id="support_email" value="{{ old('support_email', $settings->support_email) }}"
                        class="form-control">
                </div>

                <div>
                    <label for="sales_email" class="form-label">Sales email</label>
                    <input type="email" name="sales_email" id="sales_email" value="{{ old('sales_email', $settings->sales_email) }}"
                        class="form-control">
                </div>

                <div>
                    <label for="phone" class="form-label">Phone</label>
                    <input type="text" name="phone" id="phone" value="{{ old('phone', $settings->phone) }}"
                        class="form-control">
                </div>

                <div>
                    <label for="whatsapp" class="form-label">WhatsApp number</label>
                    <input type="text" name="whatsapp" id="whatsapp" value="{{ old('whatsapp', $settings->whatsapp) }}" placeholder="97898 62273"
                        class="form-control">
                </div>

                <div class="sm:col-span-2">
                    <label for="address" class="form-label">Address</label>
                    <input type="text" name="address" id="address" value="{{ old('address', $settings->address) }}"
                        class="form-control">
                </div>
            </div>
        </section>

        <section class="card card-body">
            <h3 class="section-title">Social links</h3>

            <div class="mt-4 grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="facebook_url" class="form-label">Facebook URL</label>
                    <input type="url" name="facebook_url" id="facebook_url" value="{{ old('facebook_url', $settings->facebook_url) }}"
                        class="form-control">
                </div>

                <div>
                    <label for="instagram_url" class="form-label">Instagram URL</label>
                    <input type="url" name="instagram_url" id="instagram_url" value="{{ old('instagram_url', $settings->instagram_url) }}"
                        class="form-control">
                </div>

                <div>
                    <label for="youtube_url" class="form-label">YouTube URL</label>
                    <input type="url" name="youtube_url" id="youtube_url" value="{{ old('youtube_url', $settings->youtube_url) }}"
                        class="form-control">
                </div>

                <div>
                    <label for="linkedin_url" class="form-label">LinkedIn URL</label>
                    <input type="url" name="linkedin_url" id="linkedin_url" value="{{ old('linkedin_url', $settings->linkedin_url) }}"
                        class="form-control">
                </div>
            </div>
        </section>

        <button type="submit" class="btn btn-primary">
            Save
        </button>
    </form>
@endsection
