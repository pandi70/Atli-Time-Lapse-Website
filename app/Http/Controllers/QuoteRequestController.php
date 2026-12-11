<?php

namespace App\Http\Controllers;

use App\Mail\QuoteRequestSubmitted;
use App\Models\CompanySetting;
use App\Models\Product;
use App\Models\QuoteRequest;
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
            'selectedProductId' => old('product_id', $request->query('product_id')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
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
            'hp_website' => FormRules::honeypot(),
        ], FormRules::messages(), ['product_id' => 'product', 'phone' => 'mobile number']);
        unset($data['hp_website']);

        $quoteRequest = QuoteRequest::create($data + ['status' => 'new']);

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
