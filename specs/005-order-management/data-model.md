# Data Model: Order Management

**Feature**: `005-order-management` | **Phase**: 1 | **Date**: 2026-05-25

---

## Entities Overview

| Entity | Table | New/Existing | Notes |
|--------|-------|--------------|-------|
| Order | `orders` | EXISTS (extended) | Add `delivery_user_id` column |
| OrderItem | `order_items` | EXISTS | Read-only in this phase |
| OrderStatusHistory | `order_status_histories` | NEW | Audit trail for status transitions |
| User | `users` | EXISTS | Delivery staff assigned via role `delivery` |

---

## Entity: Order (Extended)

**Table**: `orders` (existing — one additive migration)

**New column**:

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `delivery_user_id` | `foreignId` → `users.id` | Yes | `null` | Assigned delivery staff; set by admin at `ready_for_delivery` |

**New index**: composite `(delivery_user_id, status)` for delivery queue queries.

### Additional Relationships

- `Order` belongsTo `User` as `deliveryUser()` — `delivery_user_id`
- `Order` hasMany `OrderStatusHistory` as `statusHistories()` — ordered by `created_at`

### Eloquent Scopes (new)

| Scope | Signature | Behaviour |
|-------|-----------|-----------|
| `scopeStatus` | `($query, ?string $status)` | Filter by status enum value when provided |
| `scopeDateRange` | `($query, ?Carbon $from, ?Carbon $to)` | Filter `created_at` between dates (inclusive) |
| `scopeKitchenQueue` | `($query)` | `whereIn('status', ['confirmed', 'preparing'])`, `orderBy('created_at')` |
| `scopeDeliveryActive` | `($query, int $userId)` | `where('delivery_user_id', $userId)->whereIn('status', ['ready_for_delivery', 'out_for_delivery'])` |
| `scopeDeliveredBy` | `($query, int $userId)` | `where('delivery_user_id', $userId)->where('status', 'delivered')` |

### State Machine (unchanged from Phase 4, now enforced in service)

```
pending → confirmed → preparing → ready_for_delivery → out_for_delivery → delivered
       ↘ cancelled (admin only, before out_for_delivery)
```

Terminal states: `delivered`, `cancelled` — no further transitions permitted.

---

## Entity: OrderStatusHistory

**Table**: `order_status_histories`

**Description**: Immutable audit log of every order status change. Powers the customer timeline, admin detail view, and compliance audit.

### Schema

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigIncrements` | — | — | PK |
| `order_id` | `foreignId` → `orders.id` | No | — | Cascade delete |
| `from_status` | `string(30)` | Yes | `null` | Previous status; null for initial "placed" entry |
| `to_status` | `string(30)` | No | — | New status after transition |
| `changed_by` | `foreignId` → `users.id` | No | — | User who performed the action |
| `note` | `text` | Yes | `null` | Cancellation reason or optional admin note |
| `created_at` | `timestamp` | Yes | — | No `updated_at` — rows are immutable |

### Indexes

- `order_id` (FK index, auto)
- `changed_by` (FK index, auto)
- `(order_id, created_at)` — timeline queries

### Relationships

- `OrderStatusHistory` belongsTo `Order`
- `OrderStatusHistory` belongsTo `User` as `changedBy()`

### Validation Rules

History rows are created programmatically by `OrderService::transitionTo()` — no direct user Form Request. The service validates:

| Field | Rule |
|-------|------|
| `to_status` | Must be a valid `OrderStatus` enum value |
| `from_status` | Must match `$order->status` at time of transition |
| `changed_by` | Must be authenticated user with role authorised for transition |
| `note` | Required (min 3 chars) when `to_status = cancelled` |

---

## Entity: OrderItem (Unchanged)

Read-only in Phase 5. Refer to `specs/004-cart-checkout/data-model.md` for schema.

---

## Enum: `App\Enums\OrderStatus` (Unchanged)

All seven cases already defined in Phase 4. No changes required.

**Display labels** (for Blade/UI):

| Value | Label |
|-------|-------|
| `pending` | Pending |
| `confirmed` | Confirmed |
| `preparing` | Preparing |
| `ready_for_delivery` | Ready for Delivery |
| `out_for_delivery` | Out for Delivery |
| `delivered` | Delivered |
| `cancelled` | Cancelled |

---

## Service: `OrderService` (Extended Methods)

Existing method retained: `createFromCart()` — extended to insert initial history row.

New methods:

| Method | Purpose |
|--------|---------|
| `transitionTo(Order, OrderStatus, User, ?string $note): Order` | Core transition with validation + history |
| `confirm(Order, User): Order` | Admin: pending → confirmed |
| `cancel(Order, User, string $reason): Order` | Admin: → cancelled |
| `assignDelivery(Order, User $admin, User $deliveryStaff): Order` | Admin: set delivery_user_id |
| `markPreparing(Order, User): Order` | Kitchen: confirmed → preparing |
| `markReadyForDelivery(Order, User): Order` | Kitchen: preparing → ready_for_delivery |
| `markOutForDelivery(Order, User): Order` | Delivery: ready_for_delivery → out_for_delivery |
| `markDelivered(Order, User): Order` | Delivery: out_for_delivery → delivered |

All transition methods delegate to `transitionTo()` inside a DB transaction.

---

## Exception: `App\Exceptions\InvalidOrderTransitionException`

Thrown when:
- Requested transition is not in the allowed map
- Actor's role is not authorised for the transition
- Order is in a terminal state (`delivered`, `cancelled`)
- Delivery staff attempts action on an order not assigned to them

Controllers catch this and redirect back with flash `order.invalid_transition`.

---

## Relationship Diagram (extended)

```
User ──hasMany──► Order (as customer, user_id)
  │
  ├──hasMany──► Order (as delivery staff, delivery_user_id)
  │
  └──hasMany──► OrderStatusHistory (as changed_by)

Order ──hasMany──► OrderItem ──belongsTo──► Product
  │
  ├──hasMany──► OrderStatusHistory
  │
  ├──belongsTo──► Address
  └──belongsTo──► Coupon (nullable)
```

---

## Seeder: `OrderSeeder` (Update)

Extend the Phase 3 stub to seed demo orders across all statuses for manual verification:

| Order | Status | Assigned delivery |
|-------|--------|-------------------|
| 1 | pending | — |
| 2 | confirmed | — |
| 3 | preparing | — |
| 4 | ready_for_delivery | delivery@demo.test |
| 5 | out_for_delivery | delivery@demo.test |
| 6 | delivered | delivery@demo.test |
| 7 | cancelled | — |

Each seeded order includes `order_items` and corresponding `order_status_histories` rows reflecting its current status path.
