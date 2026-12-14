<?php

namespace App\Services\Crm;

use App\Models\AuditLog;
use App\Models\CrmSetting;
use App\Models\Distributor;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * FR-2P-1.4: Central Admin moves single or bulk leads between Distributors and Central Sales,
 * logging the reason and notifying both the previous and the new owners.
 */
class LeadReassignment
{
    public function __construct(private CrmMailer $mailer) {}

    /**
     * @param  Collection<int, Lead>  $leads
     */
    public function reassign(Collection $leads, ?int $userId, ?int $distributorId, string $reason, User $by): int
    {
        $newUser = $userId ? User::find($userId) : null;
        $newDistributor = $distributorId ? Distributor::find($distributorId) : null;
        $previousOwners = [];

        DB::transaction(function () use ($leads, $newUser, $newDistributor, $reason, &$previousOwners) {
            foreach ($leads as $lead) {
                $old = $lead->only(['assigned_user_id', 'distributor_id']);
                foreach ($this->ownerEmails($lead->assignedUser, $lead->distributor) as $email) {
                    $previousOwners[$email][] = $lead;
                }

                $lead->update(['assigned_user_id' => $newUser?->id, 'distributor_id' => $newDistributor?->id]);
                $lead->quotes()->whereIn('status', ['draft', 'sent'])->update(['assigned_user_id' => $newUser?->id, 'distributor_id' => $newDistributor?->id]);

                LeadActivity::create([
                    'lead_id' => $lead->id, 'type' => 'system', 'outcome' => 'Lead reassigned',
                    'body' => 'Owner: '.($newUser?->name ?? 'Central Admin').' · Distributor: '.($newDistributor?->company_name ?? 'none')."\nReason: ".$reason,
                ]);
                AuditLog::record('lead.reassigned', $lead, $old, $lead->only(['assigned_user_id', 'distributor_id']), $reason);
            }
        });

        $newOwners = $this->ownerEmails($newUser, $newDistributor);
        $target = trim(($newUser?->name ?? 'Central Admin').($newDistributor ? ' / '.$newDistributor->company_name : ''));

        foreach ($previousOwners as $email => $theirLeads) {
            if (in_array($email, $newOwners, true)) {
                continue;
            }
            $this->notify($email, 'Leads moved away from you', count($theirLeads).' lead(s) were reassigned to '.e($target).'.', $theirLeads, $reason);
        }
        foreach ($newOwners as $email) {
            $this->notify($email, 'Leads assigned to you', $leads->count().' lead(s) are now assigned to you.', $leads->all(), $reason);
        }

        return $leads->count();
    }

    /** @return array<int, string> */
    private function ownerEmails(?User $user, ?Distributor $distributor): array
    {
        $emails = array_filter([$user?->email, $distributor?->email]);
        if ($distributor) {
            $emails = array_merge($emails, $distributor->users()->where('is_active', true)->pluck('email')->all());
        }

        return array_values(array_unique(array_map('strtolower', $emails)));
    }

    /** @param array<int, Lead> $leads */
    private function notify(string $email, string $subject, string $intro, array $leads, string $reason): void
    {
        $rows = collect($leads)->map(fn (Lead $l) => '<li><a href="'.e(route('admin.crm.leads.show', $l)).'">'.e($l->reference).'</a> — '
            .e($l->company_name ?: $l->contact_name).' ('.e($l->stageLabel()).')</li>')->implode('');
        $html = '<p>'.$intro.'</p><ul>'.$rows.'</ul><p><strong>Reason:</strong> '.e($reason).'</p>';

        $this->mailer->send(null, 'internal_alert', [$email], $subject.' ('.count($leads).')', $html, [], array_filter([CrmSetting::current()->centralBcc()]));
    }
}
