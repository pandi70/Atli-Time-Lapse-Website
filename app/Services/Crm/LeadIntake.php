<?php

namespace App\Services\Crm;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\CompanySetting;
use App\Models\Contact;
use App\Models\CrmSetting;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Product;
use App\Models\State;
use App\Support\Crm\India;
use App\Support\Crm\Pipeline;
use App\Support\Crm\Sequence;
use App\Support\Crm\Sla;
use App\Support\Crm\Territory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Single entry point that turns an enquiry into a CRM lead, used by the website form,
 * the REST API and the manual "+ New Lead" form, so all three follow the same rules.
 *
 * Input (already validated):
 *  lead_source, contact{full_name, mobile, email, designation}, company{name, gstin},
 *  location{pincode, state_id, city}, items[{product_id|sku_code, quantity, needs_solar}],
 *  project_notes, tracking, idempotency_key, quote_request_id
 */
class LeadIntake
{
    public function __construct(private CrmMailer $mailer) {}

    /**
     * @return array{lead: Lead, duplicate: bool}
     */
    public function ingest(array $data, bool $sendEmails = true): array
    {
        $mobile = India::normalizeMobile($data['contact']['mobile'] ?? null);
        $email = India::normalizeEmail($data['contact']['email'] ?? null);
        $items = $this->resolveItems($data['items'] ?? []);

        if ($existing = $this->recentDuplicate($data['idempotency_key'] ?? null, $mobile, $email, $items)) {
            return ['lead' => $existing, 'duplicate' => true];
        }

        $lead = DB::transaction(function () use ($data, $mobile, $email, $items) {
            $state = isset($data['location']['state_id']) ? State::find($data['location']['state_id']) : null;
            $gstin = India::normalizeGstin($data['company']['gstin'] ?? null);
            $companyName = trim((string) ($data['company']['name'] ?? ''));

            [$account, $contact, $possibleDuplicate, $matchNote] = $this->matchCustomer(
                $data['contact']['full_name'], $mobile, $email, $data['contact']['designation'] ?? null,
                $companyName, $gstin, $state, $data['location'] ?? [],
            );

            $distributor = Territory::distributorFor($state);
            $source = $data['lead_source'];
            $incomplete = $items->isEmpty() || ! $state || empty($data['location']['pincode']);

            $lead = Lead::create([
                'reference' => Sequence::next('RFQ'),
                'lead_source' => $source,
                'stage' => Pipeline::NEW_RFQ,
                'account_id' => $account->id,
                'contact_id' => $contact->id,
                'contact_name' => $data['contact']['full_name'],
                'mobile' => $mobile,
                'email' => $email,
                'designation' => $data['contact']['designation'] ?? null,
                'company_name' => $companyName ?: null,
                'gstin' => $gstin,
                'pincode' => $data['location']['pincode'] ?? null,
                'city' => $data['location']['city'] ?? null,
                'state_id' => $state?->id,
                'project_notes' => $data['project_notes'] ?? null,
                'tracking' => $data['tracking'] ?? null,
                'estimated_value' => $items->sum(fn ($i) => $i['quantity'] * ($i['product']?->listPrice() ?? 0)),
                'is_incomplete' => $incomplete,
                'possible_duplicate' => $possibleDuplicate,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'quote_request_id' => $data['quote_request_id'] ?? null,
                'distributor_id' => $distributor?->id,
                'assigned_user_id' => $data['assigned_user_id'] ?? null,
                'territory_state_id' => $state?->id,
                'sla_kind' => Pipeline::slaKind(Pipeline::NEW_RFQ),
                'sla_started_at' => now(),
                'stage_changed_at' => now(),
                'last_activity_at' => now(),
            ]);

            foreach ($items as $item) {
                $lead->items()->create([
                    'product_id' => $item['product']?->id,
                    'sku_code' => $item['sku_code'],
                    'quantity' => $item['quantity'],
                    'needs_solar' => $item['needs_solar'],
                ]);
            }

            LeadActivity::create([
                'lead_id' => $lead->id,
                'type' => 'system',
                'outcome' => 'Lead created ('.(Pipeline::SOURCES[$source] ?? $source).')',
                'body' => trim($matchNote.($distributor ? "\nRouted to distributor {$distributor->company_name}." : "\nRouted to Central Admin.")),
            ]);

            return $lead;
        });

        if ($sendEmails) {
            $this->sendIntakeEmails($lead->fresh(['items', 'state', 'distributor', 'account']));
        }

        return ['lead' => $lead, 'duplicate' => false];
    }

    /**
     * @return Collection<int, array{product: ?Product, sku_code: string, quantity: int, needs_solar: bool}>
     */
    private function resolveItems(array $items): Collection
    {
        return collect($items)
            ->map(function ($item) {
                $product = ! empty($item['product_id'])
                    ? Product::find($item['product_id'])
                    : (! empty($item['sku_code']) ? Product::where('sku', $item['sku_code'])->orWhere('name', $item['sku_code'])->first() : null);
                $sku = $product?->sku ?: ($product?->name ?? ($item['sku_code'] ?? null));

                return $sku ? [
                    'product' => $product,
                    'sku_code' => strtoupper((string) $sku),
                    'quantity' => max(1, (int) ($item['quantity'] ?? 1)),
                    'needs_solar' => (bool) ($item['needs_solar'] ?? false),
                ] : null;
            })
            ->filter()
            ->values();
    }

    /**
     * EC-01: same Idempotency-Key, or the same mobile/email asking for the same products
     * within the idempotency window, returns the existing lead instead of a new one.
     */
    private function recentDuplicate(?string $key, ?string $mobile, ?string $email, Collection $items): ?Lead
    {
        $since = now()->subMinutes(config('crm.idempotency_minutes', 15));

        if ($key && ($lead = Lead::where('idempotency_key', $key)->where('created_at', '>=', $since)->first())) {
            return $lead;
        }
        if (! $mobile && ! $email) {
            return null;
        }

        $signature = $items->map(fn ($i) => $i['sku_code'].':'.$i['quantity'])->sort()->implode(',');

        return Lead::with('items')
            ->where('created_at', '>=', $since)
            ->where(fn ($q) => $q->when($mobile, fn ($q) => $q->orWhere('mobile', $mobile))->when($email, fn ($q) => $q->orWhere('email', $email)))
            ->latest('id')
            ->get()
            ->first(fn (Lead $lead) => $lead->items->map(fn ($i) => $i->sku_code.':'.$i->quantity)->sort()->implode(',') === $signature);
    }

    /**
     * FR-3.2 smart de-duplication.
     *  - Contact matched by normalised mobile/email; Account by GSTIN, else company name + state.
     *  - Exact match links without overwriting verified master data.
     *  - Account matched but not the contact: new contact under the account (EC-04).
     *  - Contact matched but under a different company: new account flagged "Possible duplicate".
     *  - No match: new Unverified account + primary contact.
     *
     * @return array{0: Account, 1: Contact, 2: bool, 3: string}
     */
    private function matchCustomer(string $name, ?string $mobile, ?string $email, ?string $designation, string $companyName, ?string $gstin, ?State $state, array $location): array
    {
        $contact = null;
        if ($mobile) {
            $contact = Contact::with('account')->where('mobile', $mobile)->where('is_active', true)->first();
        }
        if (! $contact && $email) {
            $contact = Contact::with('account')->where('email', $email)->where('is_active', true)->first();
        }

        $account = null;
        if ($gstin) {
            $account = Account::where('gstin', $gstin)->first();
        }
        if (! $account && $companyName !== '') {
            $normalized = India::normalizeCompany($companyName);
            $account = $normalized !== '' ? Account::where('normalized_name', $normalized)
                ->when($state, fn ($q) => $q->where('state_id', $state->id))
                ->whereNull('merged_into_id')
                ->first() : null;
        }
        $account = $this->resolveMerged($account);
        $contactAccount = $this->resolveMerged($contact?->account);

        // Exact match: contact belongs to the matched account, or no company info to contradict it.
        if ($contact && $contactAccount && (! $account || $account->id === $contactAccount->id)
            && ($account || $companyName === '' || India::normalizeCompany($companyName) === $contactAccount->normalized_name)) {
            return [$contactAccount, $contact, false, "Matched existing contact {$contact->name} at {$contactAccount->name}."];
        }

        // Partial: account known, contact new (or contact moved company).
        if ($account) {
            $newContact = $account->contacts()->create([
                'name' => $name, 'mobile' => $mobile, 'email' => $email, 'designation' => $designation,
                'is_primary' => ! $account->contacts()->exists(),
            ]);
            $flag = (bool) $contact;
            if ($flag) {
                $account->forceFill(['possible_duplicate' => true])->save();
            }

            return [$account, $newContact, $flag, $flag
                ? "Possible duplicate — review required: this mobile/email also belongs to {$contact->name} at {$contactAccount?->name}."
                : "New contact added under existing account {$account->name}."];
        }

        // No account match: create one (Unverified).
        $account = Account::create([
            'name' => $companyName !== '' ? $companyName : $name.' (individual)',
            'gstin' => $gstin,
            'state_id' => $state?->id,
            'city' => $location['city'] ?? null,
            'pincode' => $location['pincode'] ?? null,
            'status' => 'unverified',
            'possible_duplicate' => (bool) $contact,
        ]);
        $newContact = $account->contacts()->create([
            'name' => $name, 'mobile' => $mobile, 'email' => $email, 'designation' => $designation, 'is_primary' => true,
        ]);

        return [$account, $newContact, (bool) $contact, $contact
            ? "Possible duplicate — review required: this mobile/email already belongs to {$contact->name} at {$contactAccount?->name}."
            : 'New customer account created (Unverified).'];
    }

    private function resolveMerged(?Account $account): ?Account
    {
        for ($i = 0; $account && $account->merged_into_id && $i < 5; $i++) {
            $account = Account::find($account->merged_into_id);
        }

        return $account;
    }

    /** FR-2.2: internal alert, distributor alert, customer acknowledgement. */
    public function sendIntakeEmails(Lead $lead): void
    {
        $settings = CrmSetting::current();
        $company = CompanySetting::current();
        $hours = $settings->quote_sla_hours;
        $deadline = Sla::deadline($lead->sla_started_at ?? now(), $hours, $settings);
        $data = ['lead' => $lead, 'company' => $company, 'deadline' => $deadline, 'hours' => $hours];

        $this->mailer->send(
            $lead, 'internal_alert', $settings->alertEmails(),
            'New '.$lead->sourceLabel().': '.($lead->company_name ?: $lead->contact_name),
            view('emails.crm.internal-alert', $data + ['audience' => 'internal'])->render(),
        );

        if ($lead->distributor && $lead->distributor->email) {
            $this->mailer->send(
                $lead, 'distributor_alert', [$lead->distributor->email],
                'New enquiry in your territory: '.($lead->company_name ?: $lead->contact_name),
                view('emails.crm.internal-alert', $data + ['audience' => 'distributor'])->render(),
            );
        }

        if ($lead->email) {
            // Promise = SLA window + one extra working day (FR-2.2 #3).
            $promise = Sla::addWorkingDays($deadline, 1, $settings);
            $this->mailer->send(
                $lead, 'acknowledgement', [$lead->email],
                'We have received your enquiry '.$lead->reference,
                view('emails.crm.acknowledgement', $data + ['promise' => $promise])->render(),
            );
        }

        // §5.7 optional module: WhatsApp RFQ acknowledgement (approved template).
        if (config('whatsapp.auto_rfq_ack')) {
            try {
                app(WhatsAppService::class)->sendTemplate($lead, 'rfq_ack', [
                    $lead->contact_name, $lead->reference, $company->company_name ?? config('app.name'),
                ]);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        AuditLog::record('lead.intake_emails', $lead, [], ['distributor' => $lead->distributor?->company_name]);
    }
}
