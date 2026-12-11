<?php

namespace App\Http\Controllers\Admin;

use App\Support\FormRules;
use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CompanySettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.company-settings.edit', [
            'settings' => CompanySetting::current(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $settings = CompanySetting::current();

        $data = $request->validate([
            'company_name' => FormRules::orgName(),
            'tagline' => ['nullable', 'string', 'min:3', 'max:255'],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'favicon' => ['nullable', 'file', 'mimes:png,ico,svg,jpg,jpeg,webp', 'max:1024'],
            'support_email' => FormRules::email(required: false),
            'sales_email' => FormRules::email(required: false),
            // Display number: may include a vanity part, e.g. "1800-123-5376 (2854-ATLI)".
            'phone' => ['nullable', 'string', 'max:50', 'regex:/^(?=(?:\D*\d){8})[0-9A-Za-z\s+\-()\/.]+$/'],
            'phone_dial' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s\-,;]{5,28}$/'],
            'whatsapp' => FormRules::phone(required: false),
            'address' => ['nullable', 'string', 'min:5', 'max:255'],
            'facebook_url' => [...FormRules::url(), 'regex:/^https?:\/\/([\w-]+\.)*facebook\.com\//i'],
            'instagram_url' => [...FormRules::url(), 'regex:/^https?:\/\/([\w-]+\.)*instagram\.com\//i'],
            'youtube_url' => [...FormRules::url(), 'regex:/^https?:\/\/([\w-]+\.)*(youtube\.com|youtu\.be)\//i'],
            'linkedin_url' => [...FormRules::url(), 'regex:/^https?:\/\/([\w-]+\.)*linkedin\.com\//i'],
            'gtm_id' => ['nullable', 'string', 'max:20', 'regex:/^GTM-[A-Z0-9]{4,12}$/'],
        ], FormRules::messages() + [
            'phone.regex' => 'Enter a phone number with at least 8 digits; letters, spaces and + - ( ) / . are allowed.',
            'phone_dial.regex' => 'The dial number may only contain digits, spaces, hyphens, a leading + and , or ; before an extension.',
            'facebook_url.regex' => 'This must be a facebook.com link.',
            'instagram_url.regex' => 'This must be an instagram.com link.',
            'youtube_url.regex' => 'This must be a youtube.com or youtu.be link.',
            'linkedin_url.regex' => 'This must be a linkedin.com link.',
            'gtm_id.regex' => 'Enter a Google Tag Manager container ID like GTM-KZRXCLBX.',
        ]);

        if ($request->hasFile('logo')) {
            Storage::disk('public')->delete($settings->logo_path ?? '');
            $data['logo_path'] = $request->file('logo')->store('branding', 'public');
        }

        if ($request->hasFile('favicon')) {
            Storage::disk('public')->delete($settings->favicon_path ?? '');
            $data['favicon_path'] = $request->file('favicon')->store('branding', 'public');
        }

        $settings->update($data);

        return redirect()->route('admin.company-settings.edit')->with('status', 'Settings saved.');
    }
}
