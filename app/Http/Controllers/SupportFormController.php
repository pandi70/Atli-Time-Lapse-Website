<?php

namespace App\Http\Controllers;

use App\Mail\SupportRequestSubmitted;
use App\Models\CompanySetting;
use App\Models\Product;
use App\Models\ServiceRequest;
use App\Models\WarrantyRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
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
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'company' => ['nullable', 'string', 'max:255'],
            'model' => ['required', 'string', 'max:255'],
            'serial_number' => ['required', 'string', 'max:100'],
            'purchase_date' => ['required', 'date', 'before_or_equal:today'],
            'purchased_from' => ['required', 'string', 'max:255'],
            'invoice_number' => ['nullable', 'string', 'max:100'],
        ]);

        WarrantyRegistration::create($data + ['status' => 'new']);

        $this->send("New warranty registration: {$data['model']} ({$data['serial_number']})", $data['email'], [
            'Name' => $data['name'],
            'Email' => $data['email'],
            'Phone' => $data['phone'],
            'Company' => $data['company'] ?? null,
            'Camera model' => $data['model'],
            'Serial number' => $data['serial_number'],
            'Purchase date' => $data['purchase_date'],
            'Purchased from' => $data['purchased_from'],
            'Invoice number' => $data['invoice_number'] ?? null,
        ]);

        return redirect()->route('warranty')
            ->with('status', "Thanks {$data['name']}, your {$data['model']} is registered. Keep your purchase invoice, you'll need it for any warranty claim.");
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
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'request_type' => ['required', 'in:'.implode(',', self::SERVICE_TYPES)],
            'model' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        ServiceRequest::create($data + ['status' => 'new']);

        $this->send("New service request: {$data['request_type']}", $data['email'], [
            'Name' => $data['name'],
            'Email' => $data['email'],
            'Phone' => $data['phone'],
            'Request type' => $data['request_type'],
            'Camera model' => $data['model'] ?? null,
            'Serial number' => $data['serial_number'] ?? null,
            'Site location' => $data['location'] ?? null,
            'Details' => $data['message'],
        ]);

        return redirect()->route('service')
            ->with('status', "Thanks {$data['name']}, we've received your service request and will contact you shortly.");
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
