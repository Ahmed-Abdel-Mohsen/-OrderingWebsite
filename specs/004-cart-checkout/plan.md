# Implementation Plan: Cart & Checkout

**Branch**: `004-cart-checkout` | **Date**: 2026-05-25 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `specs/004-cart-checkout/spec.md`

---

## Summary

Implement Modules 3, 4, and 5 of the restaurant ordering system: a database-backed cart (with session-based guest cart and merge-on-login), delivery address management, coupon validation, full checkout flow (address selection, coupon, Cash on Delivery), and order placement — all backed by six new database tables (`carts`, `cart_items`, `addresses`, `coupons`, `orders`, `order_items`), service classes (`CartService`, `CouponService`, `CheckoutService`, `OrderService`), Form Request validation, Spatie role-guarded controllers, and Blade + Alpine.js views.

The checkout flow records a price snapshot on every `CartItem` and `OrderItem` so that future product price changes never alter historical totals (FR-016, SC-006).

---

## Technical Context

**Language/Version**: PHP 8.3+ / Laravel 12

**Primary Dependencies**: Spatie Laravel Permission 6.x, Laravel Breeze, Eloquent ORM, Alpine.js 3.x, Tailwind CSS 3.x

**Storage**: MySQL — Eloquent ORM exclusively; 6 new tables added via migrations

**Testing**: None (Constitution v1.1.0 — no automated tests required; manual verification via `quickstart.md`)

**Target Platform**: XAMPP (local development), Linux/Apache (production)

**Project Type**: Web application — customer-facing restaurant ordering system

**Performance Goals**:
- Cart page loads in under 1 second (no N+1 queries; eager-load `cartItems.product`)
- Order placement completes in under 3 seconds (SC-005)

**Constraints**:
- Service layer mandatory (Constitution Principle II) — CartService, CouponService, CheckoutService, OrderService
- All inputs validated via Form Request classes (Constitution Principle IV)
- Blade + Alpine.js only for Phase 4 — no React/Vue (Constitution / Tech Stack)
- Coupon usage increment must be atomic within order transaction (research Decision 3)
- Price snapshot immutability: `OrderItem.unit_price` must never be updated after creation (FR-016)
- Guest cart stored in PHP session; merge into DB cart on `Login` event (research Decision 1 & 5)

**Scale/Scope**: 6 new entities, 4 service classes, 4 controllers, 5 form requests, 3 policies, ~12 Blade views

---

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-checked post-design below.*

### Pre-Design Check

| Principle | Status | Notes |
|-----------|--------|-------|
| I. Laravel Conventions First | ✅ PASS | Resourceful controllers, Form Requests, Artisan-generated files throughout |
| II. Service Layer Architecture | ✅ PASS | CartService, CouponService, CheckoutService, OrderService — no business logic in controllers |
| III. Role-Based Authorization | ✅ PASS | All routes under `role:customer` middleware; Policies for CartItem, Address, Order |
| IV. Security & Validation First | ✅ PASS | Form Requests for all mutations; CSRF active; ownership verified via Policies |
| V. Performance by Default | ✅ PASS | Eager loading on cart/order relationships; pagination on order list; indexes on FK columns + status + created_at |
| VI. Phased Implementation | ✅ PASS | Phase 4 follows Phase 3 (data seeding complete); coupon admin belongs to Phase 6 module |

**Complexity violations**: None.

### Post-Design Re-Check

| Principle | Status | Notes |
|-----------|--------|-------|
| I. Laravel Conventions First | ✅ PASS | `php artisan make:*` for all generated files; `config()` for delivery fee; Eloquent throughout |
| II. Service Layer | ✅ PASS | Four service classes carry all business logic; controllers delegate only |
| III. Role-Based Auth | ✅ PASS | `role:customer` on all routes; three Policy classes registered and checked |
| IV. Security | ✅ PASS | All five Form Requests validate inputs; ownership verified before update/delete; CSRF on all forms |
| V. Performance | ✅ PASS | No unbounded `->get()` on orders (paginated); N+1 resolved via `with()`; DB indexes in all migrations |
| VI. Phased Discipline | ✅ PASS | Cart system built first (dependency for checkout); order placement after cart; coupon creation UI deferred to Phase 6 |

---

## Project Structure

### Documentation (this feature)

```text
specs/004-cart-checkout/
├── plan.md                         ← this file
├── research.md                     ← Phase 0 output (all decisions resolved)
├── data-model.md                   ← Phase 1 output (entity schemas)
├── quickstart.md                   ← Phase 1 output (end-to-end verification steps)
├── contracts/
│   └── web-routes.md               ← Phase 1 output (route contracts + flash keys)
└── tasks.md                        ← Phase 2 output (/speckit-tasks command — not yet created)
```

### Source Code (repository root)

```text
app/
├── Enums/
│   └── OrderStatus.php             ← NEW (PHP 8.1 backed string enum)
├── Events/
│   └── (uses Laravel built-in Login event — no custom event needed)
├── Http/
│   ├── Controllers/
│   │   └── Customer/
│   │       ├── CartController.php          ← NEW (index, store, update, destroy)
│   │       ├── AddressController.php       ← NEW (index, create, store, edit, update, destroy)
│   │       ├── CheckoutController.php      ← NEW (index, store, applyCoupon, removeCoupon)
│   │       └── OrderController.php         ← NEW (index, show)
│   └── Requests/
│       └── Customer/
│           ├── StoreCartItemRequest.php    ← NEW
│           ├── UpdateCartItemRequest.php   ← NEW
│           ├── StoreAddressRequest.php     ← NEW
│           ├── UpdateAddressRequest.php    ← NEW
│           └── PlaceOrderRequest.php       ← NEW
├── Listeners/
│   └── MergeGuestCart.php          ← NEW (handles Illuminate\Auth\Events\Login)
├── Models/
│   ├── Cart.php                    ← NEW
│   ├── CartItem.php                ← NEW
│   ├── Address.php                 ← NEW
│   ├── Coupon.php                  ← NEW
│   ├── Order.php                   ← NEW (cast status to OrderStatus enum)
│   └── OrderItem.php               ← NEW (line_total accessor)
├── Policies/
│   ├── CartItemPolicy.php          ← NEW
│   ├── AddressPolicy.php           ← NEW
│   └── OrderPolicy.php             ← NEW
└── Services/
    ├── CartService.php             ← NEW
    ├── CouponService.php           ← NEW
    ├── CheckoutService.php         ← NEW
    └── OrderService.php            ← NEW

config/
└── ordering.php                    ← NEW (delivery_fee from .env)

database/
└── migrations/
    ├── 2026_05_25_100001_create_carts_table.php        ← NEW
    ├── 2026_05_25_100002_create_cart_items_table.php   ← NEW
    ├── 2026_05_25_100003_create_addresses_table.php    ← NEW
    ├── 2026_05_25_100004_create_coupons_table.php      ← NEW
    ├── 2026_05_25_100005_create_orders_table.php       ← NEW
    └── 2026_05_25_100006_create_order_items_table.php  ← NEW

resources/views/
├── customer/
│   ├── cart/
│   │   └── index.blade.php         ← NEW
│   ├── addresses/
│   │   ├── index.blade.php         ← NEW
│   │   ├── create.blade.php        ← NEW
│   │   └── edit.blade.php          ← NEW
│   ├── checkout/
│   │   └── index.blade.php         ← NEW
│   └── orders/
│       ├── index.blade.php         ← NEW
│       └── show.blade.php          ← NEW (also serves as confirmation page)
└── components/
    └── cart-badge.blade.php        ← NEW (header cart icon + count badge)

routes/
└── web.php                         ← MODIFY — add customer cart/address/checkout/order routes
```

**Structure Decision**: Standard Laravel monolith — single project root. New code follows the existing `app/Http/Controllers/Customer/`, `app/Services/`, `app/Policies/` conventions established in Phase 1.

---

## Implementation Gaps (what must be built)

### Gap 1 — Database Tables & Migrations (6 tables)

Six new migrations in FK-safe creation order:
1. `carts` (FK → `users`)
2. `cart_items` (FK → `carts`, `products`) — unique `(cart_id, product_id)`
3. `addresses` (FK → `users`)
4. `coupons` (standalone)
5. `orders` (FK → `users`, `addresses`, `coupons`)
6. `order_items` (FK → `orders`, `products`)

All migrations include `down()` methods. Indexes on all FKs plus `orders.status`, `orders.created_at`, `coupons.code` (unique), `coupons.is_active`.

---

### Gap 2 — Eloquent Models (6 models)

| Model | Key details |
|-------|-------------|
| `Cart` | `belongsTo User`; `hasMany CartItem`; `$fillable = ['user_id']` |
| `CartItem` | `belongsTo Cart`; `belongsTo Product`; `$fillable = ['cart_id','product_id','quantity','unit_price']` |
| `Address` | `belongsTo User`; `hasMany Order`; `$fillable = [label,address,city,phone,lat,lng]` |
| `Coupon` | `hasMany Order`; `$fillable = [code,discount_type,value,expires_at,usage_limit,times_used,is_active]` |
| `Order` | `belongsTo User/Address/Coupon`; `hasMany OrderItem`; status cast to `OrderStatus`; `$fillable` for all financial/meta fields |
| `OrderItem` | `belongsTo Order/Product`; `unit_price` snapshot; `getLineTotalAttribute()` accessor |

---

### Gap 3 — PHP Enum `App\Enums\OrderStatus`

Backed `string` enum with 7 cases: `pending`, `confirmed`, `preparing`, `ready_for_delivery`, `out_for_delivery`, `delivered`, `cancelled`. Registered in `Order` model's `$casts`.

---

### Gap 4 — Config `config/ordering.php`

New config file with `delivery_fee` key. Add `DELIVERY_FEE=5.00` to `.env.example`.

---

### Gap 5 — Service Classes (4 classes)

**`CartService`**:
- `getOrCreateCart(User $user): Cart` — resolves or creates the user's DB cart
- `addItem(User $user, int $productId, int $qty): CartItem` — upserts; increments qty if product exists; captures `unit_price` snapshot from `product->price`
- `updateItem(CartItem $item, int $qty): void`
- `removeItem(CartItem $item): void`
- `getItems(User $user): Collection<CartItem>` — eager-loaded with product
- `getSubtotal(User $user): float`
- `clearCart(User $user): void` — deletes all cart items (or the cart itself via cascade)
- `mergeSessionCart(User $user, array $sessionCart): void` — called by `MergeGuestCart` listener; existing DB items take precedence

**`CouponService`**:
- `validate(string $code): Coupon` — throws `CouponException` if invalid/expired/exhausted
- `calculateDiscount(Coupon $coupon, float $subtotal): float` — handles percentage vs fixed

**`CheckoutService`**:
- `buildSummary(User $user, ?Coupon $coupon): array` — returns subtotal, deliveryFee, discount, total
- `validateCart(User $user): void` — throws if cart is empty (FR-015)

**`OrderService`**:
- `createFromCart(User $user, int $addressId, ?Coupon $coupon, string $paymentMethod, ?string $notes): Order` — wrapped in DB transaction; creates Order + OrderItems from CartItems; increments coupon usage; clears cart

---

### Gap 6 — Event Listener `MergeGuestCart`

Listens to `Illuminate\Auth\Events\Login`. Reads `session('cart')`, calls `CartService::mergeSessionCart()`, then calls `Session::forget('cart')`. Registered in `AppServiceProvider::boot()` (Laravel 12 way).

---

### Gap 7 — Form Requests (5 classes)

| Request | Key Rules |
|---------|-----------|
| `StoreCartItemRequest` | `product_id`: required, exists active products; `quantity`: int 1–99 |
| `UpdateCartItemRequest` | `quantity`: int 1–99 |
| `StoreAddressRequest` / `UpdateAddressRequest` | label, address, city, phone required; lat/lng nullable numeric |
| `PlaceOrderRequest` | `address_id`: required, exists + owned by user; `payment_method`: in:cash_on_delivery; `notes`: nullable |

---

### Gap 8 — Policies (3 classes)

| Policy | Method | Logic |
|--------|--------|-------|
| `CartItemPolicy` | `update`, `delete` | `$user->id === $cartItem->cart->user_id` |
| `AddressPolicy` | `update`, `delete` | `$user->id === $address->user_id` |
| `OrderPolicy` | `view` | `$user->id === $order->user_id` |

---

### Gap 9 — Controllers (4 controllers)

All in `app/Http/Controllers/Customer/`. All inject services via constructor DI. All use `$this->authorize()` for ownership-sensitive actions.

**`CartController`**: index (render cart), store (add item), update (change qty), destroy (remove item).

**`AddressController`**: full resourceful CRUD (except `show`). On `destroy`, check for existing orders and return flash `address.has_orders` if constrained.

**`CheckoutController`**: `index` (render checkout page, guard against empty cart), `store` (place order, delegate to `OrderService`), `applyCoupon` (validate + store coupon in session), `removeCoupon` (flush session coupon).

**`OrderController`**: `index` (paginated history), `show` (detail / confirmation page).

---

### Gap 10 — Blade Views (~12 files)

| View | Description |
|------|-------------|
| `customer/cart/index` | Cart table with Alpine.js qty stepper, subtotal, delivery fee, total; link to checkout |
| `customer/addresses/index` | List of saved addresses with edit/delete actions |
| `customer/addresses/create` | Address form |
| `customer/addresses/edit` | Pre-filled address form |
| `customer/checkout/index` | Order summary, address selector, coupon field, payment method, notes, place order button |
| `customer/orders/index` | Paginated order history with status badge |
| `customer/orders/show` | Full order detail / confirmation page (items, address, financial summary, status) |
| `components/cart-badge` | Reusable header badge showing item count |

---

### Gap 11 — Route Registration

Add the route group to `routes/web.php` as defined in `contracts/web-routes.md`.

---

### Gap 12 — `AddressSeeder` stub update

Update `database/seeders/AddressSeeder.php` (stub created in Phase 3) to add a comment indicating this is where demo address seeding goes after Phase 4 address migrations exist. No functional seeding required in this phase.

---

## Complexity Tracking

No constitution violations. No complexity justification required.
