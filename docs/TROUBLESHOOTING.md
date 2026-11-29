# Troubleshooting

Each entry: **symptom → cause → fix → how to diagnose it yourself next time.**

## PHP extension missing (e.g. GD, EXIF)
- **Symptom:** errors such as `Call to undefined function imagecreatetruecolor()`, or Intervention Image saying no driver is available.
- **Cause:** the extension's DLL exists in `C:\tools\php85\ext`, but its line in `php.ini` is commented out with `;`.
- **Fix (done 20 Nov 2026):** removed the `;` from `extension=gd` and `extension=exif` in `C:\tools\php85\php.ini`. Backup: `C:\tools\php85\php.ini.backup-2026-11-20`.
- **Diagnose:** `php --ini` shows which php.ini is loaded; `php -m` lists loaded extensions. To undo, copy the backup over `php.ini`.

## `The [--dirty] option is only available when using Git` (Pint)
- **Cause:** `--dirty` asks Git which files changed, and the project is not a Git repository yet.
- **Fix:** pass the files explicitly: `vendor/bin/pint path/to/File.php`, or format everything with `vendor/bin/pint`.

## Tests refuse to run: `Refusing to run tests against database "…"`
- **Cause:** the safety guard in `tests/TestCase.php` found a database other than `eye_care_testing`. Common causes are cached config (`php artisan config:cache` was run) or a `DB_DATABASE` environment variable set in your shell.
- **Fix:** `php artisan config:clear`; check `phpunit.xml`; open a fresh terminal.

## `composer update` appears to hang on Windows
- **Cause:** downloading and extracting many archives is slow, especially with antivirus scanning `vendor/`.
- **Fix:** wait. Check progress with `composer update -v`. Don't interrupt it mid-way, or `vendor/` can be left half-updated (if that happens, run `composer install` to repair it).

## `Attempted to lazy load [relation] on model [...] but lazy loading is disabled`
- **Cause:** `Model::shouldBeStrict()` (enabled outside production in `AppServiceProvider`) refuses lazy loading on models that came from a collection, to catch N+1 query problems early.
- **Fix:** eager load: `$client->bookings()->with('user')->get()` or `$collection->load('relation')`.

## `The attribute [x] either does not exist or was not retrieved for model [...]`
- **Cause:** strict mode refuses to read an attribute that was never loaded or set, typically on a freshly created model that relies on a database default.
- **Fix:** declare the default in the model's `$attributes` array (see `User::$attributes`), or call `->refresh()`.

## Administrator sees "Set up two-factor authentication to continue"
- **Cause:** by design, administrators must have confirmed 2FA (`EnsureTwoFactorEnabled`). Disabling it, or force-replacing a confirmed secret, is refused with 403.
- **Fix:** complete setup at `/admin/security`. If an administrator loses both their device and their recovery codes, another administrator (or a developer with database access) must reset that account's `two_factor_*` columns. An admin UI for this does not exist yet.

## Where do emails go in development? / Testing the guest confirmation link

With `MAIL_MAILER=log` and `MAIL_LOG_CHANNEL=mail`, every email is written to `storage/logs/mail.log` in readable form. Open the latest entry and copy the `http://…/book/verify/…` link into the browser. A queue worker must be running (see below). If the link has expired, use **Send a new confirmation link** on the tracking page.

## Booking or other emails never appear (not even in the mail log)
- **Cause:** booking emails are queued (`QUEUE_CONNECTION=database`) and nothing is processing the queue. `php artisan serve` alone does not run a queue worker.
- **Fix:** start the app with `composer run dev` (server + queue worker + Vite), or run `php artisan queue:work` in a second terminal. Check `php artisan queue:failed` for failed jobs.

## "We could not confirm that this request was sent by a person"
- **Cause:** the Turnstile check failed: the widget was not completed, the keys are wrong, or Cloudflare could not be reached (the check fails closed).
- **Fix:** locally, leave `TURNSTILE_SITE_KEY`/`TURNSTILE_SECRET_KEY` empty to use Cloudflare's test keys, or set `TURNSTILE_ENABLED=false`. In production, use the keys from the Cloudflare dashboard for the site's domain.

## `cURL error 60: SSL certificate problem: unable to get local issuer certificate`
- **Cause:** PHP on Windows had no list of trusted certificate authorities, so every HTTPS/TLS connection from the app failed (Turnstile check, and later SMTP email). Found 22 Nov 2026.
- **Fix (applied 22 Nov 2026):** downloaded Mozilla's CA bundle from https://curl.se/ca/cacert.pem (checksum verified against `cacert.pem.sha256`) to `C:\tools\php85\extras\ssl\cacert.pem` and set `curl.cainfo` and `openssl.cafile` to it in `C:\tools\php85\php.ini`. Backup: `C:\tools\php85\php.ini.backup-2026-11-22`. Restart any running `php artisan serve` / `composer run dev` after changing php.ini.
- **Production:** Linux servers ship a CA bundle; nothing to do. Refresh the local bundle occasionally (Mozilla updates it a few times a year).

## Reminder emails are not sent
- **Cause:** reminders are sent by the scheduler (`bookings:send-reminders`, hourly), which must be running, plus the queue worker for delivery.
- **Fix:** locally run `php artisan schedule:work` alongside `composer run dev`, or trigger once with `php artisan bookings:send-reminders`. In production add one cron entry: `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1`.

## Accept/decline link says 403 "Invalid signature"
- **Cause:** the link was altered (often cut off when copied from an email) or has expired (14 days, `eyecare.booking.alternative_response_days`).
- **Fix:** open the full link, or look up the request on "Track a request", which generates a fresh link while the proposal is still waiting for an answer.

## Photographs stay "Processing…" in the gallery

Photographs are prepared by a queued job. Make sure a queue worker is running (`composer run dev` starts one; in production run `php artisan queue:work` under a process manager). If processing failed, the photograph shows "Processing failed" with the reason and a "Try processing again" button. After changing code or settings that affect jobs, restart the worker with `php artisan queue:restart`.

## Gallery images show as broken links

The public disk must be linked into `public/`: run `php artisan storage:link` once per environment. `APP_URL` must match the address used in the browser.

## Large photographs fail to upload, or the upload page reloads with no message

PHP's own limits apply before Laravel sees the request. For batch uploads of 20 MB photographs, `php.ini` needs at least `upload_max_filesize = 20M`, `post_max_size = 200M` (or more for bigger batches), `max_file_uploads = 50` and `memory_limit = 512M` (image processing). The development machine uses these values; **production needs the same**. Keep `GALLERY_MAX_UPLOAD_KB` and `GALLERY_MAX_BATCH` in `.env` within those limits.

## A changed setting does not show up

Settings are cached. Saving the settings page clears the cache; after editing the `settings` table directly, run `php artisan cache:clear`. Long-running queue workers re-read settings before each job.
