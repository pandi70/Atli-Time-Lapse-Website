<?php

namespace App\Support\Crm;

use App\Models\Lead;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Six-tier "highest priority action first" sorting for stage buckets (SRS §3.2).
 */
class Priority
{
    public const TIERS = [
        1 => ['SLA breached', 'badge-red'],
        2 => ['Unread customer reply', 'badge-purple', 'Unread reply'],
        3 => ['SLA warning', 'badge-yellow'],
        4 => ['Overdue follow-up', 'badge-red', 'Overdue'],
        5 => ['Due today', 'badge-blue'],
        6 => ['Active', 'badge-gray'],
    ];

    public static function tier(Lead $lead, ?Carbon $now = null): int
    {
        $now ??= Carbon::now();
        $sla = $lead->sla();
        $tz = config('crm.display_timezone');

        if ($sla->isBreached()) {
            return 1;
        }
        if ($lead->unread_reply_at) {
            return 2;
        }
        if ($sla->isWarning()) {
            return 3;
        }

        $followUp = self::followUpAt($lead);
        if ($followUp && $followUp->lt($now) && ! $followUp->copy()->setTimezone($tz)->isSameDay($now->copy()->setTimezone($tz))) {
            return 4;
        }
        if ($followUp && $followUp->copy()->setTimezone($tz)->isSameDay($now->copy()->setTimezone($tz))) {
            return 5;
        }

        return 6;
    }

    /** next_follow_up_at, or the PO follow-up date for leads awaiting a PO. */
    public static function followUpAt(Lead $lead): ?Carbon
    {
        if ($lead->next_follow_up_at) {
            return $lead->next_follow_up_at;
        }
        if ($lead->stage === Pipeline::VERBAL && $lead->po_follow_up_date) {
            return Carbon::parse($lead->po_follow_up_date->format('Y-m-d').' 10:00', config('crm.display_timezone'))->utc();
        }

        return null;
    }

    /**
     * @param  Collection<int, Lead>  $leads
     * @return Collection<int, Lead>
     */
    public static function sort(Collection $leads, ?Carbon $now = null): Collection
    {
        $now ??= Carbon::now();

        return $leads
            ->each(fn (Lead $lead) => $lead->setAttribute('priority_tier', self::tier($lead, $now)))
            ->sort(function (Lead $a, Lead $b) use ($now) {
                if ($a->priority_tier !== $b->priority_tier) {
                    return $a->priority_tier <=> $b->priority_tier;
                }

                return match ($a->priority_tier) {
                    // Longest breach first
                    1 => $b->sla()->elapsedMinutes - $b->sla()->limitMinutes <=> $a->sla()->elapsedMinutes - $a->sla()->limitMinutes,
                    // Oldest unread reply first
                    2 => $a->unread_reply_at <=> $b->unread_reply_at,
                    // Least time remaining first
                    3 => $a->sla()->remainingMinutes() <=> $b->sla()->remainingMinutes(),
                    // Most overdue follow-up first
                    4 => self::followUpAt($a) <=> self::followUpAt($b),
                    // Deal value desc, then oldest created
                    5 => [(float) $b->estimated_value, $a->created_at] <=> [(float) $a->estimated_value, $b->created_at],
                    // Deal value desc, then oldest last activity
                    default => [(float) $b->estimated_value, $a->last_activity_at ?? $a->created_at] <=> [(float) $a->estimated_value, $b->last_activity_at ?? $b->created_at],
                };
            })
            ->values();
    }
}
