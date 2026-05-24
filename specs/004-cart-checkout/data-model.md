# Data Model: Cart & Checkout

**Feature**: `004-cart-checkout` | **Phase**: 1 | **Date**: 2026-05-25

---

## Entities Overview

| Entity | Table | New/Existing | Module |
|--------|-------|--------------|--------|
| Cart | `carts` | NEW | Module 3 |
| CartItem | `cart_items` | NEW | Module 3 |
| Address | `addresses` | NEW | Module 4 |
| Coupon | `coupons` | NEW | Module 4 |
| Order | `orders` | NEW | Module 5 |
| OrderItem | `order_items` | NEW | Module 5 |
| User | `users` | EXISTS | Phase 1 |
| Product | `products` | EXISTS | Phase 2 |

---

## Entity: Cart

**Table**: `carts`

**Description**: Represents a user's active shopping session. One cart per user at a time (enforced at application level by `CartService`).

### Schema

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigIncrements` | — | — | PK |
| `user_id` | `foreignId` → `users.id` | No | — | Cascade delete |
| `created_at` | `timestamp` | Yes | — | |
| `updated_at` | `timestamp` | Yes | — | |

### Indexes

- `user_id` — unique index (one cart per user; enforced at DB level too)

### Relationships

- `Cart` belongsTo `User`
- `Cart` hasMany `CartItem`

### Validation Rules

None — carts are created/resolved programmatically by `CartService`.

---

## Entity: CartItem

**Table**: `cart_items`

**Description**: A single product line in a cart. Stores the price at the time the item was added (price snapshot), so if the product price changes the cart still shows what the customer saw when they added it.

### Schema

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigIncrements` | — | — | PK |
| `cart_id` | `foreignId` → `carts.id` | No | — | Cascade delete |
| `product_id` | `foreignId` → `products.id` | No | — | Cascade delete |
| `quantity` | `unsignedSmallInteger` | No | — | Min 1 |
| `unit_price` | `decimal(10,2)` | No | — | Price at time of add (snapshot) |
| `created_at` | `timestamp` | Yes | — | |
| `updated_at` | `timestamp` | Yes | — | |

### Indexes

- `cart_id` (FK index, auto)
- `product_id` (FK index, auto)
- Unique constraint: `(cart_id, product_id)` — prevents duplicate product rows; qty incremented instead

### Relationships

- `CartItem` belongsTo `Cart`
- `CartItem` belongsTo `Product`

### Validation Rules (via `StoreCartItemRequest` / `UpdateCartItemRequest`)

| Field | Rules |
|-------|-------|
| `product_id` | `required`, `exists:products,id`, product `is_active = true` |
| `quantity` | `required`, `integer`, `min:1`, `max:99` |

---

## Entity: Address

**Table**: `addresses`

**Description**: A delivery address saved by a customer. One user may have many addresses. An address is selected during checkout.

### Schema

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigIncrements` | — | — | PK |
| `user_id` | `foreignId` → `users.id` | No | — | Cascade delete |
| `label` | `string(100)` | No | — | e.g. "Home", "Office" |
| `address` | `string(255)` | No | — | Street address |
| `city` | `string(100)` | No | — | City name |
| `phone` | `string(30)` | No | — | Contact phone for delivery |
| `latitude` | `decimal(10,7)` | Yes | `null` | Stored but not used in Phase 4 |
| `longitude` | `decimal(10,7)` | Yes | `null` | Stored but not used in Phase 4 |
| `created_at` | `timestamp` | Yes | — | |
| `updated_at` | `timestamp` | Yes | — | |

### Indexes

- `user_id` (FK index, auto)

### Relationships

- `Address` belongsTo `User`
- `Address` hasMany `Order`

### Validation Rules (via `StoreAddressRequest` / `UpdateAddressRequest`)

| Field | Rules |
|-------|-------|
| `label` | `required`, `string`, `max:100` |
| `address` | `required`, `string`, `max:255` |
| `city` | `required`, `string`, `max:100` |
| `phone` | `required`, `string`, `max:30` |
| `latitude` | `nullable`, `numeric`, `between:-90,90` |
| `longitude` | `nullable`, `numeric`, `between:-180,180` |

---

## Entity: Coupon

**Table**: `coupons`

**Description**: A discount code that can be applied at checkout. Supports percentage-off and fixed-amount discounts, with optional expiry and usage limit.

### Schema

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigIncrements` | — | — | PK |
| `code` | `string(50)` | No | — | Unique, uppercase |
| `discount_type` | `enum('percentage','fixed')` | No | — | |
| `value` | `decimal(8,2)` | No | — | % value or fixed amount |
| `expires_at` | `timestamp` | Yes | `null` | Null = never expires |
| `usage_limit` | `unsignedInteger` | Yes | `null` | Null = unlimited |
| `times_used` | `unsignedInteger` | No | `0` | Incremented atomically on order |
| `is_active` | `boolean` | No | `true` | Admin can deactivate |
| `created_at` | `timestamp` | Yes | — | |
| `updated_at` | `timestamp` | Yes | — | |

### Indexes

- `code` — unique index
- `is_active` — for query filtering

### Relationships

- `Coupon` hasMany `Order`

### Validation Rules (via `CouponService::validate()`)

Validation is in the service (not a Form Request) because it involves database lookups and business rules:

| Rule | Check |
|------|-------|
| Exists | `coupons.code = $input` |
| Active | `is_active = true` |
| Not expired | `expires_at IS NULL OR expires_at > NOW()` |
| Usage limit | `usage_limit IS NULL OR times_used < usage_limit` |

---

## Entity: Order

**Table**: `orders`

**Description**: A placed order. Captures the full financial snapshot (subtotal, delivery_fee, discount, total) and references the address and optional coupon used. Status transitions follow a defined state machine.

### Schema

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigIncrements` | — | — | PK |
| `user_id` | `foreignId` → `users.id` | No | — | Restrict delete (orders preserved) |
| `address_id` | `foreignId` → `addresses.id` | No | — | Restrict delete |
| `coupon_id` | `foreignId` → `coupons.id` | Yes | `null` | Nullable — coupon optional |
| `status` | `string(30)` | No | `'pending'` | Cast to `OrderStatus` enum |
| `subtotal` | `decimal(10,2)` | No | — | Sum of (qty × unit_price) |
| `delivery_fee` | `decimal(10,2)` | No | — | From `config('ordering.delivery_fee')` |
| `discount` | `decimal(10,2)` | No | `0.00` | Coupon discount applied |
| `total` | `decimal(10,2)` | No | — | subtotal + delivery_fee − discount |
| `payment_method` | `string(50)` | No | `'cash_on_delivery'` | Expandable in Phase 6 |
| `notes` | `text` | Yes | `null` | Customer notes for restaurant |
| `created_at` | `timestamp` | Yes | — | |
| `updated_at` | `timestamp` | Yes | — | |

### Indexes

- `user_id` (FK index, auto)
- `address_id` (FK index, auto)
- `coupon_id` (FK index, auto)
- `status` — for admin/kitchen filtering
- `created_at` — for timeline queries

### Relationships

- `Order` belongsTo `User`
- `Order` belongsTo `Address`
- `Order` belongsTo `Coupon` (nullable)
- `Order` hasMany `OrderItem`

### State Machine

```
pending → confirmed → preparing → ready_for_delivery → out_for_delivery → delivered
       ↘ cancelled (from any non-terminal state)
```

### Validation Rules (via `PlaceOrderRequest`)

| Field | Rules |
|-------|-------|
| `address_id` | `required`, `exists:addresses,id`, owned by authenticated user |
| `coupon_code` | `nullable`, `string`, `max:50` |
| `payment_method` | `required`, `in:cash_on_delivery` |
| `notes` | `nullable`, `string`, `max:1000` |

---

## Entity: OrderItem

**Table**: `order_items`

**Description**: A product line within a placed order. The `unit_price` is a snapshot of the product price at time of order placement — immune to future product price changes (SC-006).

### Schema

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigIncrements` | — | — | PK |
| `order_id` | `foreignId` → `orders.id` | No | — | Cascade delete |
| `product_id` | `foreignId` → `products.id` | No | — | Restrict delete |
| `quantity` | `unsignedSmallInteger` | No | — | Min 1 |
| `unit_price` | `decimal(10,2)` | No | — | **Price snapshot** — never changes |
| `created_at` | `timestamp` | Yes | — | |
| `updated_at` | `timestamp` | Yes | — | |

### Indexes

- `order_id` (FK index, auto)
- `product_id` (FK index, auto)

### Relationships

- `OrderItem` belongsTo `Order`
- `OrderItem` belongsTo `Product`

### Derived Fields (computed, not stored)

| Field | Formula |
|-------|---------|
| `line_total` | `quantity × unit_price` (accessor on model) |

---

## Guest Cart (Session-Based, No Table)

**Structure** (stored in `session('cart')` as a PHP array):

```php
[
    $product_id => [
        'product_id' => int,
        'quantity'   => int,
        'unit_price' => float,   // snapshot at time of session add
    ],
    // ...
]
```

**Merge on login**: `MergeGuestCart` listener fires on `Illuminate\Auth\Events\Login`. For each session cart item, if the product already exists in the user's DB cart the session qty is discarded (existing DB cart takes precedence per spec assumption). If the product does not exist, it is inserted into the DB cart. The session key is then flushed.

---

## Config: `config/ordering.php`

```php
return [
    'delivery_fee' => env('DELIVERY_FEE', 5.00),
];
```

`.env` key: `DELIVERY_FEE=5.00`

---

## Enum: `App\Enums\OrderStatus`

```php
enum OrderStatus: string
{
    case Pending           = 'pending';
    case Confirmed         = 'confirmed';
    case Preparing         = 'preparing';
    case ReadyForDelivery  = 'ready_for_delivery';
    case OutForDelivery    = 'out_for_delivery';
    case Delivered         = 'delivered';
    case Cancelled         = 'cancelled';
}
```

---

## Relationship Diagram (simplified)

```
User ──hasOne──► Cart ──hasMany──► CartItem ──belongsTo──► Product
  │
  ├──hasMany──► Address ──hasMany──► Order
  │
  └──hasMany──► Order ──hasMany──► OrderItem ──belongsTo──► Product
                  │
                  └──belongsTo──► Coupon
```
