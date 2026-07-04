# Travel Management System — Planning.md

> **Traceable build plan.** Every task has an ID, status, and dependency. Update status inline as work lands.
> **Done marker = `[✔]`** (both on the phase header and each task). Pending = `[ ]`. In-progress = `[~]`.
> **Core feature:** Admin dynamically decides how many agent layers the commission cascade uses.
> See `FLOW.md` for the architecture rationale.

---

## 0. Stack (LOCKED)

| Layer | Choice | Notes |
|---|---|---|
| Backend | **Laravel 12** | Full server-side **PHP Blade** (no Inertia/React) |
| Templating | **Blade** + Blade Components | Partials for AdminLTE layout |
| DB | **MySQL via XAMPP** on port **3307** | `DB_HOST=127.0.0.1  DB_PORT=3307` |
| CSS Framework | **Bootstrap 5.3.x (latest)** | Loaded through AdminLTE |
| Admin Panel | **AdminLTE (Interactive template)** | Sidebar, cards, DataTables, charts |
| Auth | Laravel Breeze (Blade) or manual guards | Blade stack only |
| Permissions | `spatie/laravel-permission` | roles: super_admin, admin, agent, customer |
| Tables | **DataTables** (jQuery) | ID cols → `columnDefs:[{type:'num',targets:N}]` |
| Charts | Chart.js (AdminLTE default) | dashboard widgets |
| PDF | `barryvdh/laravel-dompdf` | receipts, statements |
| Queue | database driver (XAMPP-friendly) | commission jobs; Redis optional later |

**Env baseline**
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=travel_mgmt
DB_USERNAME=root
DB_PASSWORD=
```

---

## 1. Legend

- `[ ]` pending · `[~]` in progress · `[✔]` done
- **Dep** = must be finished first · **ID** = trace code (e.g. `P4-03`)
- 🔒 = gated task (needs decision/legal before it can go live)

---

## PHASE 0 — Foundation & Setup `[✔]`

| ID | Task | Dep | Status |
|---|---|---|---|
| P0-01 | `composer create-project laravel/laravel:^12` in project root | — | `[✔]` |
| P0-02 | Configure `.env` for XAMPP MySQL **:3307**, create `travel_mgmt` DB | P0-01 | `[✔]` |
| P0-03 | Install AdminLTE (jeroennoten/laravel-adminlte v3.16) + publish | P0-01 | `[✔]` |
| P0-04 | Bootstrap split: **AdminLTE 3 (BS4) for admin**, **BS5.3 CDN for public** layout | P0-03 | `[✔]` |
| P0-05 | Install `spatie/laravel-permission` v8, publish + migrate | P0-01 | `[✔]` |
| P0-06 | Install `barryvdh/laravel-dompdf` v3 | P0-01 | `[✔]` |
| P0-07 | Base layouts: `admin.dashboard` (adminlte::page) + `layouts/public` (BS5.3) | P0-03 | `[✔]` |
| P0-08 | Queue driver = database (`QUEUE_CONNECTION=database`, jobs table migrated) | P0-01 | `[✔]` |
| P0-09 | Git init + first commit | P0-01 | `[✔]` |

**Exit:** ✔ Laravel 12 boots on XAMPP, `/admin/dashboard` renders AdminLTE, `/` renders BS5.3, DB connects on 3307.
**Note:** AdminLTE 3 ships Bootstrap 4.6 (admin only); public-facing pages use Bootstrap 5.3 (latest). If you want BS5 *everywhere*, we'd swap admin to AdminLTE 4 assets (no mature Laravel wrapper) — flag to revisit.

---

## PHASE 1 — Auth, Roles & Agent Hierarchy `[✔]`

| ID | Task | Dep | Status |
|---|---|---|---|
| P1-01 | Hand-rolled auth (AdminLTE login/register, no Tailwind) — `AuthController` | P0-05 | `[✔]` |
| P1-02 | Seed roles: `super_admin, admin, agent, customer` + 8 permissions + super admin | P0-05 | `[✔]` |
| P1-03 | Migration `agents` (user_id, sponsor_id, agent_code, status, kyc_status) | P0-02 | `[✔]` |
| P1-04 | Migration `agent_tree` **closure table** (ancestor_id, descendant_id, depth) | P1-03 | `[✔]` |
| P1-05 | `AgentTreeService::register()` — insert closure rows on new agent | P1-04 | `[✔]` |
| P1-06 | `AgentTreeService::uplineChain($agentId, $limit)` + `depth()` — depth ASC query | P1-04 | `[✔]` |
| P1-07 | Referral registration `/a/{agent_code}` → sponsor binding | P1-03 | `[✔]` |
| P1-08 | Enforce `agent_max_depth` on recruit (`AgentRegistrationService`, block if exceeded) | P1-05, P2-02 | `[✔]` |
| P1-09 | spatie `role`/`permission` middleware aliases + admin group guard | P1-02 | `[✔]` |

**Exit:** ✔ Verified via `app:check-hierarchy` — closure tree fills (15 rows / 5-node chain), upline order correct (C→B→A), depth cap allows ==max & blocks >max. HTTP: `/login` 200, unauth `/admin` → 302 login, super-admin login → dashboard 200.
**Seeded super admin:** `admin@travelms.test` / `password`. Settings pulled forward: P2-01/P2-02 (`agent_max_depth=6`, `hold_days=30`, `orphan_commission=hq`, `kyc_required_for=withdrawal`).

---

## PHASE 2 — Dynamic Layer Settings (DIFFERENTIATOR) `[✔]`

| ID | Task | Dep | Status |
|---|---|---|---|
| P2-01 | Migration `settings` (key, value) + `Setting` model cache helper | P0-02 | `[✔]` (done in P1) |
| P2-02 | Seed `agent_max_depth`, `hold_days`, `orphan_commission`=hq | P2-01 | `[✔]` (done in P1) |
| P2-03 | Migration `commission_levels` (level, percent, label) + model + seed (L1-3) | P0-02 | `[✔]` |
| P2-04 | Admin CRUD screen **Commission Levels** (add/remove rows = cascade depth) | P2-03, P0-07 | `[✔]` |
| P2-05 | Admin **Settings → Layers** screen (depth cap, orphan policy, hold days, KYC) | P2-02, P0-07 | `[✔]` |
| P2-06 | Validation: percents 0-100, levels contiguous, deepest-only delete, sum>100% warn | P2-04 | `[✔]` |

**Exit:** ✔ Verified over HTTP — added a row via UI and cascade went **3 → 4 layers** with no code change. Both screens 200, gated by `permission:settings.manage`. Total-payout badge + >100% warning working.

---

## PHASE 3 — Product Catalog `[✔]`

| ID | Task | Dep | Status |
|---|---|---|---|
| P3-01 | Migration `packages` (type, name, slug auto, price, commission_override_pct, is_active, image) | P0-02 | `[✔]` |
| P3-02 | Type extensions: `package_umrah/flight/hotel/tour` (1:1) + `Package::details()` match() | P3-01 | `[✔]` |
| P3-03 | Admin resource CRUD + image upload + dynamic per-type fields (validated, type immutable on edit) | P3-01, P0-07 | `[✔]` |
| P3-04 | Public listing (BS5.3, type filter) + detail page (renders type details) | P3-01 | `[✔]` |
| P3-05 | Per-agent landing `/{code}/p/{slug}` (carries referring agent) | P1-07, P3-04 | `[✔]` |

**Exit:** ✔ Verified over HTTP — public `/packages` lists + filters by type, `/packages/{slug}` shows umrah details (Swissotel), `/{code}/p/{slug}` shows "viewing via agent Demo Agent", admin index+create 200. `Package::details()` polymorphic resolution confirmed (umrah→Saudia). storage:link done.
**Route order invariant:** catch-all `{code}/p/{package}` kept LAST in web.php.

---

## PHASE 4 — Booking Engine `[✔]`

| ID | Task | Dep | Status |
|---|---|---|---|
| P4-01 | Migration `bookings` (booking_ref, package_id, agent_id, customer_*, amount, status, paid_at) | P3-01 | `[✔]` |
| P4-02 | `BookingStatus` enum + `allowedNext()` allow-list (+ label/badge helpers) | P4-01 | `[✔]` |
| P4-03 | `BookingService::create()` + `transition()` single mutator (fires onPaid/onRefunded hooks — Phase 5 wires commission) | P4-02 | `[✔]` |
| P4-04 | Checkout flow (BS5.3): package → customer info → booking → confirmation, carries agent ref | P4-01, P3-04 | `[✔]` |
| P4-05 | Admin bookings DataTable + per-booking status transition dropdown + show page | P4-01, P0-07 | `[✔]` |
| P4-06 | **Partial payments** — `payments` ledger + `amount_paid`, `PartiallyPaid` status, `PaymentService::record()`, admin record-payment form + history + balance/progress | P4-03, P4-05 | `[✔]` |

**Exit:** ✔ Verified — state machine: create→pending, →paid sets `paid_at`, illegal paid→pending BLOCKED, refunded terminal. HTTP: checkout carried agent WHLPVAZY → booking BK-535ZN3TD created → confirmation → appears in admin list. Partial pay: RM1000 on RM2100 → `partially_paid` (paid_at null), overpay BLOCKED, final RM1100 → `paid` + paid_at set, pay-on-paid BLOCKED. `bookings.manage` gated.
**Updated state machine:** `pending_payment → {partially_paid, paid, cancelled}`, `partially_paid → {paid, cancelled}`. Reaching **Paid is payment-driven** (`PaymentService` when balance clears) — excluded from manual dropdowns.
**Hook point:** `BookingService::fireHooks()` — `onPaid()` fires ONCE when fully paid (Phase 5 commission), `onRefunded()` stub ready.

---

## PHASE 5 — Commission Engine (🔒 GATED) `[✔]`

| ID | Task | Dep | Status |
|---|---|---|---|
| P5-01 | Migration `commission_runs` (booking_id **UNIQUE**, base, total, status, promoted/reversed) | P4-01 | `[✔]` |
| P5-02 | Migration `commission_splits` (run_id, agent_id, beneficiary, level, percent, amount, is_reversal) | P5-01 | `[✔]` |
| P5-03 | `CommissionService::calculate()` — **pure**, `AgentTreeService::commissionChain()` × `commission_levels` (L1=seller) | P1-06, P2-03 | `[✔]` |
| P5-04 | Snapshot level+percent onto each split row (freeze history) | P5-03 | `[✔]` |
| P5-05 | Orphan handling: short upline → HQ (D7) / burn / seller per `orphan_commission` | P5-03, P2-02 | `[✔]` |
| P5-06 | `CommissionService::commit()` + `run()` — idempotent (UNIQUE booking_id, returns existing) | P5-01 | `[✔]` |
| P5-07 | `CommissionService::reverse()` — negative mirror splits on refund (nets to zero, idempotent) | P5-06 | `[✔]` |
| P5-08 | 🔒 Default-deny: runs land `pending`; `promote()` gated by `commission.adjust` + admin UI (index/show/promote) | P5-06 | `[✔]` |
| P5-09 | Feature tests: cascade, dynamic-depth, override, idempotency, reverse, orphan→HQ, promote gate, hook | P5-06 | `[✔]` |

**Exit:** ✔ **9/9 tests pass.** Wired into `BookingService::onPaid()`/`onRefunded()`. HTTP verified: demo booking fully paid → run pending base 2100 total 294 (L1 seller 168, L2+L3 orphan→HQ 84+42) → promote → promoted. Booking.paid pays exactly `count(commission_levels)` layers; snapshots frozen; double-fire safe.
**Override semantic:** `package.commission_override_pct` replaces LEVEL 1 (seller) percent only; levels 2..N use configured percents.

---

## PHASE 6 — Wallet & Withdrawal `[✔]`

| ID | Task | Dep | Status |
|---|---|---|---|
| P6-01 | Migration `wallet_transactions` (append-only, pending/available deltas + snapshots, HQ = null agent) | P1-03 | `[✔]` |
| P6-02 | `WalletService::creditRun()` → pending bucket, wired into `CommissionService::promote()` (idempotent per split) | P5-08, P6-01 | `[✔]` |
| P6-03 | `wallet:mature` command + daily schedule: pending → available after `hold_days` | P6-02, P0-08 | `[✔]` |
| P6-04 | Migration `withdrawals` + agent Wallet page (balances/ledger + KYC-gated request that reserves available) | P6-01 | `[✔]` |
| P6-05 | Admin withdrawal queue → approve / mark paid / reject-with-refund + HQ wallet display | P6-04 | `[✔]` |

**Exit:** ✔ **7/7 wallet tests pass** (18 total). promote→pending, mature→available, withdraw reserves+blocks overdraw, reject refunds, reverse-after-promote claws back, KYC gate. HTTP: HQ wallet shows RM126 orphan, seller RM168 pending, pages 200. Clawback wired into `reverse()`.

---

## PHASE 7 — Payments `[✔]`

| ID | Task | Dep | Status |
|---|---|---|---|
| P7-01 | `payment_attempts` table + manual bank upload (proof) → admin verify → confirmed payment | P4-03 | `[✔]` |
| P7-02 | ToyyibPay / Bayarcash (FPX) stub: `PaymentAttemptService::createGateway()` + sandbox stub page | P4-03 | `[✔]` |
| P7-03 | Idempotent callback → `confirm()` (no-op if non-pending) → PaymentService → fires commission | P7-02, P5-06 | `[✔]` |

**Exit:** ✔ **5/5 payment tests (23 total).** Design: `payment_attempts` (pending) → confirm → real `payments` row (keeps confirmed-money invariant). Manual upload awaits verify; gateway stub → callback. HTTP verified: checkout→pay→stub→callback→paid→commission; **duplicate callback = 1 payment** (idempotent). Callback CSRF-exempt (`pay/callback/*`) for real gateways. Partial gateway pay → partially_paid. Concurrent full attempts → 2nd fails (balance guard).

---

## PHASE 8 — Reporting & Dashboards `[✔]`

| ID | Task | Dep | Status |
|---|---|---|---|
| P8-01 | Admin dashboard: real stats (agents/bookings/sales/pending commission) + Chart.js 6-month collected bar | P4-01, P5-01 | `[✔]` |
| P8-02 | **Agent tree viewer** — recursive collapsible partial, level badges, direct counts; admin=forest, agent=own subtree | P1-04 | `[✔]` |
| P8-03 | Commission report — runs index + split drill (delivered Phase 5, reused) | P5-02 | `[✔]` |
| P8-04 | Agent self-dashboard: my sales, downline, wallet available/pending, commission earned | P6-01 | `[✔]` |
| P8-05 | PDF receipts (`bookings/{b}/receipt`) + wallet statement (`wallet/statement`) via dompdf | P6-01 | `[✔]` |
| P8-06 | Agents list + KYC approval (agents.manage gated) | P1-03 | `[✔]` |

**Exit:** ✔ Verified HTTP — admin dashboard chart+stats 200, agents list 200, tree renders, receipt+statement return real `application/pdf`. Agent login → agent dashboard, own-subtree tree, statement PDF; agent gets **403** on agents list (authz). DashboardController branches by role.

---

## PHASE 9 — Notifications & Marketing `[✔]`

| ID | Task | Dep | Status |
|---|---|---|---|
| P9-01 | DB notifications (New booking / Commission promoted / Withdrawal status) wired into services + notifications page (mark read) | P5-08 | `[✔]` |
| P9-02 | Marketing page — referral link + per-package sell links, QR (simple-qrcode SVG, inline base64), copy buttons | P1-07 | `[✔]` |
| P9-03 | KYC upload (agent) + admin review queue (approve/reject with note) + kyc doc columns | P1-03 | `[✔]` |

**Exit:** ✔ Verified — new booking notifies agent; promote fires "RM168 credited" notification; pages 200. Marketing renders QR (data:svg) + a/WHLPVAZY link. Agent KYC page shows verified; admin KYC review 200. `Paginator::useBootstrapFour()` for AdminLTE. 23 tests pass.
**Notify points:** `BookingService::create` (new booking), `WalletService::creditRun` (commission, per-agent total), withdrawal approve/paid/reject.

---

## PHASE 10 — Hardening & Deploy `[✔]`

| ID | Task | Dep | Status |
|---|---|---|---|
| P10-01 | Security pass: authz audit (0 admin routes without auth), login+2fa `throttle:6,1`, upload validation, CSRF (callback exempt+idempotent) | all | `[✔]` |
| P10-02 | `DemoSeeder` (agent chain + packages) + full-flow smoke on XAMPP | all | `[✔]` |
| P10-03 | 2FA (TOTP) — google2fa + setup/challenge/enforce middleware; opt-in, enforced once enabled | P1-02 | `[✔]` |
| P10-04 | `DEPLOY.md` — env checklist, scheduler/queue, security checklist, smoke test, KPDN gate | all | `[✔]` |

**Exit:** ✔ **27 tests pass** (4 new 2FA). Caught+fixed real bug: User 2FA columns missing from `$fillable` (would've broken enable). Audit: all `/admin/*` behind auth+2fa+role. HTTP: login/dashboard/security/2FA-setup all 200. DemoSeeder → 4 agents / 7 packages.

---

## Traceability Matrix (feature → tasks)

| Feature | Tasks |
|---|---|
| **Dynamic layer count** | P2-03, P2-04, P5-03, P5-04 |
| Recruitment depth cap | P2-02, P1-08 |
| N-layer cascade | P1-04, P1-06, P5-03, P5-05 |
| Idempotent commission | P5-01, P5-06, P7-03 |
| Wallet integrity | P6-01, P6-02, P6-03 |
| Compliance gate 🔒 | P5-08, P6-02 |

---

## Decisions Log

| # | Decision | Status |
|---|---|---|
| D1 | Stack: Laravel 12 + Blade + Bootstrap 5.3 + AdminLTE | **LOCKED** |
| D2 | MySQL XAMPP port **3307**, db `travel_mgmt` | **LOCKED** |
| D3 | Cascade depth = row count of `commission_levels` (admin CRUD) | **LOCKED** |
| D4 | Depth cap (`agent_max_depth`) separate from payout depth | **LOCKED** |
| D5 | Closure table for hierarchy | **LOCKED** |
| D6 | Snapshot level+percent on split rows (freeze history) | **LOCKED** |
| D7 | `orphan_commission` = **hq** → credit unpaid layers to a reserved **HQ wallet** (future use TBD) | **LOCKED** |
| D8 | Queue driver: database (vs Redis later) | LOCKED (v1) |
| D9 | KYC required **before first withdrawal** (sell/recruit/earn free; gate cash-out) | **LOCKED** |

---

## Risk Register

| # | Risk | Mitigation | Status |
|---|---|---|---|
| R1 🔒 | MLM legality (KPDN Direct Sales licence) | Default-deny commission gate (P5-08) until cleared | OPEN |
| R2 | Commission math bugs across dynamic depth | Feature tests P5-09 (depth=N, orphan, reverse) | Planned |
| R3 | Payment double-callback | UNIQUE booking_id + idempotent commit (P5-06) | Planned |
| R4 | Deep tree query performance | Closure table + LIMIT to level count | Mitigated by design |
| R5 | Agent fraud / self-referral | KYC (P9-03) + IP checks | Planned |

---

## Progress Summary

- **Phases done:** 11 / 11 `[✔]` — **BUILD COMPLETE**
- **Tests:** 27 pass (9 commission + 7 wallet + 5 payment + 4 2FA + 2 example) + hierarchy diagnostic
- **Remaining (Fakrul-side):** rotate super-admin password, KPDN licence before promoting real commissions, swap payment stubs for live gateway creds, production deploy per DEPLOY.md
- **Blocking decisions:** all resolved (D7 = HQ wallet, D9 = KYC before withdrawal)
- **Legal blocker:** R1 (KPDN) — blocks first real payout only, not build
