# ATLI India CRM (Phase 1): Deployment and handover

For the developer or IT person who installs, runs and maintains the system.

- **Stack:** Laravel 13, PHP 8.4 or later, MySQL 8 / MariaDB 10.6 or later, Tailwind v4 + Vite.
- **PHP packages:** spatie/laravel-permission (roles), barryvdh/laravel-dompdf (quote PDFs), webklex/php-imap (reply sync).
- **Reference docs:**
  - `docs/ERD.md`: data model.
  - `docs/openapi.yaml`: integration API.
  - `docs/USER_MANUAL.md`: admin guide.

## 1. Server requirements

- PHP 8.4 or later with these extensions: `pdo_mysql`, `mbstring`, `openssl`, `gd`, `zip`, `zlib`, `fileinfo`, `intl`. Add `imap` only if you use IMAP polling.
- One cron entry, and either the queue worker run from that cron (shared hosting) or Supervisor (VPS).
- Outbound SMTP, and optionally an IMAP mailbox for customer replies.

## 2. First install

```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env && php artisan key:generate
# edit .env (section 3), then:
php artisan migrate --force          # creates CRM tables, seeds states/roles/sequences
php artisan storage:link
php artisan crm:import-pincodes /path/to/pincode-directory.csv   # optional, India Post CSV from data.gov.in
npm ci && npm run build              # or build locally and upload public/build/
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Create the first Central Admin with `php artisan tinker`:
```php
$u = App\Models\User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'Change#Me123']);
$u->assignRole('central_admin');
```

### Shared hosting (Hostinger) notes
- Default CLI PHP may be older than 8.4. Run artisan with the 8.4 binary, for example `/opt/alt/php84/usr/bin/php artisan …`.
- `vendor/` and `public/build/` are not in git. Build locally (`npm run build`) and upload `public/build/`. A missing `public/build/manifest.json` causes HTTP 500 errors.
- After every upload run `php artisan migrate --force`, then `php artisan optimize:clear`, then `php artisan config:cache`.

## 3. Environment (.env)

| Key | Purpose |
|---|---|
| `APP_URL` | Full https URL; used in emails and signed links |
| `APP_KEY` | Encryption key. **Never change it after go-live.** It decrypts 2FA secrets, and also backups when no backup key is set |
| `DB_*` | MySQL connection |
| `MAIL_*` | SMTP for quotes, acknowledgements and alerts |
| `QUEUE_CONNECTION=database` | Emails are queued; the cron worker sends them with 3 retries |
| `CRM_API_KEY`, `CRM_API_SECRET` | Website → CRM signed lead API (see `openapi.yaml`). Long random strings |
| `CRM_INBOUND_TOKEN` | Token for the inbound-email webhook (if used) |
| `CRM_IMAP_*` | Mailbox polled every 5 minutes for customer replies. Leave `CRM_IMAP_HOST` empty to disable |
| `CRM_DISK=local` | Private disk for quote PDFs, PO files and attachments. Keep it private |
| `CRM_IDLE_TIMEOUT_MINUTES` | Admin idle sign-out (default 30; 0 = off) |
| `CRM_BACKUP_KEY` | Backup encryption key, `base64:` + 32 random bytes. Generate with `php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"`. **Store a copy off the server** |
| `CRM_BACKUP_DISK`, `CRM_BACKUP_PATH`, `CRM_BACKUP_KEEP_DAYS` | Where backups go (default `storage/app/private/backups`) and how many days to keep (default 14) |

## 4. Scheduled jobs (cron)

Add **one** cron entry:
```
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```
It runs:

| Job | When | What |
|---|---|---|
| `queue:work --stop-when-empty --tries=3` | every minute | Sends queued emails (3 retries, then the lead shows a delivery-failure alert) |
| `crm:fetch-mail` | every 5 min | Pulls customer replies over IMAP and threads them to leads |
| `crm:sla-digest` | 09:00 IST daily | Emails breached and at-risk leads to the internal alert addresses |
| `crm:backup` | 02:30 IST daily | Encrypted DB backup, then deletes backups older than the keep days |

**VPS alternative.** Run the queue worker under Supervisor instead, and remove it from `routes/console.php`:
```ini
[program:atli-queue]
command=php /path/to/project/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
user=www-data
stopwaitsecs=3600
```
After each deploy run `php artisan queue:restart`.

## 5. Backups and restore

- `php artisan crm:backup` writes `backups/db-YYYY-MM-DD-HHMMSS.sql.gz.enc` to the backup disk.
  - It is a gzip-compressed SQL dump, encrypted with AES-256 and an HMAC.
  - It is written in pure PHP, so no `mysqldump` or `exec` is needed.
- **Copy backups off the server regularly**, for example by downloading them weekly or with an rclone/S3 sync of `storage/app/private/backups`. A backup on the same server does not survive losing the server.
- **Restore:**
  ```bash
  php artisan crm:backup --decrypt=storage/app/private/backups/db-2026-12-14-023000.sql.gz.enc --out=/tmp/restore.sql
  mysql -u USER -p DATABASE < /tmp/restore.sql     # replaces every table
  rm /tmp/restore.sql
  ```
  Decryption needs the same `CRM_BACKUP_KEY`, or `APP_KEY` if none was set.
- Files such as PO uploads, quote PDFs and pamphlets live in `storage/app/private` and `storage/app/public`. Back up the `storage/app` folder with your hosting's file backup.

## 6. Security summary

- Passwords are hashed with bcrypt. Sign-in is throttled to 5 attempts a minute.
- All forms use CSRF protection. The idle timeout defaults to 30 minutes. Deactivated users are signed out on their next request.
- **Optional TOTP 2FA**, set up per user in My Profile:
  - The secret and recovery codes are stored encrypted.
  - A code cannot be reused within its 30-second window.
- **If an admin loses their phone and recovery codes**, another Central Admin can clear their 2FA in tinker. Then the user sets it up again:
  ```php
  App\Models\User::where('email', 'x@y.com')->first()->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
  ```
- Role checks are enforced on every route and record (SRS §2.2). Forbidden attempts are written to the audit log.
- **Files:**
  - PO files and quote PDFs are served only through authenticated routes.
  - Pamphlet links in emails are signed URLs that expire after 30 days (`crm.pamphlet_link_days`).
- The lead API uses HMAC-SHA256 with a 5-minute timestamp window and per-IP, per-mobile and per-email rate limits.

## 7. Health checks

- `GET /up`: framework health.
- `php artisan schedule:list`: confirms the four jobs above are registered.
- `php artisan queue:failed`: emails that failed after 3 tries.
- Logs are in `storage/logs/laravel.log`. Backups log "Database backup written" or "Database backup failed".

## 8. Tests

```bash
php artisan test
```
`tests/Feature/CrmTest.php` covers intake, the API, GST, quotes, approvals and isolation. `tests/Feature/SecurityTest.php` covers 2FA, idle timeout, deactivation and backups.

`ExampleTest` is a stock Laravel test that fails on a fresh in-memory DB, because the home page needs seeded products. Ignore it.
