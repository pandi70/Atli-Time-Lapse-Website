<?php

namespace App\Console\Commands;

use App\Models\CrmSetting;
use App\Services\Crm\InboundMailbox;
use Illuminate\Console\Command;

/**
 * FR-7.2 inbound sync, scheduled every 5 minutes. The mailbox is set on
 * Email Configuration → Inbound email (or CRM_IMAP_* in .env).
 */
class CrmFetchMail extends Command
{
    protected $signature = 'crm:fetch-mail {--limit=100 : Maximum messages per run}';

    protected $description = 'Import customer replies from the CRM mailbox (IMAP) and match them to leads';

    public function handle(InboundMailbox $mailbox): int
    {
        if (CrmSetting::current()->inboundMailbox() === null) {
            $this->warn('Inbound email sync is not set up (Email Configuration → Inbound email); nothing to do.');

            return self::SUCCESS;
        }

        try {
            $result = $mailbox->fetch((int) $this->option('limit'));
        } catch (\Throwable $e) {
            $this->error('Could not read the mailbox: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("Imported {$result['stored']} message(s), {$result['matched']} matched to leads"
            .($result['failed'] ? ", {$result['failed']} failed" : '').'.');

        return self::SUCCESS;
    }
}
