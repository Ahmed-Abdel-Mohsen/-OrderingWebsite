# Research: Order Management

**Feature**: `005-order-management` | **Phase**: 0 | **Date**: 2026-05-25

---

## Research Questions

Phase 4 established the `orders` table, `OrderStatus` enum, and `OrderService::createFromCart()`. Phase 5 adds the fulfilment workflow on top of that foundation. The items below were validated against the spec, constitution, and existing codebase.

---

### Decision 1 — Status Transition Enforcement

**Question**: Where should valid status transition rules live, and how should invalid transitions be rejected?

**Decision**: Centralise all transitions in `OrderService::transitionTo(Order $order, OrderStatus $to, User $actor, ?string $note = null)` backed by a private `$allowedTransitions` map keyed by current status. Throw `InvalidOrderTransitionException` (custom exception) when the requested transition is not in the map or the actor's role is not authorised for that transition.

**Rationale**:
- Constitution Principle II requires business logic in services, not controllers.
- A single canonical transition method guarantees FR-002 (no invalid jumps) and FR-003 (history recorded atomically with status update).
- Role checks inside the service (or delegated to Policy before calling the service) prevent kitchen staff from confirming orders or delivery staff from cancelling.

**Allowed transitions**:

| From | To | Authorised role |
|------|----|-----------------|
| `pending` | `confirmed` | admin |
| `pending` | `cancelled` | admin |
| `confirmed` | `preparing` | kitchen |
| `confirmed` | `cancelled` | admin |
| `preparing` | `ready_for_delivery` | kitchen |
| `preparing` | `cancelled` | admin |
| `ready_for_delivery` | `out_for_delivery` | delivery (assigned staff only) |
| `ready_for_delivery` | `cancelled` | admin |
| `out_for_delivery` | `delivered` | delivery (assigned staff only) |

**Alternatives considered**:
- State machine package (e.g., `spatie/laravel-model-states`): powerful but over-engineered for seven statuses and a linear workflow.
- Transition logic split across three controllers: violates service layer principle and risks inconsistent enforcement.

---

### Decision 2 — Order Status History Storage

**Question**: Should status history be a separate table or a JSON column on `orders`?

**Decision**: New `order_status_histories` table with one row per transition.

**Rationale**:
- FR-003 requires timestamped history with actor identity — a relational table supports efficient chronological queries for the customer timeline (FR-015) and admin detail view (FR-005).
- JSON column would require application-level parsing and cannot index by `created_at` as cleanly.
- Additive migration aligns with Constitution Principle VI (non-destructive migrations after Phase 1).

**Schema summary**: `order_id`, `from_status` (nullable string — null for initial placement), `to_status`, `changed_by` (FK → users), `note` (nullable text — used for cancellation reason), `created_at`.

**Alternatives considered**:
- Laravel activity log (Spatie): adds a dependency for a single domain concern; a dedicated table is simpler and queryable without package overhead.
- Append-only JSON on `orders.status_history`: harder to eager-load with user names for the timeline UI.

---

### Decision 3 — Delivery Staff Assignment

**Question**: How should delivery staff be linked to orders?

**Decision**: Add nullable `delivery_user_id` FK column on `orders` (→ `users.id`, `nullOnDelete`). Admin sets this via a dedicated assign action when status is `ready_for_delivery`. Reassignment overwrites the FK (spec assumption: one staff member at a time).

**Rationale**:
- Simple query for delivery dashboard: `Order::where('delivery_user_id', $user->id)->whereIn('status', [...])`.
- No separate join table needed for one-to-one assignment per order lifecycle.
- Index on `(delivery_user_id, status)` supports the delivery queue query without N+1.

**Alternatives considered**:
- Polymorphic `assignments` table: supports future multi-assignee scenarios but violates YAGNI for Phase 5.
- Delivery staff self-claim from an unassigned pool: not in spec; admin assigns explicitly (FR-008).

---

### Decision 4 — Cancellation Reason Storage

**Question**: Where should the admin-provided cancellation reason be stored?

**Decision**: Store on the `order_status_histories.note` column for the cancellation transition row. Optionally mirror on `orders.cancellation_reason` for quick display without joining history — **chosen: history note only** to avoid redundant columns; the timeline displays the reason from the cancellation history entry.

**Rationale**:
- FR-007 requires a reason at cancellation time; capturing it on the history row satisfies audit requirements.
- Single source of truth avoids sync issues between `orders.cancellation_reason` and history.

**Alternatives considered**:
- Dedicated `cancellation_reason` column on `orders`: convenient for list views but duplicates data already in history; rejected to keep schema minimal.

---

### Decision 5 — Dashboard Refresh Strategy

**Question**: How should kitchen and delivery dashboards reflect status changes without WebSockets?

**Decision**: Manual page refresh plus an optional Alpine.js `setInterval` auto-refresh every 30 seconds on kitchen and delivery dashboard pages only. No WebSockets, no Laravel Echo.

**Rationale**:
- Spec explicitly defers real-time push to Phase 7 (SC-007: visible within 10 seconds of page refresh).
- A 30-second auto-refresh via `location.reload()` or a lightweight `fetch` + DOM swap improves UX without new infrastructure.
- Constitution Phase 6 gate: real-time features must not be coupled into Phase 1–5 code.

**Alternatives considered**:
- `<meta http-equiv="refresh" content="30">`: works but less controllable; Alpine toggle is preferable.
- Livewire polling: not in current stack (Blade + Alpine only).

---

### Decision 6 — Initial Status History on Order Placement

**Question**: Should Phase 4's `createFromCart()` record an initial history entry?

**Decision**: Yes — extend `OrderService::createFromCart()` to insert the first `order_status_histories` row: `from_status = null`, `to_status = pending`, `changed_by = $user` (customer), inside the existing DB transaction.

**Rationale**:
- Customer timeline (FR-015) must show "placed" as the first event; without this, the timeline starts empty until admin confirms.
- Retroactive fix in Phase 5 migration/seeder for existing demo orders handled by `OrderSeeder`.

**Alternatives considered**:
- Lazy backfill on first status change: leaves placed orders without a "pending" timestamp in history.

---

### Decision 7 — Admin Order List Filtering

**Question**: How should admin filter orders by status and date range?

**Decision**: Query string parameters on `GET /admin/orders`: `?status=pending&from=2026-05-01&to=2026-05-31`. Implemented via Eloquent scopes on `Order`: `scopeStatus($query, ?string $status)` and `scopeDateRange($query, ?string $from, ?string $to)`. Paginated at 15 per page.

**Rationale**:
- Constitution Principle V requires pagination on list endpoints.
- Query string filters are bookmarkable and require no JavaScript framework.
- Matches admin product/category list patterns from Phase 2.

**Alternatives considered**:
- Livewire filter component: not in Phase 1–5 stack.

---

### Decision 8 — Policy Granularity for Multi-Role Order Access

**Question**: One `OrderPolicy` for all roles or separate policies per area?

**Decision**: Extend the existing `OrderPolicy` with role-aware methods:

| Method | Who passes |
|--------|-----------|
| `viewAny` | admin |
| `view` | admin (all orders), customer (own orders), kitchen (active queue statuses), delivery (assigned orders) |
| `confirm` | admin, status must be pending |
| `cancel` | admin, status must not be out_for_delivery or delivered |
| `assignDelivery` | admin, status must be ready_for_delivery |
| `advanceStatus` | kitchen or delivery depending on transition; delivery must be assigned staff |

**Rationale**:
- Constitution Principle III: complex authorization in Policy classes.
- Single policy keeps order authorization discoverable; methods encode role + state preconditions.

**Alternatives considered**:
- Separate `AdminOrderPolicy`, `KitchenOrderPolicy`: splits related logic; harder to maintain transition matrix.

---

## Resolved Clarifications

All Technical Context items resolved — no NEEDS CLARIFICATION markers remain.
