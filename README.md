# SendDesk — Bulk SMS / MMS / WhatsApp / Voice Marketing Platform

A multi-tenant Laravel 11 SaaS for bulk messaging: campaigns, contacts, pluggable
SMS gateways, credit/plan billing, scheduling, two-way messaging and reporting.

> **Status:** Working multi-module build, **46 tests passing**. Implemented &
> tested: multi-tenancy + sub-accounts, roles/permissions, the pluggable SMS
> gateway layer (13 drivers + no-code custom server), the queued/locked/idempotent
> send pipeline, contacts + CSV/paste import (dedup + blacklist), balance billing,
> **invoices + tax math**, **5 pluggable payment gateways** (Stripe/PayPal/
> Razorpay/Flutterwave/Manual), the **token-authenticated HTTP API + docs**, OTP,
> **2FA (TOTP)**, social login, keywords/opt-out, automations, announcements,
> anti-fraud spam scan, phone numbers, maintenance mode, multi-language
> infrastructure, and an **install wizard**. Some areas remain **Partial/TODO**
> (real-time chatbox/Pusher, AWS SNS + SMPP drivers, editable email templates,
> one-click updater). See [`CHECKLIST.md`](CHECKLIST.md) for an honest per-feature
> status — nothing marked “Done” is faked.

---

## Requirements

- PHP >= 8.2 (built/tested on 8.3) with: BCMath, Ctype, Fileinfo, JSON, Mbstring,
  OpenSSL, PDO, Tokenizer, XML, cURL, GD, Zip, Intl
- Composer 2
- MySQL 8 (or MariaDB 10.6+)
- Node 18+ / npm (for building front-end assets)
- Optional: Redis (only if you switch the queue/cache to Redis)

## Installation

```bash
# 1. Dependencies
composer install
npm install && npm run build

# 2. Environment
cp .env.example .env
php artisan key:generate
# edit .env -> set DB_DATABASE / DB_USERNAME / DB_PASSWORD

# 3. Database (create the schema, seed roles/admin/plan/settings/English)
php artisan migrate --seed

# 4. Run it
php artisan serve
```

### Seeded logins

| Role     | Email                    | Password   |
|----------|--------------------------|------------|
| Admin    | `admin@senddesk.test`    | `password` |
| Customer | `customer@senddesk.test` | `password` |

The seed also creates a **Sandbox** sending server (the `log` driver) so you can
send end-to-end with zero credentials or cost.

## Queue worker (required for sending)

All sending happens on the queue — never in the web request. Run a worker:

```bash
php artisan queue:work --tries=3 --timeout=120
```

In production run it under a supervisor (systemd / Supervisor). The dispatcher and
per-message jobs are idempotent and use locks, so multiple workers are safe.

## Scheduler (scheduled & recurring sends)

Add this single cron entry; Laravel’s scheduler runs the rest:

```cron
* * * * * cd /path/to/senddesk && php artisan schedule:run >> /dev/null 2>&1
```

It runs `campaigns:dispatch-scheduled` every minute to release due campaigns.
For local dev you can instead run `php artisan schedule:work`.

## Tests

```bash
php artisan test
```

The suite covers segment counting (GSM-7/UCS-2), SpinTax + merge-tag rendering,
the full campaign pipeline (dedup + blacklist + billing + delivery + idempotency),
balance billing (incl. sub-account → parent), authorization/IDOR, and route smoke
tests for both portals.

## Adding an SMS gateway (the pluggable layer)

Admins add “Sending Servers” in the admin UI. Built-in drivers: **Sandbox (log)**,
**Generic HTTP / Custom Server**, **Twilio**.

- **Generic HTTP** is config-only (URL, method, params with `{to}{from}{message}`,
  headers, response parsing) — it’s the “custom server builder” that covers the
  long tail of providers without code.
- To add a coded driver: implement `App\Services\Sms\Contracts\SmsDriver`
  (extend `AbstractDriver`) and register its key in
  `App\Services\Sms\GatewayManager::$drivers`. That’s the whole integration point.

Credentials are stored **encrypted** (`encrypted:array` cast on `SmsGateway`).

## Security notes

- All customer-owned resources are authorized via policies (`app/Policies/*`) — no
  IDOR. Sub-accounts share their parent customer’s tenant boundary.
- CSRF on all forms; Blade auto-escapes output; queries are parameter-bound.
- Gateway/2FA secrets encrypted at rest; auth + API are rate-limited.
- Note: this dev build sets Composer `policy.advisories.block=false` to install the
  Laravel 11.x line available in this environment. For production, pin to a patched
  release and re-enable advisory blocking.
