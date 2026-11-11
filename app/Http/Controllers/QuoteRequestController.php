<?php

namespace App\Http\Controllers;

use App\Mail\QuoteRequestSubmitted;
use App\Models\CompanySetting;
use App\Models\Product;
use App\Models\QuoteRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'business_email' => ['required', 'email', 'max:255'],
            'company_name' => ['required', 'string', 'max:255'],
            'product_id' => ['nullable', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'country' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:50'],
            'requirements' => ['required', 'string', 'max:5000'],
        ]);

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
