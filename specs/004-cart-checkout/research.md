# Research: Cart & Checkout

**Feature**: `004-cart-checkout` | **Phase**: 0 | **Date**: 2026-05-25

---

## Research Questions

The spec was well-specified; the items below were validated rather than truly unknown.

---

### Decision 1 — Guest Cart Storage Strategy

**Question**: Should guest carts be stored in the database (with a `session_id` column) or in the PHP session?

**Decision**: PHP session array (`session('cart', [])`) for guest carts.

**Rationale**:
- Avoids orphaned DB rows for abandoned guest sessions.
- Consistent with Laravel's default stateful session handling (database driver already in use).
- Simple to merge: on `Login` event, read `session('cart')`, upsert into the authenticated user's DB cart, then flush the session key.
- Spec assumption confirms: guest cart is best-effort; conflicts resolved in favour of the existing DB cart.

**Alternatives considered**:
- DB guest cart (with nullable `user_id` + `session_id`): cleaner for analytics but adds a scheduled cleanup job and extra complexity not warranted in Phase 4.

---

### Decision 2 — Delivery Fee Configuration

**Question**: Where should the fixed delivery fee value live?

**Decision**: `config('ordering.delivery_fee')` backed by `.env` key `DELIVERY_FEE` defaulting to `5.00`.

**Rationale**:
- The spec states delivery fee is a "fixed value configured at the system level".
- Using `config()` is required by Constitution Principle I (no `env()` outside config files).
- A single `config/ordering.php` file is sufficient; no DB config table needed in Phase 4.

**Alternatives considered**:
- Hardcoded constant in `OrderService`: violates the "no magic numbers" principle and makes per-environment customisation impossible.
- DB-backed `settings` table: overkill for Phase 4; reserved for Phase 6+ admin configuration module.

---

### Decision 3 — Coupon Usage Tracking

**Question**: Should `times_used` be tracked in the `coupons` table, and is it incremented atomically?

**Decision**: Yes — `times_used` integer column (default 0) on the `coupons` table, incremented via `DB::table('coupons')->where('id', $id)->increment('times_used')` inside a database transaction wrapping the order creation.

**Rationale**:
- Validates against `usage_limit` on every coupon apply attempt (`times_used < usage_limit`).
- Atomic increment inside the order transaction prevents double-spending under concurrent requests.

**Alternatives considered**:
- Count `order_items` grouped by coupon at validation time: correct but expensive; adds an N+1 risk on every checkout page load.

---

### Decision 4 — Alpine.js Cart Reactivity Scope

**Question**: Full Alpine component with `fetch()` calls, or simpler Blade-form approach?

**Decision**: Blade form submissions (standard POST/DELETE) with Alpine.js used only for the live quantity stepper and cart badge count display. No full JS SPA for cart management.

**Rationale**:
- Constitution Principle I mandates Blade + Alpine.js for Phase 1–5; no React/Vue.
- The spec does not require real-time cross-tab sync or WebSocket updates for the cart.
- Standard HTTP form submissions keep the cart state server-authoritative, eliminating sync drift.
- Alpine.js `x-data` component handles the local stepper (increment/decrement input) and updates the badge from a `<meta name="cart-count">` injected by the layout.

**Alternatives considered**:
- Full Alpine `fetch()` AJAX cart: valid for UX polish, but adds JS error-handling complexity; can be layered in without architecture changes if desired later.

---

### Decision 5 — Cart Merge on Login Trigger

**Question**: Where should the guest-to-user cart merge be triggered?

**Decision**: A `MergeGuestCart` listener attached to Laravel's built-in `Illuminate\Auth\Events\Login` event, registered in `EventServiceProvider` (or `AppServiceProvider` in Laravel 12).

**Rationale**:
- Leverages Laravel's event system (Constitution Principle I — framework conventions first).
- Fires automatically after any login path (Breeze web login, remember-me restoration, etc.).
- Keeps `CartService::merge(User $user, array $sessionCart)` as the single business logic point.

**Alternatives considered**:
- Middleware on first authenticated request: fires on every request, not just login; would require a "already merged" flag.
- Override `AuthenticatedSessionController::store()`: too tightly coupled to Breeze internals.

---

### Decision 6 — Price Snapshot Field Naming

**Question**: `cart_items.price` vs `cart_items.unit_price` and `order_items.price` vs `order_items.unit_price`?

**Decision**: Use `unit_price` on both `cart_items` and `order_items` to be unambiguous (avoids confusion with a potential future `total_price` column).

**Rationale**:
- PLAN.md uses generic `price`; the spec calls it "price at the time of adding/order placement".
- `unit_price` is self-documenting and aligns with e-commerce conventions.

---

### Decision 7 — Order Status Enum

**Question**: PHP 8.1 backed enum or string column with const array?

**Decision**: PHP 8.1 backed `string` enum `App\Enums\OrderStatus` (`pending`, `confirmed`, `preparing`, `ready_for_delivery`, `out_for_delivery`, `delivered`, `cancelled`). Cast on the `Order` model.

**Rationale**:
- PHP 8.3 is in use (Technical Context); enums are fully supported.
- Constitution Principle V (Performance by Default) — adding a DB index on `orders.status` (string) is straightforward regardless.
- PLAN.md lists exactly these 7 statuses.

---

## Summary — All Clarifications Resolved

| # | Question | Resolution |
|---|----------|------------|
| 1 | Guest cart storage | PHP session array |
| 2 | Delivery fee configuration | `config/ordering.php` + `.env DELIVERY_FEE` |
| 3 | Coupon usage tracking | `times_used` column, incremented atomically in order transaction |
| 4 | Alpine.js scope | Local stepper + badge only; Blade forms for state changes |
| 5 | Cart merge trigger | `Login` event → `MergeGuestCart` listener |
| 6 | Price field naming | `unit_price` on both `cart_items` and `order_items` |
| 7 | Order status type | PHP 8.1 backed string enum `App\Enums\OrderStatus` |
