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
- **Stack LOCKED:** Laravel 12 + full Blade + Bootstrap 5.3 + AdminLTE · MySQL XAMPP :3307 db `travel_mgmt`.
- No code scaffolded yet.

## Next Tasks
- [ ] Phase 0 (P0-01): scaffold Laravel 12 project
- [ ] Decide D7 orphan_commission (burn vs roll-to-HQ), D9 KYC trigger

## Key Decisions
- Two independent knobs: `agent_max_depth` (recruitment cap) vs `commission_levels[]` (payout depth = row count).
- Closure table `agent_tree` mandatory for N-layer cascade in one query.
- Snapshot level+percent onto each commission_split row (freeze history).
- Stack: Blade (no Inertia/React), DataTables numeric ID cols, queue=database driver.
