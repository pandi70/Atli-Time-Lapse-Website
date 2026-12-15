<?php

namespace App\Console\Commands;

use App\Services\Backup\DatabaseBackup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CrmBackup extends Command
{
    protected $signature = 'crm:backup
        {--decrypt= : Decrypt this backup file to plain SQL instead of taking a backup}
        {--out= : Where to write the decrypted SQL (default: next to the backup, .sql)}';

    protected $description = 'Take an encrypted, compressed database backup (runs daily), or decrypt one for restore';

    public function handle(DatabaseBackup $backup): int
    {
        if ($file = $this->option('decrypt')) {
            if (! is_file($file)) {
                $this->error("File not found: {$file}");

                return self::FAILURE;
            }
            $out = $this->option('out') ?: preg_replace('/\.sql\.gz\.enc$/', '', $file).'.sql';
            $backup->decryptToSql($file, $out);
            $this->info("Decrypted to {$out}. Restore with: mysql -u USER -p DATABASE < ".basename($out));

            return self::SUCCESS;
        }

        try {
            $result = $backup->run();
        } catch (\Throwable $e) {
            Log::error('Database backup failed: '.$e->getMessage());
            $this->error('Backup failed: '.$e->getMessage());

            return self::FAILURE;
        }

        Log::info('Database backup written', $result);
        $this->info(sprintf('Backed up %d tables to %s (%s KB). Removed %d old backup(s).',
            $result['tables'], $result['path'], number_format($result['bytes'] / 1024, 1), $result['pruned']));

        return self::SUCCESS;
    }
}
