<?php

namespace App\Http\Controllers;

use App\Mail\SupportRequestSubmitted;
use App\Models\CompanySetting;
use App\Models\Product;
use App\Models\ServiceRequest;
use App\Models\WarrantyRegistration;
use App\Support\FormRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupportFormController extends Controller
{
    public const SERVICE_TYPES = [
        'Installation & site survey',
        'Repair / technical issue',
        'Maintenance visit',
        'Project time-lapse service',
    ];

    public function warranty(): View
    {
        return view('pages.warranty', ['cameras' => $this->cameras()]);
    }

    public function storeWarranty(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => FormRules::personName(),
            'last_name' => FormRules::personName(),
            'email' => FormRules::email(),
            'phone' => FormRules::mobile(),
            'company' => FormRules::orgName(required: false),
            'model' => ['required', 'string', Rule::in($this->cameras()->all())],
            'serial_number' => ['required', 'string', 'min:4', 'max:50', 'regex:'.FormRules::SERIAL],
            'purchase_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2018-01-01', 'before_or_equal:today'],
            'purchased_from' => FormRules::orgName(),
            'invoice_number' => ['nullable', 'string', 'max:50', 'regex:'.FormRules::INVOICE],
            'hp_website' => FormRules::honeypot(),
        ], FormRules::messages(), ['model' => 'camera model', 'phone' => 'mobile number']);
        unset($data['hp_website']);
        $data['name'] = $data['first_name'].' '.$data['last_name'];

        WarrantyRegistration::create($data + ['status' => 'new']);

        $this->send("New warranty registration: {$data['model']} ({$data['serial_number']})", $data['email'], [
            'Name' => $data['name'],
            'Email' => $data['email'],
            'Mobile' => $data['phone'],
            'Company' => $data['company'] ?? null,
            'Camera model' => $data['model'],
            'Serial number' => $data['serial_number'],
            'Purchase date' => $data['purchase_date'],
            'Purchased from' => $data['purchased_from'],
            'Invoice number' => $data['invoice_number'] ?? null,
        ]);

        return redirect()->route('warranty')
            ->with('status', "Thanks {$data['first_name']}, your {$data['model']} is registered. Keep your purchase invoice, you'll need it for any warranty claim.");
    }

    public function service(): View
    {
        return view('pages.service', [
            'cameras' => $this->cameras(),
            'serviceTypes' => self::SERVICE_TYPES,
        ]);
    }

    public function storeService(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => FormRules::personName(),
            'last_name' => FormRules::personName(),
            'email' => FormRules::email(),
            'phone' => FormRules::mobile(),
            'request_type' => ['required', 'string', Rule::in(self::SERVICE_TYPES)],
            'model' => ['nullable', 'string', Rule::in($this->cameras()->all())],
            'serial_number' => ['nullable', 'string', 'min:4', 'max:50', 'regex:'.FormRules::SERIAL],
            'location' => ['nullable', 'string', 'min:2', 'max:255'],
            'message' => FormRules::message(),
            'hp_website' => FormRules::honeypot(),
        ], FormRules::messages(), ['model' => 'camera model', 'request_type' => 'request type', 'phone' => 'mobile number']);
        unset($data['hp_website']);
        $data['name'] = $data['first_name'].' '.$data['last_name'];

        ServiceRequest::create($data + ['status' => 'new']);

        $this->send("New service request: {$data['request_type']}", $data['email'], [
            'Name' => $data['name'],
            'Email' => $data['email'],
            'Mobile' => $data['phone'],
            'Request type' => $data['request_type'],
            'Camera model' => $data['model'] ?? null,
            'Serial number' => $data['serial_number'] ?? null,
            'Site location' => $data['location'] ?? null,
            'Details' => $data['message'],
        ]);

        return redirect()->route('service')
            ->with('status', "Thanks {$data['first_name']}, we've received your service request and will contact you shortly.");
    }

    /**
     * @param  array<string, string|null>  $fields
     */
    protected function send(string $heading, string $replyTo, array $fields): void
    {
        $settings = CompanySetting::current();
        $recipient = $settings->support_email ?: config('mail.from.address');

        try {
            Mail::to($recipient)->send(new SupportRequestSubmitted($heading, $replyTo, $fields));
        } catch (\Throwable $e) {
            // The submission is already saved in the admin inbox, so a mail failure shouldn't lose it.
            Log::error('Failed to send support form notification email.', [
                'heading' => $heading,
                'recipient' => $recipient,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @return Collection<int, string>
     */
    protected function cameras(): Collection
    {
        return Product::where('is_active', true)
            ->whereHas('category', fn ($query) => $query->where('slug', '!=', 'accessories'))
            ->orderBy('sort_order')
            ->pluck('name');
    }
}
