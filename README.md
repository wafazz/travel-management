# Travel Management System

A dynamic **multi-layer agent (MLM-shaped) travel platform** built on Laravel 12. Agents sell
travel packages (Umrah, flights, hotels, tours), recruit sub-agents into a referral tree, and earn
cascade commission across a number of layers that **the admin controls as data — not code**.

> **Core idea:** the number of commission levels and the recruitment depth cap are both admin
> settings. Adding a commission level row makes the cascade pay one layer deeper — no deploy needed.

---

## Features

- **Dynamic layer engine** — two independent admin knobs:
  - `agent_max_depth` — how deep recruitment can go (enforced at registration)
  - `commission_levels[]` — a CRUD grid whose **row count = how many upline layers earn commission**
- **Closure-table hierarchy** (`agent_tree`) — walks an agent's entire upline chain in one query, so
  an N-layer cascade needs no recursion.
- **Commission engine** — pure `calculate()` + idempotent `commit()` (UNIQUE on `booking_id` blocks
  double-pay on duplicate payment callbacks). Historical runs are frozen snapshots (level + percent
  stored on each split row).
- **Default-deny payouts** — commission runs land `pending`; HQ must explicitly `promote()` them
  (KPDN legal gate). Refunds write negative reversal splits.
- **Append-only wallet ledger** — every row snapshots `balance_after` / `pending_after`. Pending
  balances mature to available after `hold_days` via a scheduled command.
- **Booking engine** with a guarded state machine and PDF receipts (dompdf).
- **Payments** — manual bank transfer (proof upload + verify) and pluggable online gateway stubs
  (ToyyibPay / Bayarcash).
- **KYC** workflow, **withdrawals** approval queue, **agent tree** visualisation, and per-agent
  analytics dashboards.
- **Security** — role/permission gating (spatie/laravel-permission), TOTP **2FA**, rate-limited auth.

See [`FLOW.md`](FLOW.md) for the full end-to-end design and invariants.

---

## Tech Stack

| Layer | Choice |
|---|---|
| Framework | Laravel 12 · PHP 8.2+ (built on 8.4) |
| UI | Blade + AdminLTE 3 · Bootstrap 5 |
| Database | MySQL 8 / MariaDB (local XAMPP on **:3307**) |
| Auth/RBAC | spatie/laravel-permission · pragmarx/google2fa (2FA) |
| PDFs | barryvdh/laravel-dompdf |
| QR codes | simplesoftwareio/simple-qrcode |
| Assets | Vite + Tailwind v4 |

---

## Roles

| Role | Powers |
|---|---|
| **Super Admin (HQ)** | Sets layer count & commission %, approves agents/withdrawals, sees whole tree |
| **Admin / Staff** | Manage bookings, packages, KYC, support (scoped permissions) |
| **Agent** | Sells packages, recruits sub-agents (to allowed depth), earns cascade commission |
| **Customer** | Buys packages via an agent's referral link |

An agent's "layer" is just its depth in the recruitment tree — depth is computed, never stored as a role.

---

## Getting Started

**Requirements:** PHP 8.2+, Composer, MySQL 8 / MariaDB, Node.js (for building assets).

```bash
# 1. Install dependencies
composer install
npm install

# 2. Environment
cp .env.example .env
php artisan key:generate

# 3. Configure the database in .env (local XAMPP example)
#   DB_CONNECTION=mysql
#   DB_HOST=127.0.0.1
#   DB_PORT=3307
#   DB_DATABASE=travel_mgmt
#   DB_USERNAME=root
#   DB_PASSWORD=

# 4. Migrate + seed
php artisan migrate
php artisan db:seed --class=RolesAndSettingsSeeder   # roles, permissions, settings, commission levels, super admin
php artisan db:seed --class=DemoSeeder               # OPTIONAL sample agents + packages
php artisan storage:link

# 5. Build assets & run
npm run build
php artisan serve
```

Or run everything at once with the bundled dev script (server + queue + logs + vite):

```bash
composer dev
```

**Default super admin (change immediately):** `admin@travelms.test` / `password`

---

## Background workers (required)

Commission holds mature and notifications/jobs run through the scheduler and queue.

```bash
# Queue worker
php artisan queue:work --tries=3 --timeout=90

# Scheduler (server crontab) — runs wallet:mature daily
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

---

## Key Routes

| Area | Route |
|---|---|
| Storefront | `/packages`, `/packages/{package}`, `/checkout/{package}` |
| Payment | `/pay/{ref}`, `/pay/callback/{attempt}` (CSRF-exempt, idempotent) |
| Admin dashboard | `/admin/dashboard` |
| Commission levels (defines cascade depth) | `/admin/commission-levels` |
| Layer settings | `/admin/settings/layers` |
| Agent tree | `/admin/agents/tree` |
| Commissions (promote/reverse) | `/admin/commissions` |
| Wallet & withdrawals | `/admin/wallet`, `/admin/withdrawals` |
| Security / 2FA | `/admin/security` |

All `/admin/*` routes are behind `auth` + `2fa` + role/permission middleware.

---

## Data Model (core tables)

```
users               — all accounts (role via spatie/laravel-permission)
agents              — user_id, sponsor_id (null = top), agent_code, status, kyc_status
agent_tree          — CLOSURE TABLE: ancestor_id, descendant_id, depth  ← N-layer cascade
settings            — key/value: agent_max_depth, hold_days, orphan policy, ...
commission_levels   — level, percent, label  ← admin CRUD, row count = cascade depth
packages            — umrah / flight / hotel / tour (+ optional commission override)
bookings            — customer, agent_id (seller), package_id, amount, status
commission_runs     — booking_id (UNIQUE), status(pending/promoted/reversed), total
commission_splits   — run_id, agent_id, level, percent, amount  ← one row per paid layer
wallet_transactions — append-only ledger with balance_after / pending_after
withdrawals         — agent_id, amount, status, bank details
```

---

## Testing

```bash
composer test          # or: php artisan test
```

---

## Invariants (do not violate)

- `agent_tree` is the **only** source of upline chains — mutate only via `AgentTreeService::register()`.
- Cascade depth = `count(commission_levels)` read at calculation time; splits store their own level +
  percent so historical runs never re-derive.
- Wallet ledger is **append-only** with per-row balance snapshots.
- Commission is **default-deny** — runs land `pending`; payout requires explicit HQ `promote()`.
- The referral catch-all route `/{code}` stays **last** in the route file.

---

## ⚖️ Compliance

Multi-layer recruitment + cascade commission is MLM-shaped. In Malaysia this requires a **KPDN Direct
Sales licence** before real payouts. Keep commission runs in `pending` (do not promote) and payment
gateways in stub mode until legal clears.

See [`DEPLOY.md`](DEPLOY.md) for the full deployment recipe, `.env` checklist, and hardening steps.
