# Travel Management System — Full Flow (Dynamic Multi-Layer Agents)

> Core idea: **Admin decides how many agent layers the system uses** — the number of
> commission levels is *data*, not hardcoded. Hierarchy depth and cascade depth are
> both driven by admin settings, not by code changes.

---

## 1. Roles

| Role | Who | Powers |
|---|---|---|
| **Super Admin (HQ)** | Owner | Sets layer count, commission %, approves agents/withdrawals, sees whole tree |
| **Admin / Staff** | HQ staff | Manage bookings, products, KYC, support (scoped perms) |
| **Agent** | Recruiter/seller | Sells packages, recruits sub-agents (down to allowed depth), earns cascade commission |
| **Customer** | End buyer | Buys packages via an agent's referral link |

Agents are **not** fixed to a tier number — an agent's "layer" is just its depth in the
recruitment tree. Depth is computed, never stored as a role.

---

## 2. The Dynamic Layer Mechanism (the heart of the system)

Two independent admin-controlled knobs:

### Knob A — `agent_max_depth` (how deep recruitment can go)
- Setting row in `settings` table, e.g. `agent_max_depth = 6`.
- Enforced at **registration**: when Agent B tries to recruit Agent C, system checks
  `depth(B) + 1 <= agent_max_depth`. If exceeded → recruitment blocked.
- Set to `0` / `null` = unlimited depth.

### Knob B — `commission_levels[]` (how many layers earn, and how much)
- A table `commission_levels` (admin CRUD, add/remove rows in the UI):

  | level | percent | label |
  |---|---|---|
  | 1 | 8.0 | Direct seller |
  | 2 | 4.0 | Level 2 upline |
  | 3 | 2.0 | Level 3 upline |
  | 4 | 1.0 | Level 4 upline |
  | … | … | admin adds/removes rows freely |

- **The count of rows = the number of layers the commission cascade pays.**
  Admin adds a row → cascade now pays one layer deeper. Deletes a row → shallower.
- No deploy needed. Changing this table changes system behaviour immediately (new bookings).

> Design rule: **Depth cap (A) and commission depth (B) are separate.** You can let agents
> recruit 8 levels deep but only pay commission on the top 4 — that's a valid config.

---

## 3. Data Model (minimum viable)

```
users                — all accounts (role via spatie/laravel-permission)
agents               — id, user_id, sponsor_id (nullable = top), agent_code, status, kyc_status
agent_tree           — CLOSURE TABLE: ancestor_id, descendant_id, depth   ← enables N-layer cascade
settings             — key/value: agent_max_depth, commission_mode, hold_days, ...
commission_levels    — level (int), percent (decimal), label   ← admin CRUD, defines cascade depth
products/packages    — umrah / flight / hotel / tour (+ optional commission_override_pct)
bookings             — customer, agent_id (seller), package_id, amount, status
commission_runs      — booking_id (UNIQUE), status(pending/promoted/reversed), total
commission_splits    — run_id, agent_id, level, percent, amount   ← one row per paid layer
wallet_transactions  — agent_id, type, amount, balance_after, pending_after   ← append-only ledger
withdrawals          — agent_id, amount, status, bank details
```

**Why a closure table:** to pay N dynamic layers you must walk an agent's upline chain of
arbitrary length in **one query**. `SELECT ancestor_id, depth FROM agent_tree WHERE
descendant_id = :seller AND depth > 0 ORDER BY depth ASC LIMIT :commission_level_count`.
A parent-pointer column alone would need a recursive loop; the closure table gives the whole
chain instantly.

---

## 4. End-to-End Flows

### 4.1 Admin configures layers (one-time / anytime)
```
Super Admin → Settings
  ├─ set agent_max_depth        (recruitment depth cap)
  ├─ set commission_mode        (percent-of-price | fixed | override-aware)
  └─ Commission Levels CRUD
        add row (level, %) ........ cascade gets deeper
        edit % .................... payout rate changes
        delete row ................ cascade gets shallower
  → Save. Applies to all FUTURE bookings (historical runs frozen).
```

### 4.2 Agent onboarding & recruitment (builds the tree)
```
1. Sponsor shares referral link  /a/{agent_code}
2. Prospect registers under that code
3. System check: depth(sponsor) + 1 <= agent_max_depth ?
      NO  → block, show "network full at this level"
      YES → create agent, sponsor_id = sponsor
4. AgentTreeService::register(new_agent, sponsor)
      → inserts closure rows: copies all sponsor's ancestor paths + self-row (depth 0)
5. Admin/auto KYC approval → status = active
```

### 4.3 Booking & sale
```
Customer opens agent link  /a/{code}  or  /{code}/p/{slug}
  → picks package → checkout → booking (status = pending_payment)
  → pays (FPX / ToyyibPay / manual bank upload)
  → payment callback → booking.status = paid
  → fires CommissionService (§4.4)
```

### 4.4 Commission cascade (dynamic depth) — the key flow
```
On booking.paid:
  levels   = commission_levels ORDER BY level ASC          (admin-defined, N rows)
  chain    = agent_tree upline of seller, depth ASC, LIMIT count(levels)
  base     = booking.amount  (or package.commission_override_pct logic if set)

  for i in 0..count(chain)-1:
      agent   = chain[i]            (i=0 is the seller/direct)
      percent = levels[i].percent
      amount  = base * percent / 100
      split   = { agent, level:i+1, percent, amount }

  CommissionService.commit(booking, splits):
      - idempotent: UNIQUE(booking_id) on commission_runs prevents double-pay on
        duplicate payment callbacks
      - status = PENDING (default-deny; HQ must promote)
```
- If the seller's upline is shorter than the configured levels (e.g. seller is only 2 deep
  but admin set 4 levels), the extra levels simply **don't pay** (or roll up to HQ — admin
  toggle `orphan_commission = burn | hq`).

### 4.5 Promotion → wallet → withdrawal
```
HQ reviews commission_run (pending)
  → promote()  [perm: commission.adjust]      ← legal/KYC gate
  → WalletService credits each split to agent's PENDING bucket
  → after hold_days (setting) → pending → available
  → Agent requests withdrawal (needs KYC approved)
  → HQ approves → mark paid → append wallet_transaction (append-only ledger)
```

### 4.6 Refund / cancellation
```
booking → refunded
  → CommissionService.reverse(run): writes NEGATIVE splits
  → wallet debits (from pending if not yet available; else claws back available)
  → run.status = reversed
```

---

## 5. State Machines

**Booking:** `draft → pending_payment → paid → (fulfilled | refunded | cancelled)`
**Commission run:** `pending → promoted → (reversed)`
**Withdrawal:** `requested → approved → paid` (or `rejected`)
**Agent:** `pending_kyc → active → (suspended)`

All transitions go through a single service method with an `allowedNext()` allow-list.

---

## 6. Admin Screens

1. **Dashboard** — sales, active agents, tree depth distribution, pending commissions
2. **Settings → Layers** — `agent_max_depth`, orphan policy, hold days
3. **Commission Levels** — the CRUD grid that defines cascade depth (add/remove rows)
4. **Agent Tree** — collapsible tree view, per-node stats, search by code
5. **Bookings** — list + state transitions
6. **Commissions** — pending runs, promote/reverse, per-split drill-down
7. **Wallets & Withdrawals** — ledgers + approval queue
8. **Products/Packages** — catalog + optional per-package commission override

---

## 7. Invariants (do not violate)

- Closure table `agent_tree` is the **only** source of upline chains; mutate only via
  `AgentTreeService::register()`.
- Commission = pure `calculate()` (no writes) + idempotent `commit()` (UNIQUE booking_id).
- Cascade depth = `count(commission_levels)`, read at calculation time; historical runs are
  frozen snapshots (store level+percent **on the split row**, never re-derive later).
- Wallet ledger is append-only with `balance_after` / `pending_after` snapshots per row.
- Default-deny: commission runs land `pending`; payout requires explicit HQ `promote()`.
- Referral catch-all route `/{code}` stays LAST in the route file.

---

## 8. Suggested Stack (matches your TravelAgentX baseline)

- Laravel 13 + PHP 8.4 · Inertia + React 19 + TS · Bootstrap 5.3
- MySQL · Redis + Horizon (queue commission jobs) · spatie/laravel-permission
- Bayarcash/ToyyibPay + manual bank · dompdf (receipts/statements) · 2FA for super_admin

---

## 9. Build Order (phases)

0. Foundation + roles/permissions
1. Agent hierarchy + closure table + **dynamic depth cap**
2. Product catalog
3. Booking engine + state machine
4. **Commission engine with dynamic `commission_levels`** ← the differentiator (gate + tests)
5. Payments (stubs → real)
6. Wallet + withdrawal
7. Reporting + tree visualisation
8. Notifications
9. Referral/marketing tools
10. Hardening + deploy

---

## ⚖️ Compliance flag
Multi-layer recruitment + cascade commission = MLM-shaped. In Malaysia this needs a **KPDN
Direct Sales licence** before real payouts. Keep the default-deny commission gate until legal
is cleared (same R1 blocker as TravelAgentX).
