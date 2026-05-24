# Data Model: Polish & Optimization

**Feature**: `006-polish-optimization` | **Phase**: 1 | **Date**: 2026-05-25

---

## Entities Overview

| Entity | Table | New/Existing | Notes |
|--------|-------|--------------|-------|
| Review | `reviews` | NEW | Product ratings with admin moderation |
| Notification | `notifications` | NEW | Laravel standard database notifications table |
| Coupon | `coupons` | EXISTS | Admin CRUD only; schema unchanged from Phase 4 |
| User | `users` | EXISTS | Role management via Spatie; no schema change |
| Order | `orders` | EXISTS | Read-only for analytics aggregations |
| OrderItem | `order_items` | EXISTS | Read-only for top-products analytics |
| Product | `products` | EXISTS | Add `reviews()` relationship; no new columns |

---

## Entity: Review

**Table**: `reviews`

**Description**: Customer product rating and optional comment. One review per customer per product. Admin can hide from public display.

### Schema

| Column | Type | Nullable | Default | Notes |
|--------|------|----------|---------|-------|
| `id` | `bigIncrements` | — | — | PK |
| `user_id` | `foreignId` → `users.id` | No | — | Cascade delete |
| `product_id` | `foreignId` → `products.id` | No | — | Cascade delete |
| `rating` | `unsignedTinyInteger` | No | — | 1–5 stars |
| `comment` | `text` | Yes | `null` | Optional written review |
| `is_visible` | `boolean` | No | `true` | `false` = admin hidden |
| `created_at` | `timestamp` | Yes | — | |
| `updated_at` | `timestamp` | Yes | — | Updated on customer re-submit |

### Indexes & Constraints

- **Unique**: `(user_id, product_id)` — one review per customer per product (FR-025)
- `product_id` — product detail page queries
- `is_visible` — public review filtering

### Relationships

- `Review` belongsTo `User`
- `Review` belongsTo `Product`
- `Product` hasMany `Review`
- `User` hasMany `Review`

### Validation Rules (Form Request: `StoreReviewRequest`)

| Field | Rules |
|-------|-------|
| `product_id` | required, exists:products,id |
| `rating` | required, integer, min:1, max:5 |
| `comment` | nullable, string, max:1000 |

**Service-level eligibility** (`ReviewService`):
- User must have ≥1 delivered order containing `product_id` in `order_items`
- If review exists for `(user_id, product_id)`: update existing row (upsert)

### Scopes

| Scope | Behaviour |
|-------|-----------|
| `scopeVisible` | `where('is_visible', true)` |
| `scopeForProduct` | `where('product_id', $id)` |

---

## Entity: Notification (Laravel Database Channel)

**Table**: `notifications` (Laravel standard migration)

**Description**: In-app notifications for all authenticated roles. Managed by Laravel's notification system — not a custom Eloquent model.

### Schema (Laravel default)

| Column | Type | Notes |
|--------|------|-------|
| `id` | `uuid` | PK |
| `type` | `string` | Notification class FQCN |
| `notifiable_type` | `string` | Polymorphic (User) |
| `notifiable_id` | `bigint` | User ID |
| `data` | `json` | Title, message, order_id, link |
| `read_at` | `timestamp` | Null = unread |
| `created_at` | `timestamp` | |

### Indexes

- `(notifiable_type, notifiable_id)` — user's notification list
- `read_at` — unread count queries

### Data Payload Shape (JSON `data` column)

```json
{
  "title": "Order Confirmed",
  "message": "Your order #123 has been confirmed.",
  "order_id": 123,
  "url": "/customer/orders/123"
}
```

No direct user Form Request — notifications created programmatically by Notification classes.

---

## Entity: Coupon (Unchanged Schema)

**Table**: `coupons` (existing from Phase 4)

Refer to `specs/004-cart-checkout/data-model.md` for full schema.

### Admin CRUD Validation (`StoreCouponRequest` / `UpdateCouponRequest`)

| Field | Rules |
|-------|-------|
| `code` | required, string, max:50, unique:coupons,code (ignore self on update) |
| `discount_type` | required, in:percentage,fixed |
| `value` | required, numeric, min:0.01; max:100 when percentage |
| `expires_at` | nullable, date, after:today (on create) |
| `usage_limit` | nullable, integer, min:1 |
| `is_active` | boolean |

**Service rules** (`CouponService`):
- Normalise `code` to uppercase trimmed on save
- `calculateDiscount()`: percentage capped so discount ≤ subtotal (FR-011); fixed uses `min(value, subtotal)` (already implemented)

---

## Entity: User (Role Management — No Schema Change)

**Table**: `users` (existing)

Role stored via Spatie `model_has_roles` pivot — no migration needed.

### Role Update Validation (`UpdateUserRoleRequest`)

| Field | Rules |
|-------|-------|
| `role` | required, in:customer,admin,kitchen,delivery |

**Service rules** (`UserService::updateRole`):
- Cannot demote last admin: `User::role('admin')->count() <= 1 && current role is admin && new role !== admin` → reject
- Uses `$user->syncRoles([$role])` — single role per user

### Admin List Filters

| Scope | Behaviour |
|-------|-----------|
| `scopeWithRole` | Join/filter via Spatie role name |
| Standard pagination | 15 per page |

---

## Analytics (Computed — No Table)

**Service**: `AnalyticsService`

No persistent entity. Metrics computed from existing tables:

| Metric | Source tables | Filter |
|--------|---------------|--------|
| Daily sales | `orders.total` | today, status ≠ cancelled |
| Monthly revenue | `orders.total` | current month, status ≠ cancelled |
| Active orders | `orders` | status NOT IN (delivered, cancelled) |
| Top products | `order_items` + `orders` + `products` | date range, status ≠ cancelled |
| Customer count | `users` + Spatie roles | role = customer |
| Revenue trend | `orders` | GROUP BY date, date range |
| Order trend | `orders` | COUNT GROUP BY date |
| Repeat order rate | `orders` | customers with >1 order / total customers |
| Product performance | `order_items` + `reviews` | per product aggregates |

Cache keys documented in `research.md` Decision 3.

---

## Entity Relationship Additions

```
User
├── hasMany Review
└── (Notifiable — database notifications)

Product
└── hasMany Review

Review
├── belongsTo User
└── belongsTo Product

Coupon (unchanged)
└── hasMany Order
```

---

## Migration Summary

| Migration | Purpose |
|-----------|---------|
| `create_reviews_table` | Review entity with unique (user_id, product_id) |
| `create_notifications_table` | Laravel `php artisan notifications:table` output |

Both include `down()` methods. No destructive changes to existing tables.

---

## Cache Invalidation Map

| Event | Keys cleared |
|-------|--------------|
| Product created/updated/deleted | `menu.index`, `product.{id}.rating` |
| Category created/updated/deleted | `menu.index` |
| Order delivered | `analytics.*` (pattern forget or tagged flush) |
| Review created/updated/moderated | `product.{id}.rating` |
| Coupon CRUD | none (checkout validates live) |

---

## Seeder Updates

| Seeder | Change |
|--------|--------|
| `ReviewSeeder` | Populate sample reviews for demo products from customer user |
| `CouponSeeder` | Already exists — verify active/expired/exhausted samples for admin demo |
