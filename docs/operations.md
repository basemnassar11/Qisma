# Operations guide

Qisma runs on one VPS: PHP-FPM + a web server, one SQLite file, receipts on local disk.

## Environment (`.env`)

| Variable                                                                                                | Production value                                                                                                                                                         |
| ------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `APP_ENV` / `APP_DEBUG` / `APP_URL`                                                                     | `production` / `false` / `https://your-domain`                                                                                                                           |
| `APP_KEY`                                                                                               | `php artisan key:generate` once; keep it safe (sessions and 2FA secrets depend on it)                                                                                    |
| `DB_CONNECTION` / `DB_DATABASE`                                                                         | `sqlite` / absolute path to the database file                                                                                                                            |
| `SESSION_DRIVER`, `CACHE_STORE`                                                                         | `database` (default)                                                                                                                                                     |
| `MAIL_*`                                                                                                | real SMTP credentials, see below                                                                                                                                         |
| `BACKUP_ACCESS_KEY_ID`, `BACKUP_SECRET_ACCESS_KEY`, `BACKUP_BUCKET`, `BACKUP_ENDPOINT`, `BACKUP_REGION` | S3-compatible bucket (Cloudflare R2: endpoint `https://<account>.r2.cloudflarestorage.com`, region `auto`; Backblaze B2: endpoint `https://s3.<region>.backblazeb2.com`) |

## Database: WAL mode

`config/database.php` sets the SQLite connection to `journal_mode=WAL`, `synchronous=NORMAL`, `busy_timeout=5000`. The pragma is applied on every connection, so there is nothing to run by hand. Verify with `php artisan tinker --execute="echo json_encode(DB::select('pragma journal_mode'));"` (expect `wal`). WAL creates `database.sqlite-wal` and `-shm` next to the database file: the directory, not just the file, must be writable by the PHP user. Never copy the `.sqlite` file alone for a backup; use `qisma:backup`.

## Scheduler (cron)

The nightly backup runs from Laravel's scheduler (02:00 server time). Add one cron entry for the app user:

```
* * * * * cd /var/www/qisma && php artisan schedule:run >> /dev/null 2>&1
```

## Queue

Nothing is queued: password reset mail and invitations are sent synchronously. No worker is needed. If you later queue something, run `php artisan queue:work` under systemd or supervisor.

## SMTP (password reset)

Set `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS`. Then `php artisan config:cache` and trigger "Forgot password" for a real address to confirm delivery. With `MAIL_MAILER=log` (the default) reset links only land in `storage/logs`, so nobody can recover a password.

## Backups

`php artisan qisma:backup` takes a consistent snapshot with `VACUUM INTO`, zips it as `database.sqlite` together with `receipts/` (from `storage/app/private`), uploads `qisma-YYYY-MM-DD-HHMMSS.zip` to the `backups` disk and deletes archives there older than 14 days. Run it once by hand after configuring the bucket and check the object appears. Set a lifecycle or access policy on the bucket that lets the app key write and list but, ideally, not delete anything beyond what pruning needs.

## Restore

Practise this on a copy (a second directory or machine), not on the live site.

1. Download the archive you want from the bucket (dashboard or `aws s3 cp --endpoint-url <BACKUP_ENDPOINT> s3://<bucket>/qisma-....zip .`).
2. `unzip qisma-....zip -d restore/` gives `restore/database.sqlite` and `restore/receipts/`.
3. Check it: `php -r '$p=new PDO("sqlite:restore/database.sqlite");echo $p->query("pragma integrity_check")->fetchColumn();'` must print `ok`.
4. On the target, put the app in maintenance (`php artisan down`), stop PHP-FPM, then remove any stale `database.sqlite-wal` / `database.sqlite-shm`.
5. Replace the database: `cp restore/database.sqlite <DB_DATABASE>` and fix ownership to the PHP user.
6. Replace receipts: `rm -rf storage/app/private/receipts && cp -r restore/receipts storage/app/private/receipts` and fix ownership.
7. Start PHP-FPM, `php artisan migrate --force` (no-op if the backup is current), `php artisan up`.
8. Log in, open the dashboard and a Bill with a receipt to confirm balances and files.

The restore procedure was followed by hand against a copy of the database during development (archive created, extracted, `integrity_check` returned `ok`). Repeat it on the production archive before go-live.

## Deployment checklist

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` set
- [ ] HTTPS terminates at the web server with a valid certificate; `APP_URL` uses `https://`; HTTP redirects to HTTPS
- [ ] `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`
- [ ] `php artisan migrate --force`, then `php artisan config:cache route:cache view:cache`
- [ ] SQLite WAL confirmed (`pragma journal_mode` returns `wal`)
- [ ] `storage/`, `bootstrap/cache/` and the database file's directory are writable by the PHP user; the web root is `public/` only; `.env` and `database/` are not web-served
- [ ] `php artisan storage:link` is not needed for receipts (private disk, served by an authorized route)
- [ ] Scheduler cron entry installed (`schedule:run` every minute)
- [ ] SMTP configured and a real password reset email received
- [ ] `BACKUP_*` set, `php artisan qisma:backup` run once, archive visible in the bucket
- [ ] Backup restore test completed on a copy (see Restore) using that archive
- [ ] The first admin account exists and a second admin is assigned (the last admin cannot delete their account)
