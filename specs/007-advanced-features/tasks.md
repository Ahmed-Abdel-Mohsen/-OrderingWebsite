# Tasks: Advanced Features

**Input**: Design documents from `specs/007-advanced-features/`

**Prerequisites**: plan.md ✅ spec.md ✅ research.md ✅ data-model.md ✅ contracts/api-routes.md ✅ contracts/broadcast-events.md ✅ quickstart.md ✅

**Tests**: No automated tests (Constitution v1.1.0 — no test requirement; spec assumption). Manual verification via `quickstart.md`.

**Organization**: Tasks are grouped by user story to enable independent implementation and testing of each story.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies on incomplete tasks)
- **[Story]**: Which user story this task belongs to (US1–US5)

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Install packages, publish vendor assets, and create shared configuration before feature work.

- [x] T001 Verify Phase 6 prerequisites exist — `app/Services/OrderService.php` (`transitionTo`, `createFromCart`), `app/Events/OrderStatusChanged.php`, `app/Events/OrderAssigned.php`, `app/Listeners/SendOrderStatusNotifications.php`, `app/Http/Controllers/Customer/CheckoutController.php`, `resources/views/components/notification-bell.blade.php`, and `database/migrations/0001_01_01_000002_create_jobs_table.php`
- [x] T002 Run `composer require laravel/sanctum stripe/stripe-php` and `npm install laravel-echo pusher-js`
- [x] T003 [P] Publish Sanctum assets via `php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"` and run `php artisan install:broadcasting` to generate `routes/channels.php` and broadcasting config
- [x] T004 [P] Create `config/payments.php` — keys for `default_provider`, `currency`, `stripe.key/secret/webhook_secret`, `abandoned_payment_hours`; read from env per `specs/007-advanced-features/data-model.md`
- [x] T005 [P] Update `.env.example` with `PAYMENT_*`, `STRIPE_*`, `BROADCAST_CONNECTION`, `PUSHER_*`, `VITE_PUSHER_*`, and `SANCTUM_STATEFUL_DOMAINS` per `specs/007-advanced-features/quickstart.md`

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Database schema, payment enum/model, API/broadcast routing skeleton, Echo frontend setup, and service bindings. Must complete before user stories.

**⚠️ CRITICAL**: No user story work can begin until this phase is complete.

### Migrations

- [x] T006 Create migration `database/migrations/xxxx_add_payment_status_to_orders_table.php` — add `payment_status` string(20) default `not_required`; index `(payment_status, created_at)`; include `down()`
- [x] T007 [P] Create migration `database/migrations/xxxx_create_payment_transactions_table.php` — schema per `specs/007-advanced-features/data-model.md`; unique `provider_reference`; include `down()`
- [x] T008 Run `php artisan migrate` and verify `payment_status` column, `payment_transactions`, and `personal_access_tokens` tables exist

### Enums & Models

- [x] T009 Create `app/Enums/PaymentStatus.php` — cases: `NotRequired`, `Pending`, `Paid`, `Failed`, `Refunded` with string values per data-model
- [x] T010 Create `app/Models/PaymentTransaction.php` via `php artisan make:model PaymentTransaction` — `$fillable`, casts, `belongsTo Order`; scopes for pending/succeeded
- [x] T011 Extend `app/Models/Order.php` — add `payment_status` to `$fillable`; cast to `PaymentStatus`; add `paymentTransactions()` hasMany and `latestPaymentTransaction()` hasOne latest

### Payment Contract & Bindings

- [x] T012 Create `app/Contracts/PaymentGateway.php` — methods `createCheckoutSession(Order $order)`, `handleWebhook(Request $request)`, `refund(PaymentTransaction $transaction)` returning typed result DTOs (create simple value objects in `app/DataTransferObjects/Payments/` or inline arrays documented in interface)
- [x] T013 Register `PaymentGateway` → `StripeGateway` binding in `app/Providers/AppServiceProvider.php` when `config('payments.default_provider') === 'stripe'`

### API & Bootstrap

- [x] T014 Modify `bootstrap/app.php` — register `api: __DIR__.'/../routes/api.php'` in `withRouting()`; add `$middleware->statefulApi()` for Sanctum if needed; exclude `webhooks/*` from CSRF verification
- [x] T015 Create `routes/api.php` skeleton — prefix `v1`, name prefix `api.v1.`; placeholder route group structure per `specs/007-advanced-features/contracts/api-routes.md`
- [x] T016 Extend `app/Models/User.php` — add `Laravel\Sanctum\HasApiTokens` trait

### Broadcasting Frontend

- [x] T017 Create `resources/js/echo.js` — configure Laravel Echo with Pusher using `import.meta.env.VITE_PUSHER_APP_KEY` and `VITE_PUSHER_APP_CLUSTER`
- [x] T018 Modify `resources/js/app.js` — import `./echo` when broadcasting enabled

### Logging

- [x] T019 [P] Add `payments` log channel in `config/logging.php` — daily driver to `storage/logs/payments.log`

### Channel Authorization (skeleton)

- [x] T020 Create or extend `routes/channels.php` — stub private channel definitions for `order.{orderId}`, `kitchen`, `delivery.{userId}`, `user.{userId}` per `specs/007-advanced-features/contracts/broadcast-events.md` (implement auth callbacks in story phases)

**Checkpoint**: Migrations applied; `Order` has `payment_status`; `PaymentTransaction` creatable via tinker; `routes/api.php` and `routes/channels.php` exist; Echo JS file present.

---

## Phase 3: User Story 1 — Customer Pays Online at Checkout (Priority: P1) 🎯 MVP

**Goal**: Customer chooses COD or Stripe card payment at checkout; online payments create a pending-paid order flow with webhook reconciliation; admin sees payment details.

**Independent Test**: Log in as customer, checkout with Stripe test card `4242 4242 4242 4242`, verify order `payment_status=paid`. Repeat with COD — no regression. Admin order detail shows transaction reference.

### Implementation

- [x] T021 [US1] Create `app/Services/Gateways/StripeGateway.php` implementing `PaymentGateway` — Stripe Checkout Session creation with success/cancel URLs; webhook signature verification via `Stripe\Webhook::constructEvent()`; idempotent processing using `provider_event_id` per `specs/007-advanced-features/research.md` Decision 1
- [x] T022 [US1] Create `app/Services/PaymentService.php` — `initiatePayment(Order): string` (redirect URL), `confirmPayment(string $sessionId): void`, `processWebhook(Request): void`; resolve gateway from config; log to `payments` channel
- [x] T023 [US1] Extend `app/Services/OrderService.php` `createFromCart()` — set `payment_status` to `not_required` for COD and `pending` for `stripe`; add `payment_method` validation passthrough
- [x] T024 [US1] Extend `app/Http/Requests/Customer/PlaceOrderRequest.php` — allow `payment_method` in `cash_on_delivery,stripe`
- [x] T025 [US1] Modify `app/Http/Controllers/Customer/CheckoutController.php` — inject `PaymentService`; COD path unchanged; Stripe path creates order then redirects to `PaymentService::initiatePayment()`; add `stripeSuccess()` and `stripeCancel()` actions
- [x] T026 [US1] Modify `resources/views/customer/checkout/index.blade.php` — radio/select for COD vs "Pay with Card (Stripe)"; preserve existing address/coupon/notes UI
- [x] T027 [US1] Create `app/Http/Controllers/Webhooks/StripeWebhookController.php` — single `__invoke` delegating to `PaymentService::processWebhook()`; return 200/400 appropriately
- [x] T028 [US1] Register routes in `routes/web.php` — `GET customer/checkout/stripe/success`, `GET customer/checkout/stripe/cancel` (auth customer group); `POST webhooks/stripe` (no auth) named `webhooks.stripe`
- [x] T029 [US1] Modify `resources/views/admin/orders/show.blade.php` — display `payment_method`, `payment_status`, and latest `PaymentTransaction` `provider_reference` when online payment
- [x] T030 [US1] Create Stripe cancel/failure view or flash handling in `CheckoutController` — user-friendly retry message and link back to checkout with cart guidance per FR-007

**Checkpoint**: Stripe test payment completes; webhook updates order if success URL skipped; COD checkout unchanged; admin sees payment block.

---

## Phase 4: User Story 2 — Customer Tracks Order Status in Real Time (Priority: P2)

**Goal**: Customer order detail page updates status and timeline live via Echo when staff change order status.

**Independent Test**: Open customer order detail in one browser; admin confirms order in another — status updates within ~5 seconds without refresh.

### Implementation

- [x] T031 [US2] Create `app/Events/OrderStatusUpdated.php` implementing `ShouldBroadcast` — channel `private-order.{orderId}`; broadcast as `order.status.updated`; payload per `specs/007-advanced-features/contracts/broadcast-events.md`
- [x] T032 [US2] Create `app/Listeners/BroadcastOrderStatusUpdate.php` — listen to `OrderStatusChanged`; build timeline entry from latest `OrderStatusHistory`; dispatch `OrderStatusUpdated`
- [x] T033 [US2] Register `BroadcastOrderStatusUpdate` on `OrderStatusChanged` in `app/Providers/AppServiceProvider.php` (or `EventServiceProvider`)
- [x] T034 [US2] Implement `routes/channels.php` authorization for `order.{orderId}` — allow order owner or roles admin/kitchen/delivery
- [x] T035 [US2] Modify `resources/views/customer/orders/show.blade.php` — Alpine/Echo subscription to `private-order.{id}` listening for `.order.status.updated`; update status badge and append timeline row; unsubscribe on terminal status; wrap in `@if(config('broadcasting.default') !== 'null')`

**Checkpoint**: Live status updates on customer order page. Manual refresh still works when Pusher disabled.

---

## Phase 5: User Story 3 — Kitchen and Delivery Staff See Live Queue Updates (Priority: P3)

**Goal**: Kitchen and delivery dashboards add/remove/update queue rows in real time without page refresh.

**Independent Test**: Kitchen dashboard open; admin confirms order — row appears without refresh. Delivery dashboard open; admin assigns order — row appears for assigned staff.

### Implementation

- [x] T036 [P] [US3] Create `app/Events/KitchenQueueUpdated.php` implementing `ShouldBroadcast` — channel `private-kitchen`; broadcast as `kitchen.queue.updated`; payload with `action` + order summary per contract
- [x] T037 [P] [US3] Create `app/Events/DeliveryQueueUpdated.php` implementing `ShouldBroadcast` — channel `private-delivery.{deliveryUserId}`; broadcast as `delivery.queue.updated`
- [x] T038 [US3] Create `app/Listeners/BroadcastKitchenQueueUpdate.php` — listen to `OrderStatusChanged`; emit `added`/`updated`/`removed` for kitchen-relevant transitions (`confirmed`, `preparing`, `ready_for_delivery`, `cancelled`)
- [x] T039 [US3] Create `app/Listeners/BroadcastDeliveryQueueUpdate.php` — listen to `OrderAssigned` and delivery-relevant `OrderStatusChanged` events; target assigned delivery user channel
- [x] T040 [US3] Register both listeners in `app/Providers/AppServiceProvider.php`
- [x] T041 [US3] Implement `routes/channels.php` authorization for `kitchen` (roles kitchen/admin) and `delivery.{userId}` (owner or admin)
- [x] T042 [US3] Modify `resources/views/kitchen/orders/index.blade.php` — Echo subscription to `private-kitchen`; insert/update/remove table rows on `.kitchen.queue.updated`
- [x] T043 [US3] Modify `resources/views/delivery/orders/index.blade.php` — Echo subscription to `private-delivery.{authId}`; same DOM update pattern

**Checkpoint**: Kitchen and delivery queues update live across multiple open tabs.

---

## Phase 6: User Story 4 — Mobile Client Uses Versioned REST API (Priority: P4)

**Goal**: Sanctum-authenticated `/api/v1/*` endpoints for menu, cart, checkout, orders, profile, and addresses with consistent JSON resources.

**Independent Test**: `curl` login → list products → add to cart → place COD order → fetch order detail using Bearer token only (see `specs/007-advanced-features/quickstart.md` §10–12).

### API Resources & Requests

- [x] T044 [P] [US4] Create `app/Http/Requests/API/V1/RegisterRequest.php` — name, email unique, password confirmed min 8
- [x] T045 [P] [US4] Create `app/Http/Requests/API/V1/LoginRequest.php` — email, password required
- [x] T046 [P] [US4] Create `app/Http/Requests/API/V1/PlaceOrderRequest.php` — address_id exists for user, payment_method in `cash_on_delivery,stripe`, optional coupon_code and notes
- [x] T047 [P] [US4] Create `app/Http/Resources/V1/ProductResource.php` — id, name, slug, description, price, is_available, category, image_url
- [x] T048 [P] [US4] Create `app/Http/Resources/V1/CartResource.php` — items array, subtotal, delivery_fee, total
- [x] T049 [P] [US4] Create `app/Http/Resources/V1/OrderResource.php` — summary + detail modes with items, address, timeline, payment_status
- [x] T050 [P] [US4] Create `app/Http/Resources/V1/AddressResource.php` — label, address, city, phone fields

### Controllers

- [x] T051 [US4] Create `app/Http/Controllers/API/V1/AuthController.php` — `register`, `login` (issue Sanctum token), `logout` (revoke current token)
- [x] T052 [P] [US4] Create `app/Http/Controllers/API/V1/CategoryController.php` — paginated index delegating to existing category/product query patterns
- [x] T053 [P] [US4] Create `app/Http/Controllers/API/V1/ProductController.php` — paginated index with category_id/search filters; show single product
- [x] T054 [US4] Create `app/Http/Controllers/API/V1/CartController.php` — show, store, update, destroy delegating to `CartService`; reuse web Form Requests where possible
- [x] T055 [US4] Create `app/Http/Controllers/API/V1/CheckoutController.php` — store action delegating to `OrderService` + `PaymentService` for stripe (return `checkout_url` in JSON)
- [x] T056 [US4] Create `app/Http/Controllers/API/V1/OrderController.php` — paginated index (owner scoped), show with `OrderPolicy::view`
- [x] T057 [P] [US4] Create `app/Http/Controllers/API/V1/ProfileController.php` — show authenticated user profile
- [x] T058 [P] [US4] Create `app/Http/Controllers/API/V1/AddressController.php` — CRUD delegating to existing address logic/policies

### Routes & Rate Limiting

- [x] T059 [US4] Complete `routes/api.php` — register all v1 routes per `specs/007-advanced-features/contracts/api-routes.md`; middleware `auth:sanctum` + `role:customer` on protected routes; throttle auth routes 10/min and API 60/min in `bootstrap/app.php` or route group

**Checkpoint**: Full API customer journey works via curl/Postman. Validation errors return 422 JSON with field errors.

---

## Phase 7: User Story 5 — Users Receive Live In-App Notifications (Priority: P5)

**Goal**: Notification bell badge and dropdown update live when database notifications are created.

**Independent Test**: Customer logged in with bell visible; admin confirms order — badge increments without refresh; click navigates and marks read.

### Implementation

- [x] T060 [US5] Create `app/Events/NotificationReceived.php` implementing `ShouldBroadcast` — channel `private-user.{userId}`; broadcast as `notification.received`; payload per contract
- [x] T061 [US5] Modify `app/Listeners/SendOrderStatusNotifications.php` — after `$user->notify()`, dispatch `NotificationReceived` with notification data for customer recipients
- [x] T062 [US5] Modify `app/Listeners/SendOrderAssignedNotification.php` — dispatch `NotificationReceived` for assigned delivery staff
- [x] T063 [US5] Implement `routes/channels.php` authorization for `user.{userId}` — authenticated user id must match
- [x] T064 [US5] Modify `resources/views/components/notification-bell.blade.php` — Echo subscription to `private-user.{authId}`; increment unread count and prepend notification item on `.notification.received`; guard when broadcasting disabled

**Checkpoint**: Live notification bell updates for customers and delivery staff. `/notifications` page still shows full history after reconnect.

---

## Phase 8: Polish & Cross-Cutting Concerns

**Purpose**: Demo data, asset build, and end-to-end validation.

- [x] T065 [P] Update `database/seeders/OrderSeeder.php` — add one sample order with `payment_method=stripe`, `payment_status=paid`, and related `PaymentTransaction` row for admin demo
- [x] T066 [P] Ensure `PaymentService` and `StripeGateway` log payment initiation, webhook receipt, idempotent skips, and signature failures to `payments` channel (FR-026)
- [x] T067 Run `npm run build` after Echo env vars configured
- [x] T068 Walk through `specs/007-advanced-features/quickstart.md` — verify SC-001 through SC-010 checklist; fix any gaps found

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: No dependencies — start immediately
- **Foundational (Phase 2)**: Depends on Setup — **BLOCKS all user stories**
- **User Stories (Phases 3–7)**: Depend on Foundational completion
- **Polish (Phase 8)**: Depends on desired user stories being complete

### User Story Dependencies

| Story | Depends on | Can parallel with |
|-------|------------|-------------------|
| **US1 (P1)** | Phase 2 | — (MVP first) |
| **US2 (P2)** | Phase 2, Echo setup (T017–T018) | US4 (partial) |
| **US3 (P3)** | Phase 2, Echo setup | US2 after T034 channels pattern established |
| **US4 (P4)** | Phase 2 (Sanctum); Stripe checkout in API benefits from US1 (T055) | US1 after T023 OrderService payment_status |
| **US5 (P5)** | Phase 2, Phase 6 notifications (exists), Echo setup | US2/US3 |

**Recommended order**: Setup → Foundational → **US1 (MVP)** → US4 (API) → US2 → US3 → US5 → Polish

US2/US3/US5 share broadcasting infrastructure; US4 is largely independent except Stripe checkout JSON response needs US1 `PaymentService`.

### Within Each User Story

- Migrations/models before services
- Services before controllers
- Controllers before views/routes
- Backend before Echo frontend subscriptions

### Parallel Opportunities

- **Phase 1**: T003, T004, T005 in parallel after T002
- **Phase 2**: T007 with T006; T019 parallel with T014–T018; T047–T050 all parallel (Phase 6 resources)
- **Phase 5**: T036, T037 parallel; T042, T043 parallel after listeners
- **Phase 6**: T044–T050 parallel; T052, T053, T057, T058 parallel after resources
- **Phase 8**: T065, T066 parallel

---

## Parallel Example: User Story 4

```bash
# Launch API resources together:
T047 ProductResource.php
T048 CartResource.php
T049 OrderResource.php
T050 AddressResource.php

# Launch read-only controllers together:
T052 CategoryController.php
T053 ProductController.php
T057 ProfileController.php
T058 AddressController.php
```

---

## Parallel Example: User Story 3

```bash
# Launch broadcast events together:
T036 KitchenQueueUpdated.php
T037 DeliveryQueueUpdated.php

# Launch dashboard Echo subscriptions together (after listeners):
T042 kitchen/orders/index.blade.php
T043 delivery/orders/index.blade.php
```

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Complete Phase 1: Setup
2. Complete Phase 2: Foundational
3. Complete Phase 3: User Story 1 (Stripe payments + COD regression)
4. **STOP and VALIDATE**: `quickstart.md` §4–§5
5. Demo/deploy if ready

### Incremental Delivery

1. Setup + Foundational → infrastructure ready
2. US1 → online payments → validate → demo (**MVP**)
3. US4 → mobile API → validate → demo
4. US2 → customer live tracking → validate
5. US3 → staff live dashboards → validate
6. US5 → live notification bell → validate
7. Polish → full quickstart walkthrough

### Parallel Team Strategy

1. Team completes Setup + Foundational together
2. Once Foundational is done:
   - **Developer A**: US1 (payments)
   - **Developer B**: US4 (API) — start with auth/menu/cart; checkout after US1 merges
   - **Developer C**: US2 + US3 + US5 (broadcasting) — after US1 events stable

---

## Notes

- No PHPUnit/Feature tests generated — manual verification only per spec
- Use `php artisan make:*` for controllers, models, requests where generators exist
- Stripe webhook local testing: `stripe listen --forward-to localhost:8000/webhooks/stripe`
- Queue worker required: `php artisan queue:work` (notification listeners use ShouldQueue)
- Rebuild frontend after `.env` Vite changes: `npm run build`
- Commit after each task or logical group
- Stop at any **Checkpoint** to validate story independently

---

## Task Summary

| Phase | Story | Tasks | Count |
|-------|-------|-------|-------|
| 1 | Setup | T001–T005 | 5 |
| 2 | Foundational | T006–T020 | 15 |
| 3 | US1 P1 | T021–T030 | 10 |
| 4 | US2 P2 | T031–T035 | 5 |
| 5 | US3 P3 | T036–T043 | 8 |
| 6 | US4 P4 | T044–T059 | 16 |
| 7 | US5 P5 | T060–T064 | 5 |
| 8 | Polish | T065–T068 | 4 |
| **Total** | | | **68** |

**Suggested MVP scope**: Phases 1–3 (T001–T030) — 30 tasks — delivers online payments with COD regression.

**Parallel opportunities**: 22 tasks marked `[P]`
