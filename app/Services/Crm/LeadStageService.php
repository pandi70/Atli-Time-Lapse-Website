<?php

namespace App\Services\Crm;

use App\Models\AuditLog;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\User;
use App\Support\Crm\Pipeline;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Stage transitions and SLA clock handling (SRS §3.1, FR-5).
 */
class LeadStageService
{
    /**
     * @param  array{remarks?: ?string, re_engagement_date?: ?string, loss_reason?: ?string, loss_remarks?: ?string, po_follow_up_date?: ?string, reason?: ?string}  $input
     */
    public function transition(Lead $lead, string $to, array $input = [], ?User $user = null, bool $viaAction = false): Lead
    {
        $from = $lead->stage;
        $user ??= auth()->user();
        $canReopen = (bool) $user?->can('leads.reopen');
        $isReopen = Pipeline::isReopen($from, $to);

        if ($from === $to) {
            throw ValidationException::withMessages(['stage' => 'The lead is already in this stage.']);
        }
        if (! $viaAction) {
            if (! in_array($to, Pipeline::nextStages($from, $canReopen), true)) {
                throw ValidationException::withMessages(['stage' => 'A lead cannot move from '.Pipeline::label($from).' to '.Pipeline::label($to).'.']);
            }
            if (isset(Pipeline::ACTION_ONLY[$to])) {
                throw ValidationException::withMessages(['stage' => Pipeline::ACTION_ONLY[$to]]);
            }
            if ($to === Pipeline::QUOTE_SENT && ! $lead->activeQuote()->whereIn('status', ['sent', 'accepted'])->exists()) {
                throw ValidationException::withMessages(['stage' => 'Send a quote from the CRM first; the lead moves to Quote Sent automatically.']);
            }
        }

        $updates = ['stage' => $to, 'stage_changed_at' => now(), 'last_activity_at' => now()];
        $notes = [];

        if ($isReopen) {
            $reason = trim((string) ($input['reason'] ?? ''));
            if (mb_strlen($reason) < 5) {
                throw ValidationException::withMessages(['reason' => 'Reopening needs a reason (at least 5 characters) for the audit log.']);
            }
            $updates += ['closed_at' => null, 'won_at' => null, 'loss_reason' => null, 'loss_remarks' => null];
            $notes[] = 'Reopened: '.$reason;
            if ($from === Pipeline::WON && $lead->activeQuote?->status === 'accepted') {
                $lead->activeQuote->forceFill(['status' => 'sent'])->save();
            }
        }

        switch ($to) {
            case Pipeline::ON_HOLD:
                $date = $this->date($input['re_engagement_date'] ?? null, 're_engagement_date', 'Re-engagement date');
                if ($date->lt(Carbon::today(config('crm.display_timezone')))) {
                    throw ValidationException::withMessages(['re_engagement_date' => 'The re-engagement date cannot be in the past.']);
                }
                $updates['re_engagement_date'] = $date->toDateString();
                $notes[] = 'Re-engage on '.$date->format('d M Y');
                break;

            case Pipeline::LOST:
                $reason = $input['loss_reason'] ?? null;
                if (! isset(Pipeline::LOSS_REASONS[$reason])) {
                    throw ValidationException::withMessages(['loss_reason' => 'Choose a loss reason.']);
                }
                if (mb_strlen(trim((string) ($input['loss_remarks'] ?? ''))) < 3) {
                    throw ValidationException::withMessages(['loss_remarks' => 'Add remarks explaining why the lead was lost.']);
                }
                $updates += ['loss_reason' => $reason, 'loss_remarks' => $input['loss_remarks'] ?? null, 'closed_at' => now()];
                $notes[] = 'Loss reason: '.Pipeline::LOSS_REASONS[$reason].(filled($input['loss_remarks'] ?? null) ? ' — '.$input['loss_remarks'] : '');
                break;

            case Pipeline::JUNK:
                $updates['closed_at'] = now();
                break;

            case Pipeline::VERBAL:
                $date = $this->date($input['po_follow_up_date'] ?? null, 'po_follow_up_date', 'PO follow-up date');
                $updates['po_follow_up_date'] = $date->toDateString();
                $notes[] = 'PO follow-up on '.$date->format('d M Y');
                break;

            case Pipeline::WON:
                $updates += ['won_at' => now(), 'closed_at' => now()];
                break;
        }

        // SLA clocks: a new kind of clock (or a revision cycle, or a reopen) starts fresh.
        $kind = Pipeline::slaKind($to);
        if ($kind !== $lead->sla_kind || $to === Pipeline::NEGOTIATION || $isReopen) {
            $updates += [
                'sla_kind' => $kind,
                'sla_started_at' => $kind ? now() : null,
                'sla_paused_at' => null,
                'sla_paused_minutes' => 0,
            ];
        }
        if (Pipeline::isClosed($to)) {
            $updates['next_follow_up_at'] = null;
        }

        $lead->fill($updates)->save();
        $lead->forgetSla();

        if (filled($input['remarks'] ?? null)) {
            $notes[] = $input['remarks'];
        }

        LeadActivity::create([
            'lead_id' => $lead->id,
            'type' => 'stage_change',
            'outcome' => Pipeline::label($from).' → '.Pipeline::label($to),
            'body' => implode("\n", $notes) ?: null,
            'meta' => ['from' => $from, 'to' => $to],
        ]);

        AuditLog::record($isReopen ? 'lead.reopened' : 'lead.stage_changed', $lead, ['stage' => $from], ['stage' => $to], implode(' | ', $notes) ?: null);

        return $lead;
    }

    /** "Awaiting customer info": pause the quote-response clock (SRS §3.1 stage 2). */
    public function pauseSla(Lead $lead): void
    {
        if ($lead->sla_kind && ! $lead->sla_paused_at) {
            $lead->forceFill(['sla_paused_at' => now()])->save();
            $lead->forgetSla();
        }
    }

    public function resumeSla(Lead $lead): void
    {
        if (! $lead->sla_paused_at) {
            return;
        }

        $lead->forceFill([
            'sla_paused_minutes' => $lead->sla_paused_minutes + \App\Support\Crm\Sla::workingMinutes($lead->sla_paused_at, now()),
            'sla_paused_at' => null,
        ])->save();
        $lead->forgetSla();
    }

    private function date(?string $value, string $field, string $label): Carbon
    {
        if (blank($value)) {
            throw ValidationException::withMessages([$field => "{$label} is required for this stage."]);
        }

        try {
            return Carbon::parse($value, config('crm.display_timezone'))->startOfDay();
        } catch (\Throwable) {
            throw ValidationException::withMessages([$field => "{$label} is not a valid date."]);
        }
    }
}
