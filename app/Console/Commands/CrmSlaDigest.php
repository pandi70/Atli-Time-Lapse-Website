<?php

namespace App\Console\Commands;

use App\Models\CrmSetting;
use App\Models\Lead;
use App\Services\Crm\CrmMailer;
use App\Support\Crm\India;
use App\Support\Crm\Priority;
use Illuminate\Console\Command;

/**
 * FR-5.2 daily digest to Central Admin: breached SLAs, overdue follow-ups, re-engagement
 * dates that have arrived, unread replies and failed deliveries.
 */
class CrmSlaDigest extends Command
{
    protected $signature = 'crm:sla-digest {--force : Send even when the digest is switched off}';

    protected $description = 'Email the daily CRM SLA / follow-up digest to Central Admin';

    public function handle(CrmMailer $mailer): int
    {
        $settings = CrmSetting::current();
        if (! $settings->breach_digest_enabled && ! $this->option('force')) {
            $this->info('Digest is disabled in CRM settings.');

            return self::SUCCESS;
        }

        $leads = Priority::sort(Lead::open()->with('state')->get())->filter(fn (Lead $l) => $l->priority_tier <= 5 || $l->email_failed_at);
        if ($leads->isEmpty()) {
            $this->info('Nothing needs attention today.');

            return self::SUCCESS;
        }

        $rows = $leads->map(fn (Lead $l) => '<tr>'
            .'<td style="padding:6px;border-bottom:1px solid #eee"><a href="'.e(route('admin.crm.leads.show', $l)).'">'.e($l->reference).'</a></td>'
            .'<td style="padding:6px;border-bottom:1px solid #eee">'.e($l->company_name ?: $l->contact_name).'</td>'
            .'<td style="padding:6px;border-bottom:1px solid #eee">'.e($l->stageLabel()).'</td>'
            .'<td style="padding:6px;border-bottom:1px solid #eee;color:'.($l->priority_tier === 1 ? '#dc2626' : '#1c1917').'">'
            .e(Priority::TIERS[$l->priority_tier][0]).($l->sla()->isBreached() ? ' — '.e($l->sla()->label()) : '').($l->email_failed_at ? ' · email failed' : '').'</td>'
            .'</tr>')->implode('');

        $html = '<p>'.$leads->count().' lead(s) need attention today ('.India::ist(now(), 'd M Y').'):</p>'
            .'<table cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:13px;width:100%">'
            .'<tr><th align="left" style="padding:6px">Lead</th><th align="left" style="padding:6px">Customer</th><th align="left" style="padding:6px">Stage</th><th align="left" style="padding:6px">Why</th></tr>'
            .$rows.'</table>'
            .'<p style="margin-top:16px"><a href="'.e(route('admin.crm.dashboard')).'">Open the CRM dashboard</a></p>';

        $mailer->send(null, 'digest', $settings->alertEmails(), 'CRM daily digest: '.$leads->filter(fn ($l) => $l->priority_tier === 1)->count().' SLA breach(es)', $html);
        $this->info('Digest queued for '.$leads->count().' lead(s).');

        return self::SUCCESS;
    }
}
