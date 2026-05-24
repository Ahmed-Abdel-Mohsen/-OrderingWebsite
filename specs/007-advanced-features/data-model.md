# Data Model: Advanced Features

**Feature**: `007-advanced-features` | **Phase**: 1 | **Date**: 2026-05-25

---

## Entities Overview

| Entity | Table | New/Existing | Notes |
|--------|-------|--------------|-------|
| Order | `orders` | EXISTS (extended) | Add `payment_status` column |
| PaymentTransaction | `payment_transactions` | NEW | Online payment attempts + provider refs |
| User | `users` | EXISTS | Sanctum `HasApiTokens` trait |
| PersonalAccessToken | `personal_access_tokens` | NEW | Sanctum migration |

No new entities for broadcasting (ephemeral events) or API versioning (URL prefix only).

---

## Entity: Order (Extended)

**Table**: `orders` (existing — one additive migration)

**New column**:

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `payment_status` | `string(20)` | No | `not_required` | Enum values: `not_required`, `pending`, `paid`, `failed`, `refunded` |

**Behaviour by payment method**:

| `payment_method` | Initial `payment_status` | On success |
|------------------|--------------------------|------------|
| `cash_on_delivery` | `not_required` | unchanged through fulfilment |
| `stripe` | `pending` | `paid` via PaymentService |
| (future providers) | `pending` | `paid` via gateway |

**New index**: `(payment_status, created_at)` — admin queries for stuck pending payments.

### Payment Status State Machine (online orders only)

```
pending → paid      (Stripe success / webhook)
pending → failed    (declined, expired session, explicit cancel)
paid    → refunded  (admin full refund via PaymentService)
```

Terminal: `failed`, `refunded` (for online); `not_required` never transitions.

---

## Entity: PaymentTransaction

**Table**: `payment_transactions`

**Description**: Records each online payment attempt linked to an order. Supports retries, webhook idempotency, and admin audit.

### Schema

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigIncrements` | — | — | PK |
| `order_id` | `foreignId` → `orders.id` | No | — | Cascade delete |
| `provider` | `string(30)` | No | — | e.g. `stripe` |
| `provider_reference` | `string(255)` | No | — | Stripe Checkout Session ID |
| `provider_event_id` | `string(255)` | Yes | `null` | Last processed webhook event ID (idempotency) |
| `amount` | `decimal(10,2)` | No | — | Matches order total at initiation |
| `currency` | `string(3)` | No | — | e.g. `USD`, `EGP` from config |
| `status` | `string(20)` | No | `pending` | `pending`, `succeeded`, `failed`, `refunded` |
| `metadata` | `json` | Yes | `null` | Provider response snapshot (sanitised) |
| `completed_at` | `timestamp` | Yes | `null` | When status reached terminal success/fail |
| `created_at` | `timestamp` | Yes | — | |
| `updated_at` | `timestamp` | Yes | — | |

### Indexes

- `order_id` (FK)
- `provider_reference` (unique)
- `(provider, provider_event_id)` — webhook deduplication lookup

### Relationships

- `PaymentTransaction` belongsTo `Order`
- `Order` hasMany `PaymentTransaction` as `paymentTransactions()`
- `Order` hasOne `PaymentTransaction` as `latestPaymentTransaction()` — latest by `created_at`

### Validation Rules (service layer)

| Rule | Detail |
|------|--------|
| Amount match | Transaction amount MUST equal order `total` at initiation |
| One active pending | Only one `pending` transaction per order at a time |
| Idempotent webhook | Same `provider_event_id` processed once |
| Refund | Only when transaction `status=succeeded` and order `payment_status=paid` |

---

## Entity: PersonalAccessToken (Sanctum)

**Table**: `personal_access_tokens` (standard Sanctum migration)

**Description**: API bearer tokens for mobile/external clients. Managed by Sanctum; not a custom model.

### Usage

- Issued on login/register via `$user->createToken('mobile')`
- Revoked on logout via `$request->user()->currentAccessToken()->delete()`
- Token name: `mobile` (single device per login)

---

## Entity: User (Extended)

**Trait**: `Laravel\Sanctum\HasApiTokens`

No schema changes to `users` table.

---

## Broadcast Payloads (not persisted)

Documented for contract reference; stored only in transit.

### OrderStatusUpdated

```php
[
    'order_id' => int,
    'status' => string,
    'timeline_entry' => [
        'from_status' => ?string,
        'to_status' => string,
        'changed_at' => string,
    ],
]
```

### KitchenQueueUpdated / DeliveryQueueUpdated

```php
[
    'action' => 'added' | 'updated' | 'removed',
    'order' => [
        'id' => int,
        'status' => string,
        'customer_name' => string,
        'total' => float,
        'created_at' => string,
    ],
]
```

### NotificationReceived

```php
[
    'id' => string,
    'title' => string,
    'message' => string,
    'url' => ?string,
    'created_at' => string,
]
```

---

## Configuration (`config/payments.php` — new)

| Key | Source | Default | Notes |
|-----|--------|---------|-------|
| `default_provider` | `PAYMENT_PROVIDER` | `stripe` | |
| `currency` | `PAYMENT_CURRENCY` | `USD` | Single currency per spec |
| `stripe.key` | `STRIPE_KEY` | — | Publishable |
| `stripe.secret` | `STRIPE_SECRET` | — | Secret |
| `stripe.webhook_secret` | `STRIPE_WEBHOOK_SECRET` | — | |
| `abandoned_payment_hours` | `PAYMENT_ABANDONED_HOURS` | `24` | Optional cleanup |

Access via `config('payments.*')` only — no `env()` outside config file (Principle I).

---

## Migration Order

1. `add_payment_status_to_orders_table`
2. `create_payment_transactions_table`
3. `create_personal_access_tokens_table` (Sanctum publish)

All migrations include `down()` methods. Additive only (Principle VI).

---

## Enum: PaymentStatus (new PHP enum)

**Location**: `app/Enums/PaymentStatus.php`

| Case | Value |
|------|-------|
| NotRequired | `not_required` |
| Pending | `pending` |
| Paid | `paid` |
| Failed | `failed` |
| Refunded | `refunded` |

Cast on `Order::payment_status`.
