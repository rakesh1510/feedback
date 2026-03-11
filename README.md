# Feedback MVP Secure (v8)

This PHP + MySQL app is a lightweight multi-tenant feedback system with:

- tenant accounts and staff roles (`owner`, `admin`, `editor`, `viewer`)
- CSRF protection on browser forms
- stronger session handling (`httponly`, `samesite`, strict mode, session regeneration)
- malware scanning hook for uploads via ClamAV
- audit logs, rate limiting, verified webhooks
- background queue with CLI worker

## Local Linux setup

```bash
cp .env.example .env
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS feedback_mvp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p feedback_mvp < database/schema.sql
php -S 0.0.0.0:8000 -t public
```

Open: `http://localhost:8000`

## Default flow

1. Sign up as tenant owner.
2. Create staff users under `/staff`.
3. Owners/admins/editors create forms.
4. Public users submit feedback via `/f/<slug>`.
5. Unhappy feedback creates a background queue job.
6. Process jobs with:

```bash
php bin/process_queue.php
```

### Cron example

```cron
* * * * * /usr/bin/php /path/to/app/bin/process_queue.php >> /path/to/app/storage/logs/queue_cron.log 2>&1
```

## ClamAV upload scanning

Install ClamAV on Linux if you want real scanning:

```bash
sudo apt-get update
sudo apt-get install -y clamav
```

Then in `.env`:

```dotenv
CLAMAV_ENABLED=true
CLAMAV_BINARY=clamscan
CLAMAV_EXTRA_ARGS=--no-summary
```

If scanning is enabled and a file is flagged, the upload is blocked.

## Roles

- `owner`: full tenant control, can delete staff
- `admin`: manage staff and settings, cannot delete owner
- `editor`: create forms
- `viewer`: read-only access

## Notes

- This is still a lightweight starter, not an enterprise-ready platform.
- Password reset and SMTP/provider integrations from earlier versions are not reintroduced here.
- Queue processing is file-log based in this package; replace with email/SMS handling as needed.
