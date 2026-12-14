<?php

namespace App\Services\Crm;

use App\Models\Lead;
use App\Support\Crm\LeadRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Turns the public website forms into CRM leads (FR-1.2 / FR-1.3).
 *
 * The legacy QuoteRequest / ContactMessage records are still written first, so a CRM
 * problem never loses an enquiry; this only adds the lead on top.
 */
class WebsiteLeadBridge
{
    /** Form field each nested CRM error belongs to on the public RFQ form. */
    public const RFQ_FIELD_MAP = [
        'contact.full_name' => 'first_name',
        'contact.mobile' => 'phone',
        'contact.email' => 'business_email',
        'contact.designation' => 'designation',
        'company.name' => 'company_name',
        'company.gstin' => 'gstin',
        'location.pincode' => 'postal_code',
        'location.city' => 'city',
        'location.state_id' => 'state_id',
        'items' => 'product_id',
        'items.0.product_id' => 'product_id',
        'items.0.quantity' => 'quantity',
    ];

    public function __construct(private LeadIntake $intake) {}

    /**
     * Validate an Indian RFQ with the CRM rules. Throws a ValidationException keyed by the
     * public form's own field names, so errors show under the right inputs.
     */
    public function validateRfq(array $form, Request $request): array
    {
        $payload = [
            'lead_source' => filled($form['product_id'] ?? null) ? 'website_rfq' : 'website_quick_inquiry',
            'contact' => [
                'full_name' => trim(($form['first_name'] ?? '').' '.($form['last_name'] ?? '')),
                'mobile' => $form['phone'] ?? null,
                'email' => $form['business_email'] ?? null,
                'designation' => $form['designation'] ?? null,
            ],
            'company' => ['name' => $form['company_name'] ?? null, 'gstin' => $form['gstin'] ?? null],
            'location' => [
                'pincode' => $form['postal_code'] ?? null,
                'state_id' => $form['state_id'] ?? null,
                'city' => $form['city'] ?? null,
            ],
            'items' => filled($form['product_id'] ?? null) ? [[
                'product_id' => (int) $form['product_id'],
                'quantity' => (int) ($form['quantity'] ?? 1) ?: 1,
                'needs_solar' => (bool) ($form['needs_solar'] ?? false),
            ]] : [],
            'project_notes' => $form['requirements'] ?? null,
            'tracking' => $this->tracking($request),
        ];

        try {
            return LeadRules::validate($payload, 'website');
        } catch (ValidationException $e) {
            $mapped = [];
            foreach ($e->errors() as $key => $messages) {
                $field = self::RFQ_FIELD_MAP[$key] ?? (str_starts_with($key, 'items') ? 'product_id' : 'requirements');
                $mapped[$field] = array_merge($mapped[$field] ?? [], $messages);
            }

            throw ValidationException::withMessages($mapped);
        }
    }

    public function ingest(array $payload): ?Lead
    {
        try {
            return $this->intake->ingest($payload)['lead'];
        } catch (\Throwable $e) {
            Log::error('Website enquiry could not be turned into a CRM lead.', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Footer "Quick enquiry": best effort. Visitors outside India (or with a non-Indian
     * mobile) still reach the contact inbox; they just don't become CRM leads.
     */
    public function quickInquiry(array $form, Request $request): ?Lead
    {
        try {
            $payload = LeadRules::validate([
                'lead_source' => 'website_quick_inquiry',
                'contact' => [
                    'full_name' => trim(($form['first_name'] ?? '').' '.($form['last_name'] ?? '')),
                    'mobile' => $form['phone'] ?? null,
                    'email' => $form['email'] ?? null,
                ],
                'project_notes' => $form['message'] ?? null,
                'tracking' => $this->tracking($request),
            ], 'website');
        } catch (ValidationException $e) {
            Log::info('Quick enquiry not added to the CRM.', ['errors' => $e->errors()]);

            return null;
        }

        return $this->ingest($payload);
    }

    private function tracking(Request $request): array
    {
        return array_filter([
            'page_url' => mb_substr((string) $request->headers->get('referer'), 0, 500) ?: null,
            'utm_source' => $request->input('utm_source'),
            'utm_medium' => $request->input('utm_medium'),
            'utm_campaign' => $request->input('utm_campaign'),
            'submitted_at_iso' => now()->toIso8601String(),
        ]);
    }
}
