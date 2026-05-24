# Tasks: Cart & Checkout

**Input**: Design documents from `specs/004-cart-checkout/`

**Prerequisites**: plan.md ✅ spec.md ✅ research.md ✅ data-model.md ✅ contracts/web-routes.md ✅ quickstart.md ✅

**Tests**: No automated tests (Constitution v1.1.0 — no test requirement). Manual verification via `quickstart.md`.

**Organization**: Tasks are grouped by user story to enable independent implementation and testing of each story.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies on incomplete tasks)
- **[Story]**: Which user story this task belongs to (US1–US4)

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Config, enum, and event wiring that the entire feature depends on.

- [x] T001 Create `config/ordering.php` returning `['delivery_fee' => env('DELIVERY_FEE', 5.00)]`
- [x] T002 [P] Add `DELIVERY_FEE=5.00` to `.env` and `.env.example`
- [x] T003 [P] Create `app/Enums/OrderStatus.php` — backed string enum with 7 cases: `pending`, `confirmed`, `preparing`, `ready_for_delivery`, `out_for_delivery`, `delivered`, `cancelled`
- [x] T004 Register `MergeGuestCart` listener on `Illuminate\Auth\Events\Login` in `app/Providers/AppServiceProvider.php` boot method

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: All 6 migrations, 6 models, 3 policies, and route registration. Must be complete before any user story begins.

**⚠️ CRITICAL**: No user story work can begin until this phase is complete.

### Migrations (FK-safe creation order)

- [x] T005 Create migration `database/migrations/2026_05_25_100001_create_carts_table.php` — `id`, `user_id` (FK→users cascade), `timestamps`; unique index on `user_id`
- [x] T006 [P] Create migration `database/migrations/2026_05_25_100002_create_cart_items_table.php` — `id`, `cart_id` (FK→carts cascade), `product_id` (FK→products cascade), `quantity` unsignedSmallInteger, `unit_price` decimal(10,2), `timestamps`; unique on `(cart_id, product_id)`
- [x] T007 [P] Create migration `database/migrations/2026_05_25_100003_create_addresses_table.php` — `id`, `user_id` (FK→users cascade), `label` string(100), `address` string(255), `city` string(100), `phone` string(30), `latitude` decimal(10,7) nullable, `longitude` decimal(10,7) nullable, `timestamps`
- [x] T008 [P] Create migration `database/migrations/2026_05_25_100004_create_coupons_table.php` — `id`, `code` string(50) unique, `discount_type` enum(percentage,fixed), `value` decimal(8,2), `expires_at` timestamp nullable, `usage_limit` unsignedInteger nullable, `times_used` unsignedInteger default 0, `is_active` boolean default true, `timestamps`; indexes on `is_active`
- [x] T009 Create migration `database/migrations/2026_05_25_100005_create_orders_table.php` — `id`, `user_id` (FK→users restrict), `address_id` (FK→addresses restrict), `coupon_id` (FK→coupons set null, nullable), `status` string(30) default 'pending', `subtotal` decimal(10,2), `delivery_fee` decimal(10,2), `discount` decimal(10,2) default 0, `total` decimal(10,2), `payment_method` string(50) default 'cash_on_delivery', `notes` text nullable, `timestamps`; indexes on `status`, `created_at`
- [x] T010 Create migration `database/migrations/2026_05_25_100006_create_order_items_table.php` — `id`, `order_id` (FK→orders cascade), `product_id` (FK→products restrict), `quantity` unsignedSmallInteger, `unit_price` decimal(10,2), `timestamps`

### Models

- [x] T011 [P] Create `app/Models/Cart.php` — `$fillable = ['user_id']`; `belongsTo User`; `hasMany CartItem`
- [x] T012 [P] Create `app/Models/CartItem.php` — `$fillable = ['cart_id','product_id','quantity','unit_price']`; `belongsTo Cart`; `belongsTo Product`
- [x] T013 [P] Create `app/Models/Address.php` — `$fillable = ['user_id','label','address','city','phone','latitude','longitude']`; `belongsTo User`; `hasMany Order`
- [x] T014 [P] Create `app/Models/Coupon.php` — `$fillable = ['code','discount_type','value','expires_at','usage_limit','times_used','is_active']`; `$casts = ['expires_at' => 'datetime', 'is_active' => 'boolean']`; `hasMany Order`
- [x] T015 Create `app/Models/Order.php` — `$fillable` for all columns; `$casts = ['status' => OrderStatus::class]`; `belongsTo User/Address/Coupon`; `hasMany OrderItem`
- [x] T016 Create `app/Models/OrderItem.php` — `$fillable = ['order_id','product_id','quantity','unit_price']`; `belongsTo Order`; `belongsTo Product`; `getLineTotalAttribute()` accessor returning `$this->quantity * $this->unit_price`

### Policies

- [x] T017 [P] Create `app/Policies/CartItemPolicy.php` via `php artisan make:policy CartItemPolicy --model=CartItem` — implement `update` and `delete`: return `$user->id === $cartItem->cart->user_id`
- [x] T018 [P] Create `app/Policies/AddressPolicy.php` via `php artisan make:policy AddressPolicy --model=Address` — implement `update` and `delete`: return `$user->id === $address->user_id`
- [x] T019 [P] Create `app/Policies/OrderPolicy.php` via `php artisan make:policy OrderPolicy --model=Order` — implement `view`: return `$user->id === $order->user_id`

### Routes

- [x] T020 Add customer route group to `routes/web.php` — `role:customer` middleware, `/customer` prefix, `customer.` name prefix; register `cart` resource (index/store/update/destroy), `addresses` resource (except show), checkout routes (GET/POST `/checkout`, POST/DELETE `/checkout/coupon`), `orders` resource (index/show) — use exact registration block from `specs/004-cart-checkout/contracts/web-routes.md`

**Checkpoint**: Run `php artisan migrate:fresh --seed` — all 6 new tables must be created cleanly with no FK errors before proceeding.

---

## Phase 3: User Story 1 — Add Items to Cart (Priority: P1) 🎯 MVP

**Goal**: A logged-in customer can add products to a DB-backed cart, update quantities, remove items, and have the cart persist across sessions. Guest cart is stored in the PHP session and merged into the DB cart on login.

**Independent Test**: Visit `/menu`, click "Add to Cart" on a product, verify it appears in `/customer/cart` with correct price and quantity. Navigate away and return — cart persists.

### Implementation

- [x] T021 [P] [US1] Create `app/Http/Requests/Customer/StoreCartItemRequest.php` via `php artisan make:request Customer/StoreCartItemRequest` — rules: `product_id` required exists:products,id (with active scope check), `quantity` required integer min:1 max:99
- [x] T022 [P] [US1] Create `app/Http/Requests/Customer/UpdateCartItemRequest.php` via `php artisan make:request Customer/UpdateCartItemRequest` — rules: `quantity` required integer min:1 max:99
- [x] T023 [US1] Create `app/Services/CartService.php` — implement: `getOrCreateCart(User)`, `addItem(User, productId, qty)` (upsert: increment qty if exists, capture `unit_price` snapshot from `product->price`), `updateItem(CartItem, qty)`, `removeItem(CartItem)`, `getItems(User)` (eager-load product), `getSubtotal(User)`, `clearCart(User)`, `mergeSessionCart(User, array)` (skip existing products per research Decision 1)
- [x] T024 [US1] Create `app/Listeners/MergeGuestCart.php` — handle `Login` event: read `session('cart')`, call `CartService::mergeSessionCart()`, then `Session::forget('cart')`
- [x] T025 [US1] Create `app/Http/Controllers/Customer/CartController.php` via `php artisan make:controller Customer/CartController` — inject `CartService`; `index`: get items + subtotal + deliveryFee + total; `store`: call `CartService::addItem` (or update session cart if guest); `update`: authorize CartItemPolicy::update, call `CartService::updateItem`; `destroy`: authorize CartItemPolicy::delete, call `CartService::removeItem`
- [x] T026 [US1] Create `resources/views/customer/cart/index.blade.php` — table of cart items (product name, unit_price, Alpine.js qty stepper with form submit, line total, remove button); subtotal/delivery fee/total summary; "Proceed to Checkout" link; "Cart is empty" state when no items
- [x] T027 [P] [US1] Create `resources/views/components/cart-badge.blade.php` — Blade component showing cart icon with item-count badge; reads count from `auth()->user()->cart->cartItems->count()` (or 0 for guests via session count)
- [x] T028 [US1] Add `<x-cart-badge>` component to the customer-facing layout header (whichever shared layout wraps the menu and customer pages)

**Checkpoint**: Add a product from `/menu`, verify it appears in `/customer/cart`. Log out, add items as guest (session), log back in — guest items should be merged into DB cart. Adjust quantity, remove item — subtotal updates correctly.

---

## Phase 4: User Story 2 — Manage Delivery Address (Priority: P2)

**Goal**: A logged-in customer can create, edit, and delete named delivery addresses from their profile.

**Independent Test**: Visit `/customer/addresses`, add a new address with all required fields, verify it appears in the list. Edit the label, verify update. Delete it, verify removal.

### Implementation

- [x] T029 [P] [US2] Create `app/Http/Requests/Customer/StoreAddressRequest.php` via `php artisan make:request Customer/StoreAddressRequest` — rules: `label` required max:100, `address` required max:255, `city` required max:100, `phone` required max:30, `latitude` nullable numeric between:-90,90, `longitude` nullable numeric between:-180,180
- [x] T030 [P] [US2] Create `app/Http/Requests/Customer/UpdateAddressRequest.php` via `php artisan make:request Customer/UpdateAddressRequest` — same rules as `StoreAddressRequest`
- [x] T031 [US2] Create `app/Http/Controllers/Customer/AddressController.php` via `php artisan make:controller Customer/AddressController --resource` — inject authenticated user; `index`: list user's addresses; `create`: return form view; `store`: create address scoped to `auth()->user()`; `edit`: authorize AddressPolicy::update; `update`: authorize + update; `destroy`: authorize AddressPolicy::delete, check for related orders (return flash `address.has_orders` if constrained), else delete
- [x] T032 [P] [US2] Create `resources/views/customer/addresses/index.blade.php` — list saved addresses with label, city, phone; edit/delete buttons; "Add New Address" link; "No addresses yet" empty state
- [x] T033 [P] [US2] Create `resources/views/customer/addresses/create.blade.php` — address form (label, address, city, phone, optional lat/lng); validation error display; submit + cancel buttons
- [x] T034 [P] [US2] Create `resources/views/customer/addresses/edit.blade.php` — pre-filled address form using `$address`; same fields and validation display as create

**Checkpoint**: Full address CRUD works in isolation. Verify that attempting to delete an address with associated orders (if any exist) shows the `address.has_orders` flash and leaves the address intact.

---

## Phase 5: User Story 3 — Complete Checkout & Place Order (Priority: P3)

**Goal**: A logged-in customer with items in cart proceeds through checkout: selects address, optionally applies coupon, selects Cash on Delivery, adds optional notes, and places the order. A new order record is created and the cart is cleared.

**Independent Test**: Add product → go to checkout → select address → place order → verify redirect to confirmation page and cart is empty. Try placing with empty cart → verify redirect to menu with message.

### Implementation

- [x] T035 [US3] Create `app/Http/Requests/Customer/PlaceOrderRequest.php` via `php artisan make:request Customer/PlaceOrderRequest` — rules: `address_id` required exists:addresses,id (with `Rule::exists` scoped to `user_id = auth()->id()`), `payment_method` required in:cash_on_delivery, `notes` nullable string max:1000, `coupon_code` nullable string max:50
- [x] T036 [US3] Create `app/Services/CouponService.php` — implement `validate(string $code): Coupon` (throws `\Illuminate\Validation\ValidationException` or custom exception if not found / inactive / expired / exhausted); `calculateDiscount(Coupon, float $subtotal): float` (percentage: subtotal × value/100; fixed: min(value, subtotal))
- [x] T037 [US3] Create `app/Services/CheckoutService.php` — implement `buildSummary(User, ?Coupon): array` returning subtotal, deliveryFee, discount, total; `validateCart(User): void` throwing if cart is empty
- [x] T038 [US3] Create `app/Services/OrderService.php` — implement `createFromCart(User, int $addressId, ?Coupon, string $paymentMethod, ?string $notes): Order` wrapped in `DB::transaction`: build Order record from `CheckoutService::buildSummary`, create `OrderItem` rows from `CartItem` rows (copy `unit_price` snapshot), atomically increment `coupon->times_used` via `DB::table('coupons')->increment()`, call `CartService::clearCart`
- [x] T039 [US3] Create `app/Http/Controllers/Customer/CheckoutController.php` via `php artisan make:controller Customer/CheckoutController` — inject `CartService`, `CouponService`, `CheckoutService`, `OrderService`; `index`: guard empty cart (redirect to `menu.index`), build summary, load addresses; `store`: validate via `PlaceOrderRequest`, resolve optional coupon via `CouponService`, call `OrderService::createFromCart`, flush `session('checkout.coupon_id')`, redirect to `customer.orders.show`; `applyCoupon`: validate code via `CouponService`, store `coupon->id` in session, redirect back; `removeCoupon`: forget session key, redirect back
- [x] T040 [US3] Create `resources/views/customer/checkout/index.blade.php` — order summary table (items, qty, unit_price, line_total); address selector (`<select>` populated from `$addresses` + "Add new" link); coupon field with apply/remove buttons and inline discount feedback; payment method display (Cash on Delivery only); notes textarea; subtotal/delivery fee/discount/total breakdown; "Place Order" submit button; empty-state guard handled in controller

**Checkpoint**: Place a full order end-to-end. Verify: order record created with status `pending`, `order_items` have correct `unit_price` snapshots, `coupon.times_used` incremented, cart is empty after placement.

---

## Phase 6: User Story 4 — View Order Confirmation (Priority: P4)

**Goal**: After placing an order the customer sees a full-detail confirmation page. They can also browse their past orders.

**Independent Test**: After placing an order, verify the confirmation page shows item list, delivery address, financial summary, and order ID. Navigate to `/customer/orders` — the order appears in the history list.

### Implementation

- [x] T041 [US4] Create `app/Http/Controllers/Customer/OrderController.php` via `php artisan make:controller Customer/OrderController --resource` — `index`: paginate(10) user's orders (eager-load `address`, `orderItems.product`), return list view; `show`: authorize `OrderPolicy::view`, eager-load `address`, `orderItems.product`, `coupon`, return detail view
- [x] T042 [P] [US4] Create `resources/views/customer/orders/show.blade.php` — order detail / confirmation page: order ID, status badge, placed-at timestamp, order items table (product name, qty, unit_price, line_total), delivery address block, financial summary (subtotal, delivery fee, discount, total), payment method, customer notes, "View All Orders" link
- [x] T043 [P] [US4] Create `resources/views/customer/orders/index.blade.php` — paginated list of past orders: order ID, created_at, status badge, total, "View Details" link; "No orders yet" empty state

**Checkpoint**: Place a second order, verify it appears at the top of `/customer/orders`. Visit the detail page — all fields match the placed order. Change the product price via admin → revisit old order → `unit_price` on old order is unchanged (SC-006).

---

## Phase 7: Polish & Cross-Cutting Concerns

**Purpose**: Seeder stub update, navigation wiring, and end-to-end validation.

- [x] T044 [P] Update `database/seeders/AddressSeeder.php` — add comment block: `// TODO: seed demo addresses after Module 4 (Phase 4) address migrations are present`; no functional seeding required in this phase
- [x] T045 [P] Add navigation links to the customer layout — link to `/customer/cart`, `/customer/addresses`, `/customer/orders` in the customer nav menu
- [x] T046 Run `php artisan migrate:fresh --seed` and verify all 6 Phase 4 migrations complete without errors; verify existing Phase 1–3 seeded data is intact
- [x] T047 Execute all 13 verification steps in `specs/004-cart-checkout/quickstart.md` and confirm all expected outcomes pass

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: No dependencies — start immediately
- **Foundational (Phase 2)**: Depends on Phase 1 completion — **BLOCKS all user stories**
- **US1 Cart (Phase 3)**: Depends on Phase 2 (migrations + models + routes)
- **US2 Addresses (Phase 4)**: Depends on Phase 2; independent of US1 (no cart dependency)
- **US3 Checkout (Phase 5)**: Depends on Phase 2 + US1 (cart) + US2 (address selector)
- **US4 Confirmation (Phase 6)**: Depends on Phase 2 + US3 (order creation)
- **Polish (Phase 7)**: Depends on all user stories complete

### User Story Dependencies

| Story | Depends On | Can Start After |
|-------|-----------|----------------|
| US1 — Cart | Phase 2 | Foundational complete |
| US2 — Addresses | Phase 2 | Foundational complete (parallel with US1) |
| US3 — Checkout | Phase 2 + US1 + US2 | Both US1 and US2 checkpoints passed |
| US4 — Confirmation | Phase 2 + US3 | US3 checkpoint passed |

### Within Each User Story

- Form Requests (marked [P]) first — can run in parallel before controller
- Models before services
- Services before controllers
- Controllers before views
- Views last — depend on controller shape

### Parallel Opportunities

- T002, T003 (Phase 1) can run in parallel with T001
- T006, T007, T008 (migrations) can run in parallel after T005
- T011–T014 (models) can run in parallel after T005–T010
- T017, T018, T019 (policies) can run in parallel with models
- US1 (T021–T028) and US2 (T029–T034) can run in parallel after Phase 2

---

## Parallel Example: User Story 1

```bash
# After Phase 2 completes, launch these in parallel:
Task: "T021 Create StoreCartItemRequest in app/Http/Requests/Customer/"
Task: "T022 Create UpdateCartItemRequest in app/Http/Requests/Customer/"
Task: "T027 Create cart-badge component in resources/views/components/"

# Then implement CartService (T023) — depends on models from Phase 2
# Then CartController (T025) — depends on CartService
# Then cart/index view (T026) — depends on CartController shape
```

## Parallel Example: User Story 2

```bash
# After Phase 2 completes (in parallel with US1):
Task: "T029 Create StoreAddressRequest"
Task: "T030 Create UpdateAddressRequest"
# Then T031 AddressController → T032/T033/T034 views
```

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Complete Phase 1: Setup (T001–T004)
2. Complete Phase 2: Foundational (T005–T020) — run `migrate:fresh --seed`
3. Complete Phase 3: US1 Cart (T021–T028)
4. **STOP and VALIDATE**: Cart add/remove/persist works; guest merge works
5. Demo-ready: customer can browse menu and manage cart

### Incremental Delivery

1. Phase 1 + Phase 2 → database ready, routes registered
2. Phase 3 (US1) → cart fully functional → demo cart flow
3. Phase 4 (US2) → address CRUD complete → customer can save addresses
4. Phase 5 (US3) → checkout + order placement → **core revenue flow working**
5. Phase 6 (US4) → confirmation page + order history → full customer journey
6. Phase 7 → polish, seeder stub, end-to-end quickstart validation

### Total Task Count: 47 tasks

| Phase | Tasks | Count |
|-------|-------|-------|
| Phase 1: Setup | T001–T004 | 4 |
| Phase 2: Foundational | T005–T020 | 16 |
| Phase 3: US1 Cart | T021–T028 | 8 |
| Phase 4: US2 Addresses | T029–T034 | 6 |
| Phase 5: US3 Checkout | T035–T040 | 6 |
| Phase 6: US4 Confirmation | T041–T043 | 3 |
| Phase 7: Polish | T044–T047 | 4 |

---

## Notes

- [P] tasks = different files, no incomplete task dependencies — safe to parallelise
- [Story] label maps every task to its user story for traceability
- No automated tests — manual verification via `specs/004-cart-checkout/quickstart.md`
- Price snapshot rule: `OrderItem.unit_price` is written once at order creation and **never updated** — critical for SC-006
- Coupon increment must be inside the same `DB::transaction` as order creation — critical for correctness under concurrent requests
- Commit after each phase checkpoint before proceeding to the next
