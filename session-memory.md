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

## Next Tasks
- [ ] Phase 3: product catalog (packages + umrah/flight/hotel/tour extensions, admin CRUD, public listing, agent landing /{code}/p/{slug})
- [ ] Phase 4: booking engine + state machine
- [ ] Phase 5: commission engine (consumes commission_levels for dynamic-depth cascade)

## Key Decisions
- Two independent knobs: `agent_max_depth` (recruitment cap) vs `commission_levels[]` (payout depth = row count).
- Closure table `agent_tree` mandatory for N-layer cascade in one query.
- Snapshot level+percent onto each commission_split row (freeze history).
- Stack: Blade (no Inertia/React), DataTables numeric ID cols, queue=database driver.
