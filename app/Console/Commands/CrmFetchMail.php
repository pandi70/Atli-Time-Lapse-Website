<?php

namespace App\Console\Commands;

use App\Services\Crm\InboundMailProcessor;
use Illuminate\Console\Command;
use Webklex\PHPIMAP\ClientManager;

/**
 * FR-7.2 inbound sync: reads unseen mail from the shared quotes mailbox over IMAP,
 * hands each message to the matcher, then marks it seen. Scheduled every 5 minutes.
 */
class CrmFetchMail extends Command
{
    protected $signature = 'crm:fetch-mail {--limit=100 : Maximum messages per run}';

    protected $description = 'Import customer replies from the CRM mailbox (IMAP) and match them to leads';

    public function handle(InboundMailProcessor $processor): int
    {
        $config = config('crm.imap');
        if (blank($config['host'])) {
            $this->warn('CRM_IMAP_HOST is not set; inbound email sync is disabled.');

            return self::SUCCESS;
        }

        $client = (new ClientManager)->make([
            'host' => $config['host'],
            'port' => (int) $config['port'],
            'encryption' => $config['encryption'] ?: false,
            'validate_cert' => true,
            'username' => $config['username'],
            'password' => $config['password'],
            'protocol' => 'imap',
        ]);
        $client->connect();

        $folder = $client->getFolderByPath($config['folder'] ?: 'INBOX');
        $messages = $folder->messages()->unseen()->limit((int) $this->option('limit'))->get();
        $stored = $matched = 0;

        foreach ($messages as $message) {
            try {
                $email = $processor->process($this->toArray($message));
                if ($email) {
                    $stored++;
                    $matched += $email->lead_id ? 1 : 0;
                }
                $message->setFlag('Seen');
            } catch (\Throwable $e) {
                report($e);
                $this->error('Failed to import a message: '.$e->getMessage());
            }
        }

        $client->disconnect();
        $this->info("Imported {$stored} message(s), {$matched} matched to leads.");

        return self::SUCCESS;
    }

    private function toArray($message): array
    {
        $addresses = fn ($attr) => collect($attr?->all() ?? [])->map(fn ($a) => mb_strtolower($a->mail ?? ''))->filter()->values()->all();
        $from = $message->getFrom()?->first();

        $headers = [];
        foreach (preg_split("/\r?\n(?![ \t])/", (string) $message->getHeader()?->raw) as $line) {
            if (str_contains($line, ':')) {
                [$name, $value] = explode(':', $line, 2);
                $headers[strtolower(trim($name))] = trim(preg_replace('/\s+/', ' ', $value));
            }
        }

        return [
            'message_id' => (string) $message->getMessageId(),
            'in_reply_to' => (string) $message->getInReplyTo(),
            'references' => (string) $message->getReferences(),
            'from_email' => mb_strtolower($from->mail ?? ''),
            'from_name' => $from->personal ?? null,
            'to' => $addresses($message->getTo()),
            'cc' => $addresses($message->getCc()),
            'subject' => (string) $message->getSubject(),
            'text' => $message->hasTextBody() ? $message->getTextBody() : null,
            'html' => $message->hasHTMLBody() ? $message->getHTMLBody() : null,
            'headers' => $headers,
            'attachments' => $message->getAttachments()->map(fn ($a) => [
                'name' => $a->getName(), 'content' => $a->getContent(), 'mime' => $a->getMimeType(),
            ])->all(),
        ];
    }
}
