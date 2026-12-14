<?php

namespace App\Support\Crm;

use App\Models\CrmSetting;
use App\Models\Holiday;
use App\Models\Lead;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * SLA state of a lead at a moment in time (FR-5, EC-13).
 *
 * status: none | ok | warning | breached | paused
 */
class Sla
{
    public function __construct(
        public readonly ?string $kind,
        public readonly string $status,
        public readonly int $elapsedMinutes = 0,
        public readonly int $limitMinutes = 0,
        public readonly ?string $note = null,
    ) {}

    public static function none(?string $note = null): self
    {
        return new self(null, 'none', note: $note);
    }

    public static function for(Lead $lead, ?CarbonInterface $now = null): self
    {
        $now = $now ? Carbon::instance($now) : Carbon::now();
        $settings = CrmSetting::current();

        if ($lead->stage === Pipeline::JUNK || $lead->stage === Pipeline::LOST || $lead->stage === Pipeline::WON) {
            return self::none();
        }

        // On Hold: clock paused until the re-engagement date, then flags red (SRS §3.1 stage 8).
        if ($lead->stage === Pipeline::ON_HOLD) {
            if ($lead->re_engagement_date && $lead->re_engagement_date->copy()->startOfDay()->lte($now)) {
                $overdue = (int) $lead->re_engagement_date->copy()->startOfDay()->diffInMinutes($now);

                return new self('re_engagement', 'breached', $overdue, 0, 'Re-engagement due');
            }

            return new self('re_engagement', 'paused', note: 'Paused until '.($lead->re_engagement_date?->format('d M Y') ?? 'a re-engagement date'));
        }

        $hours = $settings->slaHoursFor($lead->sla_kind);
        if (! $lead->sla_kind || ! $hours || ! $lead->sla_started_at) {
            return self::none();
        }

        $until = $lead->sla_paused_at ?? $now;
        $elapsed = max(0, self::workingMinutes($lead->sla_started_at, $until, $settings) - (int) $lead->sla_paused_minutes);
        $limit = $hours * 60;
        $pct = $limit > 0 ? $elapsed / $limit * 100 : 0;

        if ($lead->sla_paused_at) {
            return new self($lead->sla_kind, 'paused', $elapsed, $limit, 'Paused: awaiting customer info');
        }

        $status = match (true) {
            $pct >= $settings->breach_pct => 'breached',
            $pct >= $settings->warning_pct => 'warning',
            default => 'ok',
        };

        return new self($lead->sla_kind, $status, $elapsed, $limit);
    }

    /**
     * Minutes between two instants that count toward the SLA: every minute in calendar
     * mode, or only working hours on working days (IST, excluding holidays) in business mode.
     */
    public static function workingMinutes(CarbonInterface $from, CarbonInterface $to, ?CrmSetting $settings = null): int
    {
        $settings ??= CrmSetting::current();
        if ($to->lte($from)) {
            return 0;
        }
        if ($settings->sla_mode === 'calendar') {
            return (int) $from->diffInMinutes($to);
        }

        $tz = config('crm.display_timezone');
        $from = Carbon::instance($from)->setTimezone($tz);
        $to = Carbon::instance($to)->setTimezone($tz);
        $workDays = $settings->work_days ?: [1, 2, 3, 4, 5, 6];
        $holidays = Holiday::dateSet();
        [$sh, $sm] = array_map('intval', explode(':', $settings->work_start ?: '09:30'));
        [$eh, $em] = array_map('intval', explode(':', $settings->work_end ?: '18:30'));

        $total = 0;
        $day = $from->copy()->startOfDay();
        for ($guard = 0; $day->lte($to) && $guard < 1000; $guard++, $day->addDay()) {
            if (! in_array($day->dayOfWeekIso, $workDays, true) || isset($holidays[$day->format('Y-m-d')])) {
                continue;
            }
            $open = $day->copy()->setTime($sh, $sm);
            $close = $day->copy()->setTime($eh, $em);
            $start = $from->gt($open) ? $from : $open;
            $end = $to->lt($close) ? $to : $close;
            if ($end->gt($start)) {
                $total += (int) $start->diffInMinutes($end);
            }
        }

        return $total;
    }

    /**
     * The instant a clock started at $from reaches $hours of SLA time (used for the
     * "respond by" deadline in emails and on the lead page).
     */
    public static function deadline(CarbonInterface $from, int $hours, ?CrmSetting $settings = null): Carbon
    {
        $settings ??= CrmSetting::current();
        if ($settings->sla_mode === 'calendar') {
            return Carbon::instance($from)->addHours($hours);
        }

        $tz = config('crm.display_timezone');
        $cursor = Carbon::instance($from)->setTimezone($tz);
        $remaining = $hours * 60;
        $workDays = $settings->work_days ?: [1, 2, 3, 4, 5, 6];
        $holidays = Holiday::dateSet();
        [$sh, $sm] = array_map('intval', explode(':', $settings->work_start ?: '09:30'));
        [$eh, $em] = array_map('intval', explode(':', $settings->work_end ?: '18:30'));

        for ($guard = 0; $guard < 1000; $guard++) {
            $open = $cursor->copy()->setTime($sh, $sm);
            $close = $cursor->copy()->setTime($eh, $em);
            if (in_array($cursor->dayOfWeekIso, $workDays, true) && ! isset($holidays[$cursor->format('Y-m-d')]) && $cursor->lt($close)) {
                $start = $cursor->gt($open) ? $cursor->copy() : $open;
                $available = (int) $start->diffInMinutes($close);
                if ($available >= $remaining) {
                    return $start->addMinutes($remaining)->utc();
                }
                $remaining -= $available;
            }
            $cursor = $cursor->copy()->addDay()->startOfDay();
        }

        return $cursor->utc();
    }

    /** Next working day after $date (for the customer acknowledgement promise). */
    public static function addWorkingDays(CarbonInterface $date, int $days, ?CrmSetting $settings = null): Carbon
    {
        $settings ??= CrmSetting::current();
        $workDays = $settings->work_days ?: [1, 2, 3, 4, 5, 6];
        $holidays = Holiday::dateSet();
        $cursor = Carbon::instance($date)->setTimezone(config('crm.display_timezone'));

        while ($days > 0) {
            $cursor->addDay();
            if (in_array($cursor->dayOfWeekIso, $workDays, true) && ! isset($holidays[$cursor->format('Y-m-d')])) {
                $days--;
            }
        }

        return $cursor;
    }

    public function percent(): float
    {
        return $this->limitMinutes > 0 ? round($this->elapsedMinutes / $this->limitMinutes * 100, 1) : 0;
    }

    public function remainingMinutes(): int
    {
        return $this->limitMinutes - $this->elapsedMinutes;
    }

    public function overdueMinutes(): int
    {
        return $this->status === 'breached' ? max(0, $this->elapsedMinutes - $this->limitMinutes) : 0;
    }

    public function isBreached(): bool
    {
        return $this->status === 'breached';
    }

    public function isWarning(): bool
    {
        return $this->status === 'warning';
    }

    public function kindLabel(): string
    {
        return match ($this->kind) {
            'quote_response' => 'Quote response',
            'follow_up' => 'Post-quote follow-up',
            'revision' => 'Revision',
            'approval' => 'Internal approval',
            're_engagement' => 'Re-engagement',
            default => 'SLA',
        };
    }

    /** "Breached by 4h 15m" / "2h 10m left" / "Paused …". */
    public function label(): string
    {
        return match ($this->status) {
            'breached' => $this->kind === 're_engagement'
                ? 'Re-engagement due'
                : 'Breached by '.India::duration($this->overdueMinutes() ?: $this->elapsedMinutes - $this->limitMinutes),
            'warning', 'ok' => India::duration($this->remainingMinutes()).' left',
            'paused' => $this->note ?? 'Paused',
            default => '—',
        };
    }

    public function badgeClass(): string
    {
        return match ($this->status) {
            'breached' => 'badge-red',
            'warning' => 'badge-yellow',
            'ok' => 'badge-green',
            default => 'badge-gray',
        };
    }
}
