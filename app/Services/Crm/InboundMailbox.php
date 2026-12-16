<?php

namespace App\Services\Crm;

use App\Models\CrmSetting;
use Webklex\PHPIMAP\Client;
use Webklex\PHPIMAP\ClientManager;

/**
 * FR-7.2 inbound sync: reads unseen mail from the shared CRM mailbox over IMAP, hands each
 * message to the matcher, then marks it seen. Used by the 5-minute schedule (crm:fetch-mail)
 * and by the Test / Fetch now buttons on the Email Configuration page.
 */
class InboundMailbox
{
    public function __construct(private InboundMailProcessor $processor) {}

    /** @param  array<string, mixed>|null  $config  defaults to the saved settings */
    public function connect(?array $config = null): Client
    {
        $config ??= CrmSetting::current()->inboundMailbox();
        if ($config === null) {
            throw new \RuntimeException('Inbound email sync is not set up. Add the mailbox details and tick "Sync this mailbox".');
        }

        $client = (new ClientManager)->make([
            'host' => $config['host'],
            'port' => (int) $config['port'],
            'encryption' => $config['encryption'] ?: false,
            'validate_cert' => true,
            'username' => $config['username'],
            'password' => $config['password'],
            'protocol' => 'imap',
            'timeout' => 20,
        ]);
        $client->connect();

        return $client;
    }

    /**
     * Sign in and open the folder without importing anything.
     *
     * @param  array<string, mixed>|null  $config
     * @return array{folder: string, unseen: int}
     */
    public function test(?array $config = null): array
    {
        $config ??= CrmSetting::current()->inboundMailbox();
        $client = $this->connect($config);
        try {
            $folder = $client->getFolderByPath($config['folder'] ?: 'INBOX');
            if (! $folder) {
                throw new \RuntimeException('Signed in, but the folder "'.$config['folder'].'" does not exist in this mailbox.');
            }

            return ['folder' => $folder->path, 'unseen' => $folder->messages()->unseen()->count()];
        } finally {
            $client->disconnect();
        }
    }

    /**
     * Import unseen messages and record the result on the settings row.
     *
     * @return array{stored: int, matched: int, failed: int}
     */
    public function fetch(int $limit = 100): array
    {
        $settings = CrmSetting::current();
        $config = $settings->inboundMailbox();
        if ($config === null) {
            return ['stored' => 0, 'matched' => 0, 'failed' => 0];
        }

        try {
            $client = $this->connect($config);
            $folder = $client->getFolderByPath($config['folder'] ?: 'INBOX');
            if (! $folder) {
                throw new \RuntimeException('Folder "'.$config['folder'].'" not found in the mailbox.');
            }
            $messages = $folder->messages()->unseen()->limit($limit)->get();
        } catch (\Throwable $e) {
            $settings->recordInboundRun('error', 'Could not read the mailbox: '.$e->getMessage());
            throw $e;
        }

        $stored = $matched = $failed = 0;
        foreach ($messages as $message) {
            try {
                $email = $this->processor->process($this->toArray($message));
                if ($email) {
                    $stored++;
                    $matched += $email->lead_id ? 1 : 0;
                }
                $message->setFlag('Seen');
            } catch (\Throwable $e) {
                report($e);
                $failed++;
            }
        }
        $client->disconnect();

        $unmatched = $stored - $matched;
        $settings->recordInboundRun($failed ? 'error' : 'ok', "Imported {$stored} new email(s): {$matched} matched to leads, {$unmatched} to Unmatched Email"
            .($failed ? ", {$failed} could not be read (see the log)" : '').'.');

        return ['stored' => $stored, 'matched' => $matched, 'failed' => $failed];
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
