<?php

namespace App\Http\Controllers;

use App\Mail\PartnerApplicationSubmitted;
use App\Models\CompanySetting;
use App\Models\PartnerApplication;
use App\Models\Region;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'business_email' => ['required', 'email', 'max:255'],
            'company_name' => ['required', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'region' => ['required', 'string', 'exists:regions,name'],
            'partner_type' => ['required', 'string', 'in:Distributor,Reseller,System Integrator,Other'],
            'message' => ['nullable', 'string', 'max:5000'],
        ]);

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
            ->with('status', "Thanks {$data['name']}, we've received your application and will be in touch soon.");
    }
}
