<?php

namespace App\Http\Controllers;

use App\Mail\QuoteRequestSubmitted;
use App\Models\CompanySetting;
use App\Models\Product;
use App\Models\QuoteRequest;
use App\Models\State;
use App\Services\Crm\WebsiteLeadBridge;
use App\Support\FormRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class QuoteRequestController extends Controller
{
    public function index(Request $request)
    {
        return view('request-quote', [
            'settings' => CompanySetting::current(),
            'products' => Product::where('is_active', true)->orderBy('name')->get(),
            'states' => State::options(),
            'selectedProductId' => old('product_id', $request->query('product_id')),
        ]);
    }

    public function store(Request $request, WebsiteLeadBridge $crm): RedirectResponse
    {
        $inIndia = in_array(mb_strtolower(trim((string) $request->input('country'))), ['india', 'in', 'bharat'], true);

        $data = $request->validate([
            'first_name' => FormRules::personName(),
            'last_name' => FormRules::personName(),
            'business_email' => FormRules::email(),
            'phone' => FormRules::mobile(),
            'company_name' => FormRules::orgName(),
            'product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->where('is_active', true)],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'country' => FormRules::place(),
            'city' => FormRules::place(),
            'postal_code' => ['nullable', 'string', 'regex:'.FormRules::POSTAL_CODE],
            'requirements' => FormRules::message(),
            'state_id' => [$inIndia ? 'required' : 'nullable', 'integer', 'exists:states,id'],
            'designation' => ['nullable', 'string', 'max:100'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'needs_solar' => ['nullable', 'boolean'],
            'hp_website' => FormRules::honeypot(),
        ], FormRules::messages() + ['state_id.required' => 'Choose your state.'], ['product_id' => 'product', 'phone' => 'mobile number', 'state_id' => 'state', 'gstin' => 'GSTIN']);
        unset($data['hp_website']);

        // Indian enquiries also go through the CRM rules (pincode ↔ state, GSTIN ↔ state, Indian mobile).
        $leadPayload = $inIndia ? $crm->validateRfq($data, $request) : null;

        $crmOnly = ['state_id', 'designation', 'gstin', 'needs_solar'];
        $quoteRequest = QuoteRequest::create(array_diff_key($data, array_flip($crmOnly)) + ['status' => 'new']);

        if ($leadPayload) {
            $crm->ingest($leadPayload);
        }

        $settings = CompanySetting::current();
        $recipient = $settings->sales_email ?: ($settings->support_email ?: config('mail.from.address'));

        try {
            Mail::to($recipient)->send(new QuoteRequestSubmitted($quoteRequest));
        } catch (\Throwable $e) {
            Log::error('Failed to send quote request notification email.', [
                'quote_request_id' => $quoteRequest->id,
                'recipient' => $recipient,
                'error' => $e->getMessage(),
            ]);
        }

        return redirect()
            ->route('request-quote')
            ->with('status', "Thanks {$data['first_name']}, we've received your request and will follow up with a quote soon.");
    }
}
