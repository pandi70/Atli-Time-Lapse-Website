# Deploying to Hostinger (seelayampatti.online)

This project is a Laravel 13 app with a custom (non-Filament) admin panel at `/admin`. These notes are
specific to this codebase — SQLite locally, MySQL recommended for production, Vite-built
assets, `storage:link` required for product/logo images, and mail settings that are now
editable from `/admin/email-settings` instead of `.env`.

## 1. In Hostinger hPanel, before uploading anything

- **PHP version**: set to PHP 8.2 or newer (Websites → your domain → PHP Configuration).
- **SSH access**: enable it (Advanced → SSH Access) if your plan includes it. Most
  Hostinger Business/Premium shared plans do. This lets you run `artisan` commands and
  `composer install` directly on the server instead of guessing blind.
- **MySQL database**: create one (Databases → MySQL Databases). Note the database name,
  username, password, and host (usually `localhost` on Hostinger).
- **Document root**: check whether you can point the domain's document root at a
  subfolder (Websites → Manage → Advanced → change document root to
  `domains/seelayampatti.online/public_html/atlitimelapse/public`). This is the secure
  option — only `public/` is web-accessible, everything else (`app/`, `.env`, `vendor/`)
  sits outside the web root. If your plan doesn't allow changing the document root, see
  the fallback in step 5.

## 2. Prepare the project locally

```bash
composer install --no-dev --optimize-autoloader
npm run build
```

`vendor/` and `public/build/` need to physically exist in the upload — they're
gitignored, which is correct for source control, but the server needs the real files
since Hostinger shared hosting doesn't reliably have Node/npm available to build assets
itself, and running `composer install` there depends on your plan having enough memory.

## 3. Get the files onto the server

Simplest path for shared hosting: zip the whole project folder locally (it will include
`vendor/` and `public/build/` since you just built them) and upload/extract it via
Hostinger's File Manager, into a folder **outside** `public_html` if your document root
supports it (e.g. `domains/seelayampatti.online/atlitimelapse/`), otherwise directly into
`public_html`.

Skip these before zipping: `.git`, `node_modules`, `storage/logs/*.log`,
`storage/framework/sessions/*`, `storage/framework/cache/*`, `storage/framework/views/*`,
and your local `.env` (you'll create a fresh one on the server — see step 4).

## 4. Create `.env` on the server

Copy `.env.example`, then set at minimum:

```env
APP_NAME="Vantage Timelapse"
APP_ENV=production
APP_KEY=                      # leave blank, generate in step 5
APP_DEBUG=false
APP_URL=https://seelayampatti.online

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=your_hostinger_db_name
DB_USERNAME=your_hostinger_db_user
DB_PASSWORD=your_hostinger_db_password

SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=database

# Leave MAIL_* on the "log" default below — once the site is live, log into
# /admin/email-settings and configure SMTP there instead. That page writes to the
# database and overrides these values at runtime, so you don't need to edit .env for mail.
MAIL_MAILER=log
MAIL_FROM_ADDRESS="hello@seelayampatti.online"
MAIL_FROM_NAME="${APP_NAME}"
```

Never commit this `.env` anywhere — it's already gitignored.

## 5. Run these via SSH, from the project root on the server

```bash
php artisan key:generate --force
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

If you want the sample product catalog seeded (or your own real products via the admin
panel instead — your call):

```bash
php artisan db:seed --force
```

**If your plan has no SSH access**, `storage:link` is the blocker — it creates an OS
symlink that File Manager can't. Ask Hostinger support to enable SSH on your plan, or
switch `FILESYSTEM_DISK` to a setup that doesn't need the symlink (more involved — SSH is
the easier fix if at all possible).

## 6. If you can't change the document root (no `public/` subfolder support)

Move everything from `public/` into `public_html/` directly, then edit
`public_html/index.php` so the two `require` lines point up one extra level:

```php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
```

becomes (since `public_html` now *is* where `index.php` lives, one level up from where
`vendor/` and `bootstrap/` actually sit):

```php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
```

adjusted to match wherever you actually placed `app/`, `vendor/`, etc. relative to
`public_html`. This works but is less secure than a real document-root change, since
`.env` and `app/` end up reachable by path if `.htaccess` protection ever lapses — prefer
step 1's document-root option if your plan allows it at all.

## 7. File permissions

```bash
chmod -R 755 storage bootstrap/cache
```

## 8. SSL

Enable the free SSL certificate for the domain in hPanel (SSL → Install), then confirm
`APP_URL` in `.env` uses `https://`.

## 9. Test before calling it done

- `https://seelayampatti.online/` — homepage loads, images/logo show (confirms
  `storage:link` worked)
- `/products`, `/contact`, `/request-quote`, `/become-a-partner` — all load and submit
  correctly
- `/admin/login` — log in, then set up `/admin/email-settings` with real SMTP
  credentials and use "Send test email" to confirm mail actually delivers
- `/admin/company-settings` — upload your real logo/favicon
- Submit the contact form for real and confirm the email arrives once SMTP is configured

## Notes specific to this project

- Product images are currently auto-generated placeholder SVGs — replace them via each
  product's **Image** / **Gallery images** fields in `/admin/products` once you have real
  photos.
- The seeded admin login (`admin@example.com` / `password`) must be changed immediately
  after first login — update it via Tinker or a dedicated admin-user creation command
  before this goes fully live.
