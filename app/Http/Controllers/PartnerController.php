<?php

namespace App\Http\Controllers;

use App\Mail\PartnerApplicationSubmitted;
use App\Models\CompanySetting;
use App\Models\PartnerApplication;
use App\Models\Region;
use App\Support\FormRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PartnerController extends Controller
{
    public function index()
    {
        return view('become-a-partner', [
            'settings' => CompanySetting::current(),
            'regions' => Region::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Accept a bare domain ("atli.in", "www.atli.in") and store it as an https:// URL.
        $website = trim((string) $request->input('website'));
        if ($website !== '' && ! preg_match('~^https?://~i', $website)) {
            $request->merge(['website' => 'https://'.$website]);
        }

        $data = $request->validate([
            'first_name' => FormRules::personName(),
            'last_name' => FormRules::personName(),
            'business_email' => FormRules::email(),
            'phone' => FormRules::mobile(),
            'company_name' => FormRules::orgName(),
            'website' => FormRules::url(),
            'region' => ['required', 'string', Rule::exists('regions', 'name')->where('is_active', true)],
            'partner_type' => ['required', 'string', Rule::in(PartnerApplication::PARTNER_TYPES)],
            'message' => FormRules::message(required: false),
            'hp_website' => FormRules::honeypot(),
        ], FormRules::messages(), ['phone' => 'mobile number']);
        unset($data['hp_website']);
        $data['name'] = $data['first_name'].' '.$data['last_name'];

        $application = PartnerApplication::create($data + ['status' => 'new']);

        $settings = CompanySetting::current();
        $recipient = $settings->sales_email ?: ($settings->support_email ?: config('mail.from.address'));

        try {
            Mail::to($recipient)->send(new PartnerApplicationSubmitted($application));
        } catch (\Throwable $e) {
            Log::error('Failed to send partner application notification email.', [
                'application_id' => $application->id,
                'recipient' => $recipient,
                'error' => $e->getMessage(),
            ]);
        }

        return redirect()
            ->route('become-a-partner')
            ->with('status', "Thanks {$data['first_name']}, we've received your application and will be in touch soon.");
    }
}
