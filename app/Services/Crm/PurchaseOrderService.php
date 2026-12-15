<?php

namespace App\Services\Crm;

use App\Models\AuditLog;
use App\Models\CrmSetting;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\PurchaseOrder;
use App\Models\Quote;
use App\Models\User;
use App\Support\Crm\India;
use App\Support\Crm\Pipeline;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * FR-9: PO capture, variance check and Phase 1 closure (Order Won).
 */
class PurchaseOrderService
{
    public const VARIANCE_TOLERANCE = 5.0;

    public function __construct(private LeadStageService $stages, private CrmMailer $mailer) {}

    /**
     * Problems the user must explicitly acknowledge before the PO is accepted (FR-9.2, EC-12).
     *
     * @return array<int, string>
     */
    public function warnings(Lead $lead, Quote $quote, float $poValue): array
    {
        $warnings = [];
        $variance = round($poValue - (float) $quote->grand_total, 2);
        if (abs($variance) > self::VARIANCE_TOLERANCE) {
            $warnings[] = 'PO value '.India::money($poValue).' differs from quote '.$quote->label().' ('.India::money($quote->grand_total).') by '.India::money($variance).'.';
        }
        if (! $quote->is_active || $quote->status === 'superseded') {
            $active = $lead->activeQuote;
            $warnings[] = 'Quote '.$quote->label().' is superseded'.($active ? ' by '.$active->label() : '').'.';
        }
        if ($quote->isExpired()) {
            $warnings[] = 'Quote '.$quote->label().' expired on '.$quote->valid_until->format('d M Y').'.';
        }

        return $warnings;
    }

    public function record(Lead $lead, array $data, UploadedFile $file, User $user): PurchaseOrder
    {
        if ($lead->stage === Pipeline::WON) {
            throw ValidationException::withMessages(['po_number' => 'This lead is already marked Order Won.']);
        }
        if ($lead->isClosed()) {
            throw ValidationException::withMessages(['po_number' => 'Reopen this lead before recording a PO.']);
        }

        $quote = $lead->quotes()->whereKey($data['quote_id'])->whereIn('status', ['sent', 'superseded'])->first();
        if (! $quote) {
            throw ValidationException::withMessages(['quote_id' => 'Choose a quote version that was sent to the customer.']);
        }

        $warnings = $this->warnings($lead, $quote, (float) $data['po_value']);
        if ($warnings && blank($data['variance_note'] ?? null)) {
            throw ValidationException::withMessages(['variance_note' => 'A justification note is required: '.implode(' ', $warnings)]);
        }

        if ($lead->account_id && PurchaseOrder::where('account_id', $lead->account_id)->where('po_number', $data['po_number'])->exists()) {
            throw ValidationException::withMessages(['po_number' => 'PO number '.$data['po_number'].' is already recorded for this customer.']);
        }

        $po = DB::transaction(function () use ($lead, $data, $file, $quote, $warnings) {
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'pdf');
            $path = $file->storeAs('crm/po/'.$lead->reference, Str::slug($data['po_number']).'-'.Str::random(6).'.'.$ext, config('crm.disk'));

            $po = PurchaseOrder::create([
                'lead_id' => $lead->id,
                'quote_id' => $quote->id,
                'account_id' => $lead->account_id,
                'po_number' => $data['po_number'],
                'po_date' => $data['po_date'],
                'po_value' => $data['po_value'],
                'quote_value' => $quote->grand_total,
                'variance' => round((float) $data['po_value'] - (float) $quote->grand_total, 2),
                'variance_note' => $warnings ? $data['variance_note'] : ($data['variance_note'] ?? null),
                'file_path' => $path,
                'file_name' => Str::limit($file->getClientOriginalName(), 190, ''),
                'billing_gstin' => India::normalizeGstin($data['billing_gstin'] ?? null),
                'shipping_address' => $data['shipping_address'] ?? null,
                'distributor_id' => $lead->distributor_id,
                'assigned_user_id' => $lead->assigned_user_id,
                'territory_state_id' => $lead->territory_state_id,
            ]);

            // Lock the quote as Accepted and make it the active version.
            $lead->quotes()->whereKeyNot($quote->id)->update(['is_active' => false]);
            $quote->forceFill(['status' => 'accepted', 'is_active' => true])->save();

            if ($lead->account && $lead->account->status !== 'active_customer') {
                $lead->account->update(['status' => 'active_customer']);
            }

            if ($warnings) {
                AuditLog::record('po.variance_justified', $po, [], ['warnings' => $warnings], $data['variance_note']);
            }

            return $po;
        });

        $this->stages->transition($lead->refresh(), Pipeline::WON, ['remarks' => 'PO '.$po->po_number.' received ('.India::money($po->po_value).')'], $user, viaAction: true);
        $lead->forceFill(['estimated_value' => $po->po_value])->save();

        LeadActivity::create([
            'lead_id' => $lead->id, 'type' => 'po',
            'outcome' => 'PO '.$po->po_number.' uploaded — '.India::money($po->po_value),
            'body' => $po->variance_note,
            'meta' => ['purchase_order_id' => $po->id],
        ]);

        $this->mailer->send(
            $lead, 'order_confirmation', CrmSetting::current()->alertEmails(),
            'Order won: '.($lead->company_name ?: $lead->contact_name).' — PO '.$po->po_number,
            view('emails.crm.order-confirmation', ['lead' => $lead, 'po' => $po, 'quote' => $quote->fresh()])->render(),
        );

        return $po;
    }
}
