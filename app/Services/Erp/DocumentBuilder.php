<?php

namespace App\Services\Erp;

use App\Models\CompanySetting;
use App\Models\CrmSetting;
use App\Models\Distributor;
use App\Models\State;
use App\Support\Crm\India;
use App\Support\Crm\QuoteCalculator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/**
 * Shared plumbing for every Phase 2 commercial document (PI, tax invoice, credit/debit note,
 * delivery challan, receipt): seller identity, GST maths, immutable snapshot and PDF.
 */
class DocumentBuilder
{
    /**
     * Seller identity. Central Admin bills as ATLI India; a distributor on the Direct Billing
     * model bills in its own name and GSTIN (FR-2P-1.1); commission-model distributors co-brand only.
     */
    public function seller(?Distributor $distributor, ?State $sellerState): array
    {
        $settings = CrmSetting::current();
        $company = CompanySetting::current();

        if ($distributor && $distributor->billing_mode === 'direct') {
            return [
                'name' => $distributor->legal_name ?: $distributor->company_name,
                'gstin' => $distributor->gstin,
                'address' => $distributor->billingState?->name,
                'state' => $sellerState?->name,
                'state_code' => $sellerState?->gst_code,
                'phone' => $distributor->phone,
                'email' => $distributor->email,
                'logo_path' => $distributor->logo_path,
                'disk_logo' => true,
                'bank_details' => $distributor->bank_details,
                'signatory_name' => $distributor->contact_name,
                'signatory_designation' => 'Authorised Signatory',
                'co_brand' => null,
            ];
        }

        return [
            'name' => $settings->seller_legal_name ?: $company->company_name,
            'gstin' => $settings->seller_gstin,
            'address' => $settings->seller_address ?: $company->address,
            'state' => $sellerState?->name,
            'state_code' => $sellerState?->gst_code,
            'phone' => $company->phone,
            'email' => $settings->quotesEmail(),
            'logo_path' => $company->logo_path,
            'disk_logo' => false,
            'bank_details' => $settings->bank_details,
            'signatory_name' => $settings->signatory_name,
            'signatory_designation' => $settings->signatory_designation,
            'co_brand' => $distributor?->logo_path ? ['name' => $distributor->company_name, 'logo_path' => $distributor->logo_path] : null,
        ];
    }

    /** Sequence key for gap-free numbering: one series per GSTIN (central vs each direct-billing distributor). */
    public function seriesPrefix(string $prefix, ?Distributor $distributor): string
    {
        return $distributor && $distributor->billing_mode === 'direct' ? 'D'.$distributor->id.'-'.$prefix : $prefix;
    }

    /**
     * GST lines at net unit prices (quote discounts are already inside the SO price).
     *
     * @param  array<int, array{quantity: int, unit_price: float|string, gst_rate: float|string, hsn_sac?: ?string}>  $lines
     */
    public function calculate(array $lines, ?State $seller, ?State $buyer): array
    {
        return QuoteCalculator::calculate(
            array_map(fn ($l) => $l + ['discount_type' => null, 'discount_value' => 0], $lines),
            null, 0, $seller?->gst_code, $buyer?->gst_code,
        );
    }

    /** Totals columns from a calculation, ready for fill(). */
    public function totals(array $calc): array
    {
        return [
            'taxable_total' => $calc['taxable_total'], 'cgst_total' => $calc['cgst_total'], 'sgst_total' => $calc['sgst_total'],
            'igst_total' => $calc['igst_total'], 'round_off' => $calc['round_off'], 'grand_total' => $calc['grand_total'],
        ];
    }

    /** Buyer block for snapshots, from any model carrying the buyer_* / *_address columns. */
    public function buyer(object $doc, ?string $contactName = null, ?string $mobile = null, ?string $email = null): array
    {
        return [
            'name' => $doc->buyer_name,
            'gstin' => $doc->buyer_gstin,
            'contact_name' => $contactName,
            'contact_mobile' => $mobile,
            'contact_email' => $email,
            'billing_address' => $doc->billing_address,
            'billing_state' => $doc->billingState?->name,
            'billing_state_code' => $doc->billingState?->gst_code,
            'shipping_address' => $doc->shipping_address,
            'shipping_state' => $doc->shippingState?->name,
            'shipping_state_code' => $doc->shippingState?->gst_code,
        ];
    }

    /**
     * Immutable document snapshot (EC-05): everything the PDF prints, frozen at issue.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public function snapshot(string $title, string $number, array $meta, array $seller, array $buyer, string $taxType, array $items, array $calc, array $extra = []): array
    {
        return array_merge([
            'title' => $title,
            'number' => $number,
            'meta' => $meta,
            'seller' => $seller,
            'buyer' => $buyer,
            'tax_type' => $taxType,
            'items' => array_values($items),
            'totals' => $this->totals($calc),
            'hsn_summary' => $calc['hsn_summary'] ?? [],
            'amount_in_words' => India::amountInWords((float) $calc['grand_total']),
            'notes' => null,
            'terms' => null,
            'issued_at' => now()->toIso8601String(),
        ], $extra);
    }

    public function pdf(array $snapshot, bool $draft = false): \Barryvdh\DomPDF\PDF
    {
        return Pdf::loadView('admin.erp.pdf', ['s' => $snapshot, 'draft' => $draft])->setPaper('a4');
    }

    /** Render and store a document PDF on the private CRM disk; returns the path. */
    public function store(array $snapshot, string $folder, string $fileName): string
    {
        $path = 'erp/'.$folder.'/'.$fileName;
        Storage::disk(config('crm.disk'))->put($path, $this->pdf($snapshot)->output());

        return $path;
    }
}
