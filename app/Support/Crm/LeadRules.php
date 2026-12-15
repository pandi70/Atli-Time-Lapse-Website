<?php

namespace App\Support\Crm;

use App\Models\Product;
use App\Models\State;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * One validator for every way a lead enters the CRM (FR-1.2–1.4, SRS §6):
 *   api      → JSON contract from Appendix A (state as 2-digit GST code, items by sku_code)
 *   website  → the public RFQ / quick-inquiry forms (state_id, product_id)
 *   manual   → "+ New Lead" in the CRM (same rules as an RFQ)
 *
 * Returns the normalised payload LeadIntake::ingest() expects.
 */
class LeadRules
{
    /**
     * @throws ValidationException
     */
    public static function validate(array $input, string $context, bool $allowStateOverride = false): array
    {
        $source = $input['lead_source'] ?? null;
        $isQuick = $source === 'website_quick_inquiry';
        $full = ! $isQuick; // RFQ and manual leads need full qualification

        $sources = match ($context) {
            'api', 'website' => ['website_rfq', 'website_quick_inquiry'],
            default => Pipeline::MANUAL_SOURCES,
        };

        $rules = [
            'lead_source' => ['required', Rule::in($sources)],
            'contact' => ['required', 'array'],
            'contact.full_name' => ['required', 'string', 'min:2', 'max:120'],
            'contact.mobile' => ['required', 'string', 'max:20'],
            'contact.email' => ['required', 'string', 'max:150', 'email:rfc,strict'],
            'contact.designation' => ['nullable', 'string', 'max:100'],
            'company' => ['nullable', 'array'],
            'company.name' => [$full ? 'required' : 'nullable', 'string', 'min:2', 'max:150'],
            'company.gstin' => ['nullable', 'string', 'max:20'],
            'location' => [$context === 'api' ? 'required' : 'nullable', 'array'],
            'location.pincode' => [$full ? 'required' : 'nullable', 'string', 'regex:'.India::PINCODE_REGEX],
            'location.city' => [$full ? 'required' : 'nullable', 'string', 'max:120'],
            'items' => [$full ? 'required' : 'nullable', 'array', $full ? 'min:1' : 'min:0', 'max:20'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.needs_solar' => ['nullable', 'boolean'],
            'project_notes' => ['nullable', 'string', 'max:2000'],
            'tracking' => ['nullable', 'array'],
            'tracking.page_url' => ['nullable', 'string', 'max:500'],
            'tracking.utm_source' => ['nullable', 'string', 'max:100'],
            'tracking.utm_medium' => ['nullable', 'string', 'max:100'],
            'tracking.utm_campaign' => ['nullable', 'string', 'max:150'],
            'tracking.submitted_at_iso' => ['nullable', 'string', 'max:40'],
        ];

        if ($context === 'api') {
            $rules['location.country'] = ['required', 'in:IN'];
            $rules['location.state_code'] = [$full ? 'required' : 'nullable', 'string', 'size:2'];
            $rules['items.*.sku_code'] = ['required', 'string', 'max:40'];
        } else {
            $rules['location.state_id'] = [$full ? 'required' : 'nullable', 'integer', 'exists:states,id'];
            $rules['items.*.product_id'] = ['required', 'integer', Rule::exists('products', 'id')->where('is_active', true)];
        }

        $messages = [
            'contact.mobile.required' => 'Please enter a valid 10-digit Indian mobile number.',
            'location.pincode.regex' => 'Enter a valid 6-digit Indian pincode.',
            'location.country.in' => 'Only enquiries from India (IN) are accepted.',
            'items.required' => 'Choose at least one camera model.',
            'items.min' => 'Choose at least one camera model.',
            'company.name.required' => 'Company / builder name is required.',
        ];
        $attributes = [
            'contact.full_name' => 'contact name', 'contact.email' => 'email', 'contact.designation' => 'designation',
            'company.name' => 'company name', 'company.gstin' => 'GSTIN', 'location.pincode' => 'pincode',
            'location.city' => 'city', 'location.state_id' => 'state', 'location.state_code' => 'state code',
            'items.*.quantity' => 'quantity', 'items.*.product_id' => 'product', 'items.*.sku_code' => 'SKU',
        ];

        $validator = Validator::make($input, $rules, $messages, $attributes);

        $validator->after(function ($v) use ($input, $context, $allowStateOverride) {
            if ($v->errors()->isNotEmpty() && $v->errors()->hasAny(['lead_source'])) {
                return;
            }

            if (filled($input['contact']['mobile'] ?? null) && ! India::normalizeMobile($input['contact']['mobile'])) {
                $v->errors()->add('contact.mobile', 'Please enter a valid 10-digit Indian mobile number.');
            }

            $state = $context === 'api'
                ? State::byCode($input['location']['state_code'] ?? null)
                : (isset($input['location']['state_id']) ? State::find($input['location']['state_id']) : null);

            if ($context === 'api' && filled($input['location']['state_code'] ?? null) && ! $state) {
                $v->errors()->add('location.state_code', 'Unknown Indian GST state code.');
            }

            $pincode = $input['location']['pincode'] ?? null;
            if ($state && $pincode && preg_match(India::PINCODE_REGEX, $pincode) && ! $allowStateOverride
                && ($error = Geo::stateMismatch($pincode, $state))) {
                $v->errors()->add('location.pincode', $error);
            }

            if ($error = Geo::gstinMismatch($input['company']['gstin'] ?? null, $state)) {
                $v->errors()->add('company.gstin', $error);
            }

            if ($context === 'api') {
                foreach ($input['items'] ?? [] as $i => $item) {
                    $sku = $item['sku_code'] ?? null;
                    if ($sku && ! Product::where('is_active', true)->where(fn ($q) => $q->where('sku', $sku)->orWhere('name', $sku))->exists()) {
                        $v->errors()->add("items.$i.sku_code", "Unknown or inactive SKU {$sku}.");
                    }
                }
            }
        });

        $data = $validator->validate();

        $state = $context === 'api'
            ? State::byCode($data['location']['state_code'] ?? null)
            : (isset($data['location']['state_id']) ? State::find($data['location']['state_id']) : null);

        return [
            'lead_source' => $data['lead_source'],
            'contact' => [
                'full_name' => trim($data['contact']['full_name']),
                'mobile' => India::normalizeMobile($data['contact']['mobile']),
                'email' => India::normalizeEmail($data['contact']['email']),
                'designation' => $data['contact']['designation'] ?? null,
            ],
            'company' => [
                'name' => isset($data['company']['name']) ? trim($data['company']['name']) : null,
                'gstin' => India::normalizeGstin($data['company']['gstin'] ?? null),
            ],
            'location' => [
                'pincode' => $data['location']['pincode'] ?? null,
                'state_id' => $state?->id,
                'city' => isset($data['location']['city']) ? trim($data['location']['city']) : null,
            ],
            'items' => array_map(fn ($item) => [
                'product_id' => $item['product_id'] ?? null,
                'sku_code' => $item['sku_code'] ?? null,
                'quantity' => (int) $item['quantity'],
                'needs_solar' => (bool) ($item['needs_solar'] ?? false),
            ], $data['items'] ?? []),
            'project_notes' => $data['project_notes'] ?? null,
            'tracking' => $data['tracking'] ?? null,
        ];
    }
}
