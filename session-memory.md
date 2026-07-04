# Session Memory — Travel Management System

## Session Recap
- New project: Travel Management System with **dynamic multi-layer agents** (admin sets how many layers).
- Core difference vs TravelAgentX (profile 32, locked 5 levels): here cascade depth = row count of
  admin-CRUD `commission_levels` table + separate `agent_max_depth` recruitment cap. No deploy to change depth.
- Delivered `FLOW.md` — full end-to-end flow (roles, data model, closure-table cascade, state machines,
  admin screens, invariants, phases, KPDN compliance flag).
- Stack baseline reused from TravelAgentX: Laravel 13 + Inertia/React + Bootstrap + MySQL + Redis/Horizon.

## Current State
- Design done: `FLOW.md` + traceable `Planning.md` (11 phases, task IDs P0-01…P10-04).
- **Stack LOCKED:** Laravel 12 + full Blade · MySQL XAMPP :3307 db `travel_mgmt`.
- **Phase 0 `[✔]`**: Laravel 12, AdminLTE v3.16 (admin, BS4) + Bootstrap 5.3 (public layout), spatie/permission v8, dompdf v3, queue=database.
- **Phase 1 `[✔]`**: hand-rolled auth (AdminLTE views, no Tailwind), roles+perms seeded, `agents` + `agent_tree` closure table, `AgentTreeService` (register/uplineChain/depth), `AgentRegistrationService` (depth cap), referral `/a/{code}`, spatie middleware aliases. Verified via `app:check-hierarchy` + HTTP login flow. Super admin: admin@travelms.test / password.
- **Phase 2 `[✔]`**: `commission_levels` table+model (seeded L1:8/L2:4/L3:2), Commission Levels admin CRUD (add row=deepen cascade, deepest-only delete, >100% warn), Layer Settings screen (depth cap/hold/orphan/kyc). Gated by `permission:settings.manage`. VERIFIED over HTTP: added row → cascade 3→4 layers, no code change.
- **Decisions:** D7 = orphan → HQ wallet (reserved future). D9 = KYC before first withdrawal.
- **BS note:** AdminLTE 3 = BS4 (admin only); public pages use BS5.3. Revisit if BS5 needed everywhere (→ AdminLTE 4).
- **Key files:** app/Services/AgentTreeService.php, AgentRegistrationService.php · app/Models/{Agent,Setting,User} · Console/Commands/CheckHierarchy.php (dev diagnostic).

- **Phase 3 `[✔]`**: `packages` + 4 type-extension tables (umrah/flight/hotel/tour), `Package::details()` match() polymorphic, auto-slug, admin resource CRUD (image upload, dynamic per-type JS fields, type immutable on edit, packages.manage gated), public listing (BS5.3 + type filter) + detail, agent landing `/{code}/p/{slug}` carries referrer. VERIFIED over HTTP. storage:link done. Demo data: 3 packages + demo agent WHLPVAZY.
- **Route invariant:** `{code}/p/{package}` catch-all stays LAST in web.php.

- **Phase 4 `[✔]`**: `bookings` (booking_ref auto, agent attribution), `BookingStatus` enum state machine, `BookingService::create()`+`transition()` (single mutator, onPaid/onRefunded HOOK STUBS for Phase 5), checkout (BS5.3, ?ref=CODE)→confirmation, admin bookings DataTable+transition+show. Demo booking BK-535ZN3TD (Bali, now partially_paid RM800/2100).
- **Partial payments (P4-06) `[✔]`**: `payments` ledger table + `amount_paid` on bookings, `PartiallyPaid` status, `PaymentService::record()` (single writer of amount_paid, guards overpay + pay-on-non-payable, drives status). Reaching **Paid is payment-driven** → excluded from manual dropdowns; onPaid commission hook fires ONCE when balance clears. Admin: record-payment form + history + balance/progress bar. VERIFIED service + HTTP.

- **Phase 5 `[✔]` (🔒)**: `commission_runs` (UNIQUE booking_id) + `commission_splits` (beneficiary agent/hq, is_reversal). `CommissionService`: calculate() PURE (L1=seller via `AgentTreeService::commissionChain`, walks × commission_levels = DYNAMIC DEPTH), commit() idempotent, run() (calc+commit), reverse() negative mirror splits, promote() gated. Orphan→HQ (D7). Override = L1 percent only. Wired into BookingService onPaid/onRefunded. Admin: commissions index/show/promote (commission.view + commission.adjust gates). **9/9 feature tests pass.** Demo booking BK-535ZN3TD now PAID → run #1 promoted (L1 seller 168 + HQ 84+42).

- **Phase 6 `[✔]`**: `wallet_transactions` append-only ledger (pending/available deltas + snapshots; agent_id null = HQ wallet), `WalletService` (balances/post/creditRun/matureHolds/clawbackRun/requestWithdrawal/approve/markPaid/reject). Wired: promote()→creditRun (pending, idempotent per split), reverse()→clawback. `wallet:mature` cmd scheduled daily (hold_days). `withdrawals` table + agent Wallet page (KYC-gated request reserves available) + admin queue (approve/paid/reject-refund) + HQ wallet display. **7/7 wallet tests, 18 total pass.** Demo: WHLPVAZY kyc approved, pending 168; HQ pending 126.

- **Phase 7 `[✔]`**: `payment_attempts` table (pending bank uploads / gateway sessions) → `PaymentAttemptService::confirm()` converts to real `payments` row via PaymentService (keeps confirmed-money invariant). Manual bank upload (proof) → admin verify/reject on booking show. Gateway stub (ToyyibPay/Bayarcash) → sandbox page → callback. **IDEMPOTENT callback** (no-op if non-pending). Callback CSRF-exempt `pay/callback/*`. Public: /pay/{ref}, /pay/stub, /pay/callback. **5/5 payment tests, 23 total.** HTTP verified full flow + dup-callback=1 payment. Demo booking BK-MVCUE5ML paid via gateway.

- **Phase 8 `[✔]`**: DashboardController branches by role (admin stats+Chart.js 6mo bar / agent self-dashboard). Agent tree viewer (recursive `_node` partial, collapsible, level badges; admin=forest, agent=own subtree). Agents list + KYC approve (agents.manage). PDF receipts (bookings/{b}/receipt) + wallet statement (wallet/statement) via dompdf. Commission report = Phase 5 index/show reused. VERIFIED HTTP incl. agent 403 on agents list. 23 tests still pass.

- **Phase 9 `[✔]`**: DB notifications (NewBooking/CommissionPromoted/WithdrawalStatus) wired into BookingService::create, WalletService::creditRun (per-agent total) + withdrawal methods; notifications page + mark-read. Marketing page (referral + per-package links, QR via simplesoftwareio/simple-qrcode SVG inline base64, copy btns). KYC: agent upload page (kyc_document/kyc_note/kyc_submitted_at cols) + admin review queue (approve/reject-with-note). Paginator::useBootstrapFour() in AppServiceProvider. VERIFIED HTTP. 23 tests pass.

- **Phase 10 `[✔]` FINAL**: security pass (authz audit = 0 unguarded admin routes, login+2fa throttle:6,1, upload validation, callback CSRF-exempt+idempotent). `DemoSeeder` (agent chain Aisyah→Bakri→Chong + 4 packages). **2FA (TOTP)** via pragmarx/google2fa: Security page + setup(QR)/challenge/EnsureTwoFactor middleware (opt-in, enforced once enabled) — CAUGHT+FIXED bug: 2FA cols missing from User $fillable. `DEPLOY.md` recipe. **27 tests pass.**

## 🎉 BUILD COMPLETE — all 11 phases shipped
Remaining = Fakrul-side: rotate admin pw, KPDN licence (before promoting real commission), swap payment stubs for live gateway creds, deploy per DEPLOY.md.

## Next Tasks
- [ ] (Fakrul) production deploy + legal/KPDN + live payment gateway creds

## Key Decisions
- Two independent knobs: `agent_max_depth` (recruitment cap) vs `commission_levels[]` (payout depth = row count).
- Closure table `agent_tree` mandatory for N-layer cascade in one query.
- Snapshot level+percent onto each commission_split row (freeze history).
- Stack: Blade (no Inertia/React), DataTables numeric ID cols, queue=database driver.
