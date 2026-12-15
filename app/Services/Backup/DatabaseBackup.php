<?php

namespace App\Services\Backup;

use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Daily encrypted database backups (SRS §6 "Backup & Private Storage").
 *
 * A plain-PHP dump (no mysqldump/exec needed, so it runs on shared hosting) is gzipped and
 * encrypted with AES-256-CBC + HMAC in 1 MB pieces, one base64 line per piece, so large
 * databases never have to fit in memory. File format: "ATLI-BACKUP-1\n" then the lines.
 */
class DatabaseBackup
{
    public const HEADER = 'ATLI-BACKUP-1';

    private const CHUNK = 1048576;

    /** @return array{path: string, bytes: int, tables: int, pruned: int} */
    public function run(): array
    {
        $sql = tempnam(sys_get_temp_dir(), 'atli-sql');
        $gz = $sql.'.gz';
        $enc = $sql.'.enc';

        try {
            $tables = $this->dump($sql);
            $this->gzip($sql, $gz);
            $this->encryptFile($gz, $enc);

            $name = trim((string) config('crm.backup.path'), '/').'/db-'.now('Asia/Kolkata')->format('Y-m-d-His').'.sql.gz.enc';
            $in = fopen($enc, 'rb');
            Storage::disk(config('crm.backup.disk'))->writeStream($name, $in);
            if (is_resource($in)) {
                fclose($in);
            }

            return ['path' => $name, 'bytes' => filesize($enc), 'tables' => $tables, 'pruned' => $this->prune()];
        } finally {
            foreach ([$sql, $gz, $enc] as $f) {
                if (is_file($f)) {
                    @unlink($f);
                }
            }
        }
    }

    /** Decrypts a backup file to plain SQL (for restore). */
    public function decryptToSql(string $encryptedFile, string $sqlFile): void
    {
        $gz = $sqlFile.'.gz.tmp';
        $in = fopen($encryptedFile, 'rb');
        if (! $in || rtrim((string) fgets($in)) !== self::HEADER) {
            throw new RuntimeException('Not an ATLI backup file.');
        }
        $out = fopen($gz, 'wb');
        $crypt = $this->encrypter();
        while (($line = fgets($in)) !== false) {
            if (trim($line) !== '') {
                fwrite($out, $crypt->decryptString(trim($line)));
            }
        }
        fclose($in);
        fclose($out);

        $zin = gzopen($gz, 'rb');
        $sout = fopen($sqlFile, 'wb');
        while (! gzeof($zin)) {
            fwrite($sout, gzread($zin, self::CHUNK));
        }
        gzclose($zin);
        fclose($sout);
        @unlink($gz);
    }

    private function dump(string $file): int
    {
        $conn = DB::connection();
        $driver = $conn->getDriverName();
        $pdo = $conn->getPdo();
        $out = fopen($file, 'wb');
        fwrite($out, '-- '.config('app.name').' database backup, '.now('Asia/Kolkata')->toDateTimeString()." IST\n");

        if ($driver === 'sqlite') {
            $tables = collect($conn->select("SELECT name, sql FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'"));
            fwrite($out, "PRAGMA foreign_keys = OFF;\n");
            foreach ($tables as $t) {
                fwrite($out, "\nDROP TABLE IF EXISTS \"{$t->name}\";\n{$t->sql};\n");
                $this->rows($pdo, $out, $t->name, '"');
            }
            fwrite($out, "PRAGMA foreign_keys = ON;\n");
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            $tables = collect($conn->select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"))->map(fn ($r) => array_values((array) $r)[0]);
            fwrite($out, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n");
            foreach ($tables as $name) {
                $create = array_values((array) $conn->selectOne("SHOW CREATE TABLE `{$name}`"))[1];
                fwrite($out, "\nDROP TABLE IF EXISTS `{$name}`;\n{$create};\n");
                $this->rows($pdo, $out, $name, '`');
            }
            fwrite($out, "\nSET FOREIGN_KEY_CHECKS = 1;\n");
        } else {
            fclose($out);
            throw new RuntimeException("Backups support MySQL/MariaDB and SQLite, not {$driver}.");
        }
        fclose($out);

        return $tables->count();
    }

    private function rows(\PDO $pdo, $out, string $table, string $q): void
    {
        $stmt = $pdo->query("SELECT * FROM {$q}{$table}{$q}");
        $batch = [];
        $columns = null;
        while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            $columns ??= implode(', ', array_map(fn ($c) => $q.$c.$q, array_keys($row)));
            $batch[] = '('.implode(', ', array_map(fn ($v) => $v === null ? 'NULL' : (is_int($v) || is_float($v) ? (string) $v : $pdo->quote((string) $v)), $row)).')';
            if (count($batch) === 200) {
                fwrite($out, "INSERT INTO {$q}{$table}{$q} ({$columns}) VALUES\n".implode(",\n", $batch).";\n");
                $batch = [];
            }
        }
        if ($batch) {
            fwrite($out, "INSERT INTO {$q}{$table}{$q} ({$columns}) VALUES\n".implode(",\n", $batch).";\n");
        }
        $stmt->closeCursor();
    }

    private function gzip(string $from, string $to): void
    {
        $in = fopen($from, 'rb');
        $out = gzopen($to, 'wb6');
        while (! feof($in)) {
            gzwrite($out, fread($in, self::CHUNK));
        }
        fclose($in);
        gzclose($out);
    }

    private function encryptFile(string $from, string $to): void
    {
        $crypt = $this->encrypter();
        $in = fopen($from, 'rb');
        $out = fopen($to, 'wb');
        fwrite($out, self::HEADER."\n");
        while (! feof($in)) {
            $chunk = fread($in, self::CHUNK);
            if ($chunk !== '' && $chunk !== false) {
                fwrite($out, $crypt->encryptString($chunk)."\n");
            }
        }
        fclose($in);
        fclose($out);
    }

    private function prune(): int
    {
        $keep = (int) config('crm.backup.keep_days');
        if ($keep < 1) {
            return 0;
        }
        $disk = Storage::disk(config('crm.backup.disk'));
        $cutoff = now()->subDays($keep)->getTimestamp();
        $pruned = 0;
        foreach ($disk->files(trim((string) config('crm.backup.path'), '/')) as $file) {
            if (str_ends_with($file, '.sql.gz.enc') && $disk->lastModified($file) < $cutoff) {
                $disk->delete($file);
                $pruned++;
            }
        }

        return $pruned;
    }

    private function encrypter(): Encrypter
    {
        $key = (string) (config('crm.backup.key') ?: config('app.key'));
        if (Str::startsWith($key, 'base64:')) {
            $key = base64_decode(substr($key, 7));
        }
        if (strlen($key) !== 32) {
            throw new RuntimeException('CRM_BACKUP_KEY (or APP_KEY) must be a 32-byte key, e.g. "base64:" + 44 characters.');
        }

        return new Encrypter($key, 'aes-256-cbc');
    }
}
