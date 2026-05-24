# Implementation Plan: Order Management

**Branch**: `005-order-management` | **Date**: 2026-05-25 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `specs/005-order-management/spec.md`

---

## Summary

Implement Phase 5 of the restaurant ordering system: the full order fulfilment workflow across four role-specific surfaces — admin order management, kitchen preparation queue, delivery assignment and completion, and customer order tracking with a status timeline.

Phase 4 already created the `orders` / `order_items` tables, `OrderStatus` enum, basic customer order views, and stub kitchen/delivery dashboards. Phase 5 extends this with:

- A new `order_status_histories` table and `delivery_user_id` column on `orders`
- Extended `OrderService` with a centralised status transition engine
- Expanded `OrderPolicy` for multi-role authorization
- Three new controllers (Admin, Kitchen, Delivery order controllers) plus enhanced customer order detail
- Blade views and a reusable `<x-order-status-timeline>` component
- `OrderSeeder` with demo orders across all seven statuses

No automated tests (per spec assumption and Constitution v1.1.0). Manual verification via `quickstart.md`.

---

## Technical Context

**Language/Version**: PHP 8.3+ / Laravel 12

**Primary Dependencies**: Spatie Laravel Permission 6.x, Laravel Breeze, Eloquent ORM, Alpine.js 3.x, Tailwind CSS 3.x

**Storage**: MySQL — 1 new table (`order_status_histories`), 1 additive migration on `orders` (`delivery_user_id`)

**Testing**: None (Constitution v1.1.0 — manual verification via `quickstart.md`)

**Target Platform**: XAMPP (local development), Linux/Apache (production)

**Project Type**: Web application — multi-role restaurant ordering system

**Performance Goals**:
- Admin order list loads in under 1 second with filters (eager-load `user`, `address`; paginated)
- Status transition completes in under 2 seconds (single DB transaction)
- Kitchen/delivery dashboards show updated status within 10 seconds of page refresh (SC-007)

**Constraints**:
- Service layer mandatory — all status transitions in `OrderService::transitionTo()` (Constitution Principle II)
- All inputs validated via Form Request classes (Constitution Principle IV)
- Blade + Alpine.js only — no WebSockets/Echo (deferred to Phase 7)
- Additive migrations only — no destructive changes to existing `orders` data (Constitution Principle VI)
- Notifications for status changes out of scope (Phase 6)
- No automated tests (user instruction)

**Scale/Scope**: 1 new entity, 1 extended entity, 1 extended service, 3 new controllers, 2 extended controllers, 3 form requests, 1 extended policy, 1 exception class, ~10 Blade views/components, 1 seeder update

---

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-checked post-design below.*

### Pre-Design Check

| Principle | Status | Notes |
|-----------|--------|-------|
| I. Laravel Conventions First | ✅ PASS | Resourceful controllers, Form Requests, Artisan-generated files |
| II. Service Layer Architecture | ✅ PASS | All transition logic in `OrderService`; controllers delegate only |
| III. Role-Based Authorization | ✅ PASS | Extended `OrderPolicy`; routes under `role:admin/kitchen/delivery` middleware |
| IV. Security & Validation First | ✅ PASS | Form Requests for cancel/assign; CSRF on all POST routes; ownership via Policy |
| V. Performance by Default | ✅ PASS | Eager loading on all list/detail views; pagination; composite index on delivery queue |
| VI. Phased Implementation | ✅ PASS | Builds on Phase 4 orders; no WebSocket/notification coupling |

**Complexity violations**: None.

### Post-Design Re-Check

| Principle | Status | Notes |
|-----------|--------|-------|
| I. Laravel Conventions First | ✅ PASS | `php artisan make:*` for all generated files; enum and scopes on model |
| II. Service Layer | ✅ PASS | Single `transitionTo()` method; no status logic in controllers or views |
| III. Role-Based Auth | ✅ PASS | Policy methods encode role + state matrix; middleware on all route groups |
| IV. Security | ✅ PASS | Cancellation reason validated; delivery_user_id validated against delivery role |
| V. Performance | ✅ PASS | Kitchen/delivery queries use scopes with indexes; no unbounded `->get()` on orders |
| VI. Phased Discipline | ✅ PASS | Extends Phase 4 models/services; notifications and real-time deferred |

---

## Project Structure

### Documentation (this feature)

```text
specs/005-order-management/
├── plan.md                         ← this file
├── research.md                     ← Phase 0 output (8 decisions resolved)
├── data-model.md                   ← Phase 1 output (entity schemas + scopes)
├── quickstart.md                   ← Phase 1 output (manual verification steps)
├── contracts/
│   └── web-routes.md               ← Phase 1 output (route contracts + flash keys)
└── tasks.md                        ← Phase 2 output (/speckit-tasks — not yet created)
```

### Source Code (repository root)

```text
app/
├── Enums/
│   └── OrderStatus.php             ← EXISTS (no changes)
├── Exceptions/
│   └── InvalidOrderTransitionException.php   ← NEW
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   │   └── OrderController.php           ← NEW (index, show, confirm, cancel, assignDelivery)
│   │   ├── Customer/
│   │   │   └── OrderController.php           ← MODIFY (eager-load statusHistories)
│   │   ├── Kitchen/
│   │   │   ├── DashboardController.php       ← MODIFY (load kitchen queue)
│   │   │   └── OrderController.php           ← NEW (show, markPreparing, markReady)
│   │   └── Delivery/
│   │       ├── DashboardController.php       ← MODIFY (load active assigned orders)
│   │       └── OrderController.php           ← NEW (show, history, markOutForDelivery, markDelivered)
│   └── Requests/
│       └── Admin/
│           ├── CancelOrderRequest.php        ← NEW
│           └── AssignDeliveryRequest.php     ← NEW
├── Models/
│   ├── Order.php                   ← MODIFY (deliveryUser, statusHistories, scopes)
│   └── OrderStatusHistory.php      ← NEW
├── Policies/
│   └── OrderPolicy.php             ← MODIFY (viewAny, confirm, cancel, assignDelivery, advanceStatus)
└── Services/
    └── OrderService.php            ← MODIFY (transitionTo + role-specific methods; initial history on create)

database/
├── migrations/
│   ├── 2026_05_25_100007_create_order_status_histories_table.php   ← NEW
│   └── 2026_05_25_100008_add_delivery_user_id_to_orders_table.php  ← NEW
└── seeders/
    └── OrderSeeder.php             ← MODIFY (demo orders across all statuses)

resources/views/
├── admin/
│   └── orders/
│       ├── index.blade.php         ← NEW
│       └── show.blade.php          ← NEW
├── customer/
│   └── orders/
│       └── show.blade.php          ← MODIFY (add timeline component)
├── kitchen/
│   ├── dashboard.blade.php         ← MODIFY (order queue with action buttons)
│   └── orders/
│       └── show.blade.php          ← NEW
├── delivery/
│   ├── dashboard.blade.php         ← MODIFY (active deliveries with action buttons)
│   ├── history.blade.php           ← NEW
│   └── orders/
│       └── show.blade.php          ← NEW
├── components/
│   ├── order-status-badge.blade.php    ← NEW
│   └── order-status-timeline.blade.php ← NEW
└── layouts/
    └── navigation.blade.php        ← MODIFY (admin Orders link, delivery History link)

routes/
└── web.php                         ← MODIFY (admin/kitchen/delivery order routes)
```

**Structure Decision**: Standard Laravel monolith. Follows existing conventions from Phase 4 (`app/Http/Controllers/{Role}/`, `app/Services/OrderService.php`).

---

## Implementation Gaps (what must be built)

### Gap 1 — Database Migrations (2 migrations)

**Migration 1**: `create_order_status_histories_table`
- Columns: `order_id`, `from_status` (nullable), `to_status`, `changed_by`, `note` (nullable), `created_at`
- Index: `(order_id, created_at)`
- No `updated_at` — immutable audit rows

**Migration 2**: `add_delivery_user_id_to_orders_table`
- Add nullable `delivery_user_id` FK → `users.id` (`nullOnDelete`)
- Composite index: `(delivery_user_id, status)`

Both include `down()` methods.

---

### Gap 2 — Models

**`OrderStatusHistory`** (new):
- `$fillable = ['order_id', 'from_status', 'to_status', 'changed_by', 'note']`
- `$timestamps = false` with manual `created_at` or use `$timestamps = true` with only `CREATED_AT`
- `belongsTo Order`, `belongsTo User as changedBy()`

**`Order`** (extend):
- Add `delivery_user_id` to `$fillable`
- Add `deliveryUser()`, `statusHistories()` relationships
- Add scopes: `status`, `dateRange`, `kitchenQueue`, `deliveryActive`, `deliveredBy`

---

### Gap 3 — Exception

**`InvalidOrderTransitionException`**: extends `\RuntimeException`. Message includes from/to statuses and reason. Caught in controllers → flash `order.invalid_transition`.

---

### Gap 4 — OrderService Extensions

Extend existing `createFromCart()` to insert initial history row inside transaction.

Add private `$allowedTransitions` map and public methods per `data-model.md`. Core method:

```php
public function transitionTo(
    Order $order,
    OrderStatus $to,
    User $actor,
    ?string $note = null
): Order
```

Wraps: validate transition → update `orders.status` → insert `order_status_histories` row → return refreshed order.

Role-specific convenience methods delegate to `transitionTo()`:
- `confirm()`, `cancel()`, `assignDelivery()` (admin)
- `markPreparing()`, `markReadyForDelivery()` (kitchen)
- `markOutForDelivery()`, `markDelivered()` (delivery)

`assignDelivery()` additionally sets `delivery_user_id` without changing status.

---

### Gap 5 — OrderPolicy Extensions

Extend existing policy (see `contracts/web-routes.md` authorization table). Key logic:

- `view`: admin sees all; customer sees own; kitchen sees confirmed/preparing; delivery sees assigned
- `cancel`: admin only; reject if status is `out_for_delivery` or `delivered`
- `advanceStatus`: kitchen allowed for confirmed→preparing and preparing→ready; delivery allowed only when `delivery_user_id === $user->id`

Register any new policy methods used by `$this->authorize()`.

---

### Gap 6 — Form Requests (2 classes)

| Request | Key Rules |
|---------|-----------|
| `CancelOrderRequest` | `reason`: required, string, min:3, max:500 |
| `AssignDeliveryRequest` | `delivery_user_id`: required, exists:users,id; custom rule validates user has `delivery` role |

---

### Gap 7 — Controllers (3 new, 3 modified)

**`Admin\OrderController`**: index (filtered, paginated), show, confirm, cancel, assignDelivery. Injects `OrderService`.

**`Kitchen\DashboardController`**: load `$orders = Order::kitchenQueue()->with(['user', 'orderItems.product'])->get()`.

**`Kitchen\OrderController`**: show, markPreparing, markReady.

**`Delivery\DashboardController`**: load active assigned orders for auth user.

**`Delivery\OrderController`**: show, history (paginated), markOutForDelivery, markDelivered.

**`Customer\OrderController`**: add `statusHistories.changedBy` to eager load in `show()`.

All controllers: `$this->authorize()` before mutations; catch `InvalidOrderTransitionException`.

---

### Gap 8 — Blade Views (~10 files)

| View | Description |
|------|-------------|
| `admin/orders/index` | Filterable table (status dropdown, date range), paginated |
| `admin/orders/show` | Full detail, timeline, confirm/cancel/assign action forms |
| `kitchen/dashboard` | Order cards with "Start Preparing" / "Mark Ready" buttons; optional 30s auto-refresh |
| `kitchen/orders/show` | Item detail + action buttons |
| `delivery/dashboard` | Assigned active orders with action buttons |
| `delivery/history` | Paginated delivered orders |
| `delivery/orders/show` | Address, phone, items, payment + delivery actions |
| `components/order-status-badge` | Reusable coloured status pill |
| `components/order-status-timeline` | Vertical timeline from statusHistories collection |
| `customer/orders/show` | Add timeline component below status badge |

---

### Gap 9 — Route Registration

Add routes per `contracts/web-routes.md` inside existing admin, kitchen, and delivery middleware groups.

---

### Gap 10 — Navigation Updates

- Admin: change `Orders` nav link from `#` to `route('admin.orders.index')`
- Delivery: add `Delivery History` link to `route('delivery.history')`

---

### Gap 11 — OrderSeeder

Update stub to seed 7 demo orders (one per status) with items and matching history rows. Wire in `DatabaseSeeder` after address/product seeders.

---

## Complexity Tracking

No constitution violations. No complexity justification required.
