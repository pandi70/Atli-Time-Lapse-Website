<?php

namespace App\Services\Crm;

use App\Models\AuditLog;
use App\Models\CompanySetting;
use App\Models\CrmSetting;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Product;
use App\Models\Quote;
use App\Models\State;
use App\Models\User;
use App\Support\Crm\India;
use App\Support\Crm\Pipeline;
use App\Support\Crm\QuoteCalculator;
use App\Support\Crm\Rbac;
use App\Support\Crm\Sequence;
use App\Support\Crm\Terms;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Quote lifecycle (FR-6): pre-filled draft → edit (server-side GST maths, deviation flags)
 * → send (immutable snapshot + PDF + email, stage → Quote Sent) → revise (v2, v3…).
 */
class QuoteService
{
    public function __construct(
        private CrmMailer $mailer,
        private QuoteAttachments $attachments,
        private LeadStageService $stages,
    ) {}

    /** FR-6.1: "Respond / Create Quote" opens a draft pre-filled from the lead and masters. */
    public function draftFor(Lead $lead): Quote
    {
        if ($draft = $lead->quotes()->where('status', 'draft')->first()) {
            return $draft;
        }
        if ($lead->isClosed()) {
            throw ValidationException::withMessages(['quote' => 'This lead is closed. Reopen it before quoting.']);
        }
        if ($lead->is_incomplete && (! $lead->state_id || ! $lead->pincode)) {
            throw ValidationException::withMessages(['quote' => 'Incomplete qualification: add the state and pincode to the lead before creating a quote.']);
        }

        $latest = $lead->quotes()->whereIn('status', ['sent', 'superseded', 'accepted'])->orderByDesc('version')->first();
        if ($latest) {
            return $this->revise($latest);
        }

        $settings = CrmSetting::current();
        $lead->loadMissing('account.state', 'items.product', 'state');
        $account = $lead->account;
        $billingState = $account?->state ?? $lead->state;
        $address = $account?->billing_address ?: collect([$lead->city, $lead->pincode])->filter()->implode(' - ');

        return DB::transaction(function () use ($lead, $settings, $account, $billingState, $address) {
            $quote = Quote::create([
                'lead_id' => $lead->id,
                'account_id' => $lead->account_id,
                'contact_id' => $lead->contact_id,
                'quote_number' => Sequence::next('QT'),
                'version' => 1,
                'status' => 'draft',
                'issue_date' => today(config('crm.display_timezone')),
                'valid_until' => today(config('crm.display_timezone'))->addDays($settings->quote_validity_days),
                'buyer_name' => $account?->name ?? $lead->company_name ?? $lead->contact_name,
                'buyer_gstin' => $account?->gstin ?? $lead->gstin,
                'billing_address' => $address,
                'billing_state_id' => $billingState?->id,
                'shipping_address' => $account?->shipping_address ?: $address,
                'shipping_state_id' => $billingState?->id,
                'seller_state_id' => $this->sellerStateId($lead),
                'terms' => $settings->standard_terms,
                'distributor_id' => $lead->distributor_id,
                'assigned_user_id' => $lead->assigned_user_id,
                'territory_state_id' => $lead->territory_state_id,
            ]);

            $lines = $lead->items->map(fn ($item) => $this->lineFromProduct($item->product, $item->quantity, $item->sku_code))->all();
            $this->applyLines($quote, $lines, null, 0);

            LeadActivity::create(['lead_id' => $lead->id, 'type' => 'quote', 'outcome' => 'Draft quote '.$quote->label().' created']);

            return $quote;
        });
    }

    /** FR-6.5: a revision copies the latest version into a new draft (v2, v3…). */
    public function revise(Quote $source): Quote
    {
        $lead = $source->lead;
        if ($existing = $lead->quotes()->where('status', 'draft')->first()) {
            return $existing;
        }

        return DB::transaction(function () use ($source, $lead) {
            $copy = $source->replicate(['status', 'is_active', 'snapshot', 'pdf_path', 'sent_at', 'sent_by', 'approved_by', 'approved_at', 'approval_remarks', 'deviation_confirmed_note', 'lock_version']);
            $copy->fill([
                'version' => (int) $lead->quotes()->where('quote_number', $source->quote_number)->max('version') + 1,
                'status' => 'draft',
                'is_active' => false,
                'issue_date' => today(config('crm.display_timezone')),
                'valid_until' => today(config('crm.display_timezone'))->addDays(CrmSetting::current()->quote_validity_days),
                'approval_status' => 'not_required',
                'created_by' => auth()->id(),
            ])->save();

            foreach ($source->items as $item) {
                $copy->items()->create($item->replicate(['quote_id'])->toArray());
            }

            LeadActivity::create(['lead_id' => $lead->id, 'type' => 'quote', 'outcome' => 'Revision '.$copy->label().' started from '.$source->label()]);

            return $copy;
        });
    }

    /**
     * Save a draft. Lines come from the form; every amount is recomputed here.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveDraft(Quote $quote, array $data): Quote
    {
        if (! $quote->isDraft()) {
            throw ValidationException::withMessages(['quote' => 'Sent quotes are locked. Create a revision to make changes.']);
        }
        if ($quote->isPendingApproval()) {
            throw ValidationException::withMessages(['quote' => 'This quote is waiting for Central Admin approval and cannot be edited until it is approved or rejected.']);
        }
        // EC-15 optimistic locking
        if (isset($data['lock_version']) && (int) $data['lock_version'] !== (int) $quote->lock_version) {
            $who = $quote->creator?->name ?? 'another user';
            throw ValidationException::withMessages(['quote' => "This quote was updated by {$who} at ".India::ist($quote->updated_at).'. Reload the page to see the latest version, then re-apply your changes.']);
        }

        return DB::transaction(function () use ($quote, $data) {
            $quote->fill([
                'issue_date' => $data['issue_date'],
                'valid_until' => $data['valid_until'],
                'buyer_name' => $data['buyer_name'],
                'buyer_gstin' => India::normalizeGstin($data['buyer_gstin'] ?? null),
                'billing_address' => $data['billing_address'],
                'billing_state_id' => $data['billing_state_id'],
                'shipping_address' => $data['shipping_address'] ?? null,
                'shipping_state_id' => $data['shipping_state_id'] ?? null,
                'terms' => $data['terms'],
                'notes' => $data['notes'] ?? null,
                'attachment_settings' => array_merge($quote->attachment_settings ?? [], ['excluded' => array_values($data['excluded_attachments'] ?? [])]),
            ]);
            // Any edit after a decision voids it: an approved quote that changes must be approved again.
            if (in_array($quote->approval_status, ['approved', 'rejected'], true)) {
                $quote->approval_status = 'not_required';
                $quote->pending_email = null;
            }
            $quote->lock_version++;

            $lines = collect($data['items'])->map(function ($line) {
                $product = ! empty($line['product_id']) ? Product::find($line['product_id']) : null;

                return [
                    'product_id' => $product?->id,
                    'sku_code' => $product?->sku ?: ($line['sku_code'] ?? null),
                    'name' => $line['name'],
                    'description' => $line['description'] ?? null,
                    'hsn_sac' => $line['hsn_sac'] ?? null,
                    'quantity' => (int) $line['quantity'],
                    'unit_price' => (float) $line['unit_price'],
                    'list_price' => $product ? $product->listPrice() : null,
                    'floor_price' => $product?->floor_price,
                    'gst_rate' => (float) $line['gst_rate'],
                    'discount_type' => ($line['discount_value'] ?? 0) > 0 ? ($line['discount_type'] ?? 'percent') : null,
                    'discount_value' => (float) ($line['discount_value'] ?? 0),
                ];
            })->all();

            $discountType = ($data['discount_value'] ?? 0) > 0 ? ($data['discount_type'] ?? 'percent') : null;
            $this->applyLines($quote, $lines, $discountType, (float) ($data['discount_value'] ?? 0));

            return $quote->fresh('items');
        });
    }

    /** Compute totals and governance flags, replace the line items. */
    private function applyLines(Quote $quote, array $lines, ?string $discountType, float $discountValue): void
    {
        $seller = State::find($quote->seller_state_id);
        $buyer = State::find($quote->billing_state_id);
        $calc = QuoteCalculator::calculate($lines, $discountType, $discountValue, $seller?->gst_code, $buyer?->gst_code);
        $settings = CrmSetting::current();

        $quote->items()->delete();
        foreach ($calc['lines'] as $i => $line) {
            $quote->items()->create([
                'product_id' => $line['product_id'] ?? null,
                'position' => $i,
                'sku_code' => $line['sku_code'] ?? null,
                'name' => $line['name'],
                'description' => $line['description'] ?? null,
                'hsn_sac' => $line['hsn_sac'] ?? null,
                'quantity' => $line['quantity'],
                'unit_price' => $line['unit_price'],
                'list_price' => $line['list_price'] ?? null,
                'floor_price' => $line['floor_price'] ?? null,
                'discount_type' => $line['discount_type'] ?? null,
                'discount_value' => $line['discount_value'],
                'net_unit_price' => $line['net_unit_price'],
                'taxable_value' => $line['taxable_value'],
                'gst_rate' => $line['gst_rate'],
                'cgst' => $line['cgst'],
                'sgst' => $line['sgst'],
                'igst' => $line['igst'],
                'line_total' => $line['line_total'],
                'is_below_floor' => $line['is_below_floor'],
            ]);
        }

        $termsHash = Terms::hash($quote->terms);
        $nonStandard = $termsHash !== Terms::hash($settings->standard_terms);

        $quote->fill([
            'tax_type' => $calc['tax_type'],
            'discount_type' => $discountType,
            'discount_value' => $discountValue,
            'subtotal' => $calc['subtotal'],
            'discount_total' => $calc['discount_total'],
            'taxable_total' => $calc['taxable_total'],
            'cgst_total' => $calc['cgst_total'],
            'sgst_total' => $calc['sgst_total'],
            'igst_total' => $calc['igst_total'],
            'round_off' => $calc['round_off'],
            'grand_total' => $calc['grand_total'],
            'terms_hash' => $termsHash,
            'is_non_standard_terms' => $nonStandard,
            'is_below_floor_price' => $calc['below_floor'],
            'has_zero_price' => $calc['zero_price'],
            'terms_diff' => $nonStandard ? ['original' => $settings->standard_terms, 'diff' => Terms::diff($settings->standard_terms, $quote->terms)] : null,
        ])->save();
    }

    public function lineFromProduct(?Product $product, int $quantity = 1, ?string $sku = null): array
    {
        return [
            'product_id' => $product?->id,
            'sku_code' => $product?->sku ?: $sku,
            'name' => $product?->name ?? ($sku ?: 'Item'),
            'description' => $product ? ($product->quote_description ?: $product->short_description) : null,
            'hsn_sac' => $product?->hsn_sac,
            'quantity' => max(1, $quantity),
            'unit_price' => $product ? $product->listPrice() : 0,
            'list_price' => $product?->listPrice(),
            'floor_price' => $product?->floor_price,
            'gst_rate' => $product ? (float) $product->gst_rate : 18,
            'discount_type' => null,
            'discount_value' => 0,
        ];
    }

    /** Seller billing state: Tamil Nadu for Central Admin, the distributor's state in Phase 2 (direct billing). */
    private function sellerStateId(Lead $lead): ?int
    {
        $distributor = $lead->distributor;
        if ($distributor && $distributor->billing_mode === 'direct' && $distributor->billing_state_id) {
            return $distributor->billing_state_id;
        }

        return CrmSetting::current()->seller_state_id;
    }

    /** Immutable document snapshot (SRS §2.1 #5). */
    public function buildSnapshot(Quote $quote): array
    {
        $quote->loadMissing('items', 'billingState', 'shippingState', 'sellerState', 'lead.contact', 'lead.distributor.billingState');
        $calc = QuoteCalculator::calculate(
            $quote->items->map(fn ($i) => [
                'quantity' => $i->quantity, 'unit_price' => $i->unit_price, 'gst_rate' => $i->gst_rate,
                'discount_type' => $i->discount_type, 'discount_value' => $i->discount_value, 'hsn_sac' => $i->hsn_sac,
            ])->all(),
            $quote->discount_type, $quote->discount_value, $quote->sellerState?->gst_code, $quote->billingState?->gst_code,
        );

        return [
            'quote_number' => $quote->quote_number,
            'version' => $quote->version,
            'label' => $quote->label(),
            'issue_date' => $quote->issue_date->format('Y-m-d'),
            'valid_until' => $quote->valid_until->format('Y-m-d'),
            'lead_reference' => $quote->lead->reference,
            'tax_type' => $quote->tax_type,
            // Central Admin, or the distributor's own letterhead (direct billing) / co-brand (commission model).
            'seller' => app(\App\Services\Erp\DocumentBuilder::class)->seller($quote->lead->distributor, $quote->sellerState),
            'buyer' => [
                'name' => $quote->buyer_name,
                'gstin' => $quote->buyer_gstin,
                'contact_name' => $quote->lead->contact_name,
                'contact_mobile' => $quote->lead->mobile,
                'contact_email' => $quote->lead->email,
                'billing_address' => $quote->billing_address,
                'billing_state' => $quote->billingState?->name,
                'billing_state_code' => $quote->billingState?->gst_code,
                'shipping_address' => $quote->shipping_address,
                'shipping_state' => $quote->shippingState?->name,
                'shipping_state_code' => $quote->shippingState?->gst_code,
            ],
            'items' => $quote->items->map(fn ($i) => $i->only([
                'sku_code', 'name', 'description', 'hsn_sac', 'quantity', 'unit_price', 'discount_type', 'discount_value',
                'net_unit_price', 'taxable_value', 'gst_rate', 'cgst', 'sgst', 'igst', 'line_total',
            ]))->all(),
            'totals' => $quote->only([
                'subtotal', 'discount_total', 'taxable_total', 'cgst_total', 'sgst_total', 'igst_total', 'round_off', 'grand_total',
            ]),
            'hsn_summary' => $calc['hsn_summary'],
            'amount_in_words' => India::amountInWords((float) $quote->grand_total),
            'terms' => Terms::normalize($quote->terms),
            'notes' => $quote->notes,
            'flags' => $quote->only(['is_non_standard_terms', 'is_below_floor_price', 'has_zero_price']),
            'issued_at' => now()->toIso8601String(),
        ];
    }

    /** Deterministic PDF from a snapshot. Returns the stored path on the CRM disk. */
    public function renderPdf(Quote $quote, ?array $snapshot = null, bool $store = true): string|\Barryvdh\DomPDF\PDF
    {
        $pdf = Pdf::loadView('admin.crm.quotes.pdf', ['s' => $snapshot ?? $this->buildSnapshot($quote), 'draft' => $quote->isDraft()])
            ->setPaper('a4');

        if (! $store) {
            return $pdf;
        }

        $path = 'crm/quotes/'.$quote->lead->reference.'/'.$quote->fileName();
        Storage::disk(config('crm.disk'))->put($path, $pdf->output());

        return $path;
    }

    /**
     * FR-6.6 send: snapshot, PDF, supersede older versions, email with pamphlets,
     * lead → Quote Sent. Deviation flags need explicit confirmation (Phase 1) or
     * Central Admin approval for other roles (Phase 2 hard gate).
     *
     * @param  array{to: string, cc?: ?string, subject: string, message: string, confirm_deviation?: bool, deviation_note?: ?string}  $email
     */
    public function send(Quote $quote, array $email, User $user): Quote
    {
        if (! $quote->isDraft()) {
            throw ValidationException::withMessages(['quote' => 'This quote has already been sent.']);
        }
        if ($quote->items()->count() === 0) {
            throw ValidationException::withMessages(['quote' => 'Add at least one line item before sending.']);
        }
        if ($quote->valid_until->lt($quote->issue_date)) {
            throw ValidationException::withMessages(['valid_until' => 'The validity date must be on or after the issue date.']);
        }

        if ($quote->isPendingApproval()) {
            throw ValidationException::withMessages(['quote' => 'This quote is waiting for approval. Approve or reject it first.']);
        }
        if ($quote->hasDeviation()) {
            if (! $user->hasRole(Rbac::CENTRAL_ADMIN) && $quote->approval_status !== 'approved') {
                throw ValidationException::withMessages(['quote' => 'This quote has non-standard terms or prices below floor. Submit it for Central Admin approval.']);
            }
            if ($quote->approval_status !== 'approved' && empty($email['confirm_deviation'])) {
                throw ValidationException::withMessages(['confirm_deviation' => 'Confirm that you want to send a quote with non-standard terms, below-floor or zero prices.']);
            }
        }

        $lead = $quote->lead;

        DB::transaction(function () use ($quote, $user, $email, $lead) {
            $snapshot = $this->buildSnapshot($quote);
            $path = $this->renderPdf($quote, $snapshot);

            // Only one active version per lead; earlier sent versions become Superseded.
            $lead->quotes()->whereKeyNot($quote->id)->where('is_active', true)->update(['is_active' => false]);
            $lead->quotes()->whereKeyNot($quote->id)->whereIn('status', ['sent'])->update(['status' => 'superseded']);

            $quote->forceFill([
                'status' => 'sent',
                'is_active' => true,
                'snapshot' => $snapshot,
                'pdf_path' => $path,
                'sent_at' => now(),
                'sent_by' => $user->id,
                'deviation_confirmed_note' => $quote->hasDeviation() ? ($email['deviation_note'] ?? 'Confirmed by sender') : null,
            ])->save();

            AuditLog::record('quote.sent', $quote, [], [
                'grand_total' => $quote->grand_total,
                'non_standard_terms' => $quote->is_non_standard_terms,
                'below_floor' => $quote->is_below_floor_price,
            ], $quote->hasDeviation() ? 'Sent with deviation: '.($email['deviation_note'] ?? 'confirmed') : null);
        });

        $plan = $this->attachments->plan($quote, ['disk' => config('crm.disk'), 'path' => $quote->pdf_path, 'name' => $quote->fileName()]);
        $html = nl2br(e($email['message']));
        if ($plan['links']) {
            $html .= '<p style="margin-top:16px"><strong>Product brochures</strong> (download links, valid '.config('crm.pamphlet_link_days', 30).' days; sent as links to keep this email small):</p><ul>';
            foreach ($plan['links'] as $link) {
                $html .= '<li><a href="'.e($link['url']).'">'.e($link['name']).'</a></li>';
            }
            $html .= '</ul>';
        }

        $settings = CrmSetting::current();
        $bcc = array_filter([$settings->centralBcc(), $lead->distributor?->email]);
        $cc = array_filter(array_map('trim', explode(',', (string) ($email['cc'] ?? ''))));
        $inReplyTo = $lead->emails()->where('direction', 'in')->first();

        $this->mailer->send($lead, 'quote', [$email['to']], $email['subject'], $html, $cc, $bcc, $plan['files'], $quote, $inReplyTo);

        // §5.7 optional module: the same PDF on WhatsApp (approved document template).
        if (! empty($email['whatsapp'])) {
            app(WhatsAppService::class)->sendTemplate($lead, 'quote_pdf', [
                $lead->contact_name, $quote->label(), India::money($quote->grand_total),
            ], ['disk' => config('crm.disk'), 'path' => $quote->pdf_path, 'name' => $quote->fileName()], $quote, $user);
        }

        // Stage & SLA: stops the quote-response clock, starts follow-up.
        $lead->refresh();
        $lead->forceFill(['first_response_at' => $lead->first_response_at ?? now(), 'unread_reply_at' => null])->save();
        if ($lead->stage !== Pipeline::QUOTE_SENT) {
            $this->stages->transition($lead, Pipeline::QUOTE_SENT, ['remarks' => 'Quote '.$quote->label().' sent'], $user, viaAction: true);
        } else {
            $lead->forceFill(['sla_kind' => 'follow_up', 'sla_started_at' => now(), 'sla_paused_at' => null, 'sla_paused_minutes' => 0])->save();
        }
        $lead->forceFill(['estimated_value' => $quote->grand_total])->save();

        LeadActivity::create([
            'lead_id' => $lead->id, 'type' => 'quote',
            'outcome' => 'Quote '.$quote->label().' sent — '.India::money($quote->grand_total),
            'body' => $plan['oversize'] ? 'Attachments exceeded '.config('crm.max_attachment_mb', 15).' MB: pamphlets were sent as download links.' : null,
            'meta' => ['quote_id' => $quote->id],
        ]);

        return $quote;
    }

    /**
     * FR-2P-2.1 hard gate: a non-admin submits a deviating quote for approval. The email they
     * composed is kept so approval can send it straight away (FR-2P-2.2).
     *
     * @param  array{to?: string, cc?: ?string, subject?: string, message?: string}  $email
     */
    public function submitForApproval(Quote $quote, User $user, array $email = []): Quote
    {
        if (! $quote->isDraft()) {
            throw ValidationException::withMessages(['quote' => 'Only a draft quote can be submitted for approval.']);
        }
        if ($quote->isPendingApproval()) {
            throw ValidationException::withMessages(['quote' => 'This quote is already waiting for Central Admin approval.']);
        }
        if (! $quote->hasDeviation()) {
            throw ValidationException::withMessages(['quote' => 'This quote has standard terms and prices; send it directly.']);
        }
        if ($quote->items()->count() === 0) {
            throw ValidationException::withMessages(['quote' => 'Add at least one line item first.']);
        }

        $lead = $quote->lead;
        DB::transaction(function () use ($quote, $user, $email, $lead) {
            $quote->forceFill([
                'approval_status' => 'pending_approval',
                'approval_requested_by' => $user->id,
                'approval_requested_at' => now(),
                'approved_by' => null, 'approved_at' => null, 'approval_remarks' => null,
                'pending_email' => array_filter([
                    'to' => $email['to'] ?? null, 'cc' => $email['cc'] ?? null,
                    'subject' => $email['subject'] ?? null, 'message' => $email['message'] ?? null,
                    'whatsapp' => ! empty($email['whatsapp']) ?: null,
                ], fn ($v) => $v !== null && $v !== '') ?: null,
            ])->save();

            if ($lead->stage !== Pipeline::PENDING_APPROVAL) {
                $this->stages->transition($lead, Pipeline::PENDING_APPROVAL, ['remarks' => 'Quote '.$quote->label().' submitted for approval'], $user, viaAction: true);
            }
            AuditLog::record('quote.approval_requested', $quote, [], [
                'non_standard_terms' => $quote->is_non_standard_terms, 'below_floor' => $quote->is_below_floor_price, 'grand_total' => (string) $quote->grand_total,
            ]);
            LeadActivity::create(['lead_id' => $lead->id, 'type' => 'quote', 'outcome' => 'Quote '.$quote->label().' submitted for Central Admin approval']);
        });

        $this->alertApprovers($quote->refresh()->load('items', 'lead'), $user);

        return $quote;
    }

    /**
     * FR-2P-2.2: Approve (unlocks and auto-sends the stored email) or Reject (back to Under Review, remarks mandatory).
     *
     * @return array{quote: Quote, sent: bool, error: ?string}
     */
    public function decide(Quote $quote, bool $approve, ?string $remarks, User $admin): array
    {
        if (! $quote->isPendingApproval()) {
            throw ValidationException::withMessages(['quote' => 'This quote is not waiting for approval.']);
        }
        if (! $approve && blank($remarks)) {
            throw ValidationException::withMessages(['approval_remarks' => 'Remarks are required when rejecting a quote.']);
        }

        $requester = $quote->requester;
        $email = $quote->pending_email;

        $quote->forceFill([
            'approval_status' => $approve ? 'approved' : 'rejected',
            'approved_by' => $admin->id,
            'approved_at' => now(),
            'approval_remarks' => $remarks,
            'pending_email' => $approve ? $email : null,
        ])->save();
        AuditLog::record($approve ? 'quote.approved' : 'quote.rejected', $quote, [], [], $remarks);
        LeadActivity::create([
            'lead_id' => $quote->lead_id, 'type' => 'quote',
            'outcome' => 'Quote '.$quote->label().($approve ? ' approved' : ' rejected').' by '.$admin->name,
            'body' => $remarks,
        ]);

        $sent = false;
        $error = null;
        if (! $approve) {
            if ($quote->lead->stage === Pipeline::PENDING_APPROVAL) {
                $this->stages->transition($quote->lead, Pipeline::UNDER_REVIEW, ['remarks' => 'Quote rejected: '.$remarks], $admin, viaAction: true);
            }
        } elseif ($email && filled($email['to'] ?? null) && filled($email['subject'] ?? null) && filled($email['message'] ?? null)) {
            try {
                $this->send($quote->refresh(), $email + [
                    'confirm_deviation' => true,
                    'deviation_note' => 'Approved by '.$admin->name.($remarks ? ': '.$remarks : ''),
                ], $requester && $requester->is_active ? $requester : $admin);
                $quote->forceFill(['pending_email' => null])->save();
                $sent = true;
            } catch (ValidationException $e) {
                $error = collect($e->errors())->flatten()->first();
            }
        }

        $this->notifyRequester($quote, $requester, $approve, $remarks, $sent, $admin);

        return ['quote' => $quote->refresh(), 'sent' => $sent, 'error' => $error];
    }

    private function alertApprovers(Quote $quote, User $requester): void
    {
        $to = User::role(Rbac::CENTRAL_ADMIN)->where('is_active', true)->pluck('email')->filter()->all()
            ?: array_filter([CrmSetting::current()->centralBcc()]);
        if (! $to) {
            return;
        }

        $reasons = array_filter([
            $quote->is_non_standard_terms ? 'T&Cs differ from the standard template' : null,
            $quote->is_below_floor_price ? 'line(s) priced below floor' : null,
            $quote->has_zero_price ? 'a ₹0 line or 100% discount' : null,
        ]);
        $html = '<p><strong>'.e($requester->name).'</strong> submitted quote <strong>'.e($quote->label()).'</strong> for '
            .e($quote->buyer_name).' (lead '.e($quote->lead->reference).') for approval.</p>'
            .'<p>Grand total: <strong>'.e(India::money($quote->grand_total)).'</strong><br>Reason: '.e(implode('; ', $reasons)).'</p>';

        if ($variance = $quote->floorVariance()) {
            $html .= '<p><strong>Margin / floor-price variance</strong></p><table cellpadding="6" style="border-collapse:collapse;border:1px solid #ddd;font-size:13px">'
                .'<tr style="background:#f3f4f6"><th align="left">Item</th><th>Qty</th><th align="right">Net unit</th><th align="right">Floor</th><th align="right">Variance</th><th align="right">Shortfall</th></tr>';
            foreach ($variance as $v) {
                $html .= '<tr><td>'.e($v['name']).'</td><td align="center">'.$v['quantity'].'</td><td align="right">'.e(India::money($v['net'])).'</td><td align="right">'
                    .e(India::money($v['floor'])).'</td><td align="right" style="color:#b91c1c">'.e(India::money($v['variance'])).($v['percent'] !== null ? ' ('.$v['percent'].'%)' : '')
                    .'</td><td align="right">'.e(India::money($v['total_shortfall'])).'</td></tr>';
            }
            $html .= '</table>';
        }

        if ($quote->is_non_standard_terms && $quote->terms_diff) {
            $html .= '<p><strong>T&amp;C changes</strong> (red = removed from standard, green = added):</p><div style="font-family:monospace;font-size:12px;border:1px solid #ddd;padding:8px">';
            foreach ($quote->terms_diff['diff'] ?? [] as $row) {
                if ($row['type'] === 'same') {
                    continue;
                }
                $html .= '<div style="background:'.($row['type'] === 'added' ? '#dcfce7' : '#fee2e2').'">'.($row['type'] === 'added' ? '+ ' : '− ').e($row['text']).'</div>';
            }
            $html .= '</div>';
        }

        $html .= '<p><a href="'.e(route('admin.crm.approvals.index')).'">Open the approval queue</a> to approve or reject.</p>';

        $this->mailer->send(null, 'internal_alert', $to, 'Approval needed: quote '.$quote->label().' — '.$quote->buyer_name, $html);
    }

    private function notifyRequester(Quote $quote, ?User $requester, bool $approved, ?string $remarks, bool $sent, User $admin): void
    {
        if (! $requester?->email || $requester->is($admin)) {
            return;
        }
        $html = '<p>Quote <strong>'.e($quote->label()).'</strong> for '.e($quote->buyer_name).' (lead '.e($quote->lead->reference).') was <strong>'
            .($approved ? 'approved' : 'rejected').'</strong> by '.e($admin->name).'.</p>'
            .($remarks ? '<p>Remarks: '.e($remarks).'</p>' : '')
            .($approved ? ($sent ? '<p>It has been sent to the customer.</p>' : '<p>You can now send it to the customer.</p>')
                : '<p>The lead is back in Under Review. Edit the quote and resubmit, or bring it in line with standard terms and floor prices.</p>')
            .'<p><a href="'.e(route('admin.crm.leads.show', $quote->lead)).'">Open the lead</a></p>';

        $this->mailer->send(null, 'internal_alert', [$requester->email], 'Quote '.$quote->label().($approved ? ' approved' : ' rejected'), $html);
    }
}
