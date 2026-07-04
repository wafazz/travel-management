# Deployment Recipe — Travel Management System

Laravel 12 + Blade + AdminLTE. Local dev uses XAMPP MySQL on **:3307**.

---

## 1. Requirements
- PHP 8.2+ (built on 8.4), Composer
- MySQL 8 / MariaDB 10.4+
- Node not required (assets are published vendor files + CDN Bootstrap)
- A cron entry (scheduler) + a queue worker

## 2. First install
```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env          # then edit (see §3)
php artisan key:generate
php artisan migrate --force
php artisan db:seed --class=RolesAndSettingsSeeder   # roles, permissions, settings, commission levels, super admin
php artisan db:seed --class=DemoSeeder               # OPTIONAL sample agents + packages
php artisan storage:link
php artisan config:cache route:cache view:cache
```

## 3. .env checklist
| Key | Local (XAMPP) | Production |
|---|---|---|
| `APP_ENV` | local | **production** |
| `APP_DEBUG` | true | **false** |
| `APP_URL` | http://localhost | https://your-domain |
| `DB_HOST` | 127.0.0.1 | db host |
| `DB_PORT` | **3307** | 3306 (usually) |
| `DB_DATABASE` | travel_mgmt | travel_mgmt |
| `DB_USERNAME` / `DB_PASSWORD` | root / _(blank)_ | strong creds |
| `QUEUE_CONNECTION` | database | database (or redis) |
| `SESSION_DRIVER` | database | database |
| `MAIL_*` | log | real SMTP (SES/Postmark/Mailgun) |

Default super admin (change immediately): `admin@travelms.test` / `password`

## 4. Scheduler & queue (required)
Commission holds mature via a scheduled command; notifications/jobs run on the queue.

Cron (server crontab):
```
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```
This runs `wallet:mature` daily (pending → available after `hold_days`).

Queue worker (supervisor / systemd):
```
php artisan queue:work --tries=3 --timeout=90
```

## 5. Security checklist (Phase 10 hardening)
- [ ] `APP_DEBUG=false`, `APP_ENV=production`
- [ ] Rotate the seeded super-admin password; enable **2FA** at `/admin/security`
- [ ] HTTPS enforced (TrustProxies / force https)
- [ ] Login + 2FA verify are rate-limited (`throttle:6,1`)
- [ ] File uploads validated (image/pdf, max size) — package images, payment proofs, KYC docs
- [ ] Payment gateway callback (`pay/callback/*`) is CSRF-exempt but **idempotent** (safe on replays)
- [ ] All `/admin/*` routes behind `auth` + `2fa` + role/permission middleware
- [ ] 🔒 **Commission stays default-deny** — runs land `pending`; `promote()` requires `commission.adjust` (KPDN gate)
- [ ] Swap payment STUBS (ToyyibPay/Bayarcash) for real gateway credentials before taking live payments

## 6. Post-deploy smoke test
1. Log in as super admin → dashboard renders
2. Commission Levels → add/remove a level (cascade depth changes)
3. Register an agent via `/a/{code}` → appears in Agent Tree
4. Book a package via `/{code}/p/{slug}` → pay (stub) → booking `paid`
5. Commission run appears `pending` → promote → agent wallet credited (pending)
6. Run `php artisan wallet:mature` after hold → available → withdraw (KYC-gated)

## 7. Rollback
```bash
php artisan migrate:rollback --step=1
php artisan config:clear route:clear view:clear
```

## ⚖️ Legal gate
Multi-layer recruitment + cascade commission = MLM. In Malaysia this needs a **KPDN Direct Sales licence**
before real payouts. Keep commission runs in `pending` (do not promote) until legal clears.
