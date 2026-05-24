# Implementation Plan: Advanced Features

**Branch**: `007-advanced-features` | **Date**: 2026-05-25 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `specs/007-advanced-features/spec.md`

---

## Summary

Implement Phase 7 of the restaurant ordering system: online card payments (Stripe behind a pluggable gateway), real-time order/queue/notification updates (Laravel Echo + Pusher), and a versioned v1 REST API for mobile clients (Laravel Sanctum).

Phases 1–6 established auth, menu, cart/checkout (COD only), order fulfilment, notifications, analytics, reviews, and coupons. Phase 7 extends this with:

- New `payment_transactions` table + `payment_status` on orders
- `PaymentService` + `StripeGateway` implementing `PaymentGateway` interface
- Laravel Sanctum token auth + `routes/api.php` with `/api/v1/*` endpoints
- 4 broadcast event classes + Echo subscriptions on customer order, kitchen, delivery, notification bell
- Stripe webhook controller + checkout redirect routes
- ~12 API controllers, ~8 API resources, payment + broadcast config

No automated tests (per spec assumption and Constitution v1.1.0). Manual verification via `quickstart.md`.

---

## Technical Context

**Language/Version**: PHP 8.3+ / Laravel 12

**Primary Dependencies**: Spatie Laravel Permission 6.x, Laravel Breeze, Laravel Sanctum (new), Stripe PHP SDK (new), Laravel Echo + Pusher JS (new), Eloquent ORM, Alpine.js 3.x, Tailwind CSS 3.x

**Storage**: MySQL — 1 new table (`payment_transactions`), 1 Sanctum table (`personal_access_tokens`), 1 additive column on `orders`

**Testing**: None (Constitution v1.1.0 — manual verification via `quickstart.md`)

**Target Platform**: XAMPP (local development), Linux/Nginx (production)

**Project Type**: Web application + REST API — multi-role restaurant ordering system

**Performance Goals**:
- Order status broadcast delivered within 5 seconds (SC-003, SC-004)
- API list endpoints under 2 seconds for 500 products (SC-006)
- Payment confirmation reflected within 30 seconds via webhook (SC-002)
- COD checkout unchanged — no added latency (SC-010)

**Constraints**:
- Service layer mandatory — `PaymentService` owns all payment logic; API controllers delegate to existing services (Principles II, IV)
- `PaymentGateway` interface for provider abstraction (FR-002, Constitution Technology Stack)
- Sanctum for API tokens; web session auth unchanged for Blade
- Private broadcast channels with authorization in `routes/channels.php` (Principle III)
- Webhook route CSRF-exempt with signature verification (Principle IV)
- Rate limiting on API auth (10/min) and API routes (60/min) (FR-023)
- Blade + Alpine.js + Echo — no Inertia/React
- Feature-flag broadcasting when Pusher keys absent (graceful degradation FR-014)
- No automated tests (user instruction)

**Scale/Scope**: 1 new entity, 2 migrations + Sanctum migration, 1 new enum, 1 new service + 1 gateway interface + 1 Stripe adapter, ~12 API controllers, ~8 API resources, 4 broadcast events, 2 broadcast listeners, 1 webhook controller, 4 modified Blade views + Echo JS setup, 1 new config file, `routes/api.php` + `routes/channels.php`

---

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-checked post-design below.*

### Pre-Design Check

| Principle | Status | Notes |
|-----------|--------|-------|
| I. Laravel Conventions First | ✅ PASS | Artisan migrations, API resources, config/payments.php, routes/api.php |
| II. Service Layer Architecture | ✅ PASS | PaymentService + gateway interface; API controllers delegate to Cart/Order/Checkout services |
| III. Role-Based Authorization | ✅ PASS | API routes use auth:sanctum + role:customer; broadcast channel auth by role/ownership |
| IV. Security & Validation First | ✅ PASS | Form Requests for API; Stripe webhook signature; rate limits; no card data on server |
| V. Performance by Default | ✅ PASS | Paginated API lists; eager loading in API resources; broadcast async where applicable |
| VI. Phased Implementation | ✅ PASS | Implements constitution-deferred real-time + payments after Phases 1–6 complete; additive migrations only |

**Note**: Constitution Technology Stack references "Phase 6" for Echo/Pusher/payments; project PLAN.md schedules these as Phase 7 (`006-polish-optimization` completed first). This phase fulfils those deferred items.

**Complexity violations**: None.

### Post-Design Re-Check

| Principle | Status | Notes |
|-----------|--------|-------|
| I. Laravel Conventions | ✅ PASS | Sanctum HasApiTokens on User; PaymentStatus enum; standard broadcast event pattern |
| II. Service Layer | ✅ PASS | OrderService extended for payment_status; no payment logic in controllers |
| III. Role-Based Auth | ✅ PASS | Channel policies mirror web route access; OrderPolicy reused for API |
| IV. Security | ✅ PASS | Webhook idempotency; API token revocation on logout; env only in config |
| V. Performance | ✅ PASS | API pagination; broadcast payloads minimal (order summary, not full graph) |
| VI. Phased Discipline | ✅ PASS | COD path preserved; Phase 6 notifications extended not replaced |

---

## Project Structure

### Documentation (this feature)

```text
specs/007-advanced-features/
├── plan.md                         ← this file
├── research.md                     ← Phase 0 output (9 decisions)
├── data-model.md                   ← Phase 1 output (schemas + enum)
├── quickstart.md                   ← Phase 1 output (manual verification)
├── contracts/
│   ├── api-routes.md               ← Phase 1 output (v1 REST contract)
│   └── broadcast-events.md         ← Phase 1 output (channels + payloads)
└── tasks.md                        ← Phase 2 output (/speckit-tasks — not yet created)
```

### Source Code (repository root)

```text
app/
├── Contracts/
│   └── PaymentGateway.php                  ← NEW (interface)
├── Enums/
│   └── PaymentStatus.php                   ← NEW
├── Events/
│   ├── OrderStatusUpdated.php              ← NEW (ShouldBroadcast)
│   ├── KitchenQueueUpdated.php             ← NEW (ShouldBroadcast)
│   ├── DeliveryQueueUpdated.php            ← NEW (ShouldBroadcast)
│   ├── NotificationReceived.php            ← NEW (ShouldBroadcast)
│   ├── OrderStatusChanged.php              ← EXISTS
│   └── OrderAssigned.php                   ← EXISTS
├── Http/
│   ├── Controllers/
│   │   ├── API/V1/
│   │   │   ├── AuthController.php          ← NEW
│   │   │   ├── CategoryController.php      ← NEW
│   │   │   ├── ProductController.php       ← NEW
│   │   │   ├── CartController.php          ← NEW
│   │   │   ├── CheckoutController.php      ← NEW
│   │   │   ├── OrderController.php         ← NEW
│   │   │   ├── ProfileController.php       ← NEW
│   │   │   └── AddressController.php       ← NEW
│   │   ├── Webhooks/
│   │   │   └── StripeWebhookController.php ← NEW
│   │   └── Customer/
│   │       └── CheckoutController.php      ← MODIFY (payment method choice + Stripe redirect)
│   ├── Requests/
│   │   └── API/V1/
│   │       ├── RegisterRequest.php         ← NEW
│   │       ├── LoginRequest.php            ← NEW
│   │       └── PlaceOrderRequest.php       ← NEW
│   └── Resources/V1/
│       ├── ProductResource.php             ← NEW
│       ├── CartResource.php                ← NEW
│       ├── OrderResource.php               ← NEW
│       └── AddressResource.php             ← NEW
├── Listeners/
│   ├── BroadcastOrderStatusUpdate.php      ← NEW
│   ├── BroadcastKitchenQueueUpdate.php     ← NEW
│   ├── BroadcastDeliveryQueueUpdate.php    ← NEW
│   ├── BroadcastNotificationReceived.php   ← NEW
│   ├── SendOrderStatusNotifications.php    ← MODIFY (dispatch NotificationReceived)
│   └── SendOrderAssignedNotification.php   ← MODIFY (dispatch DeliveryQueueUpdated)
├── Models/
│   ├── PaymentTransaction.php              ← NEW
│   └── Order.php                           ← MODIFY (payment_status, paymentTransactions)
├── Services/
│   ├── PaymentService.php                  ← NEW
│   ├── Gateways/
│   │   └── StripeGateway.php               ← NEW
│   ├── OrderService.php                    ← MODIFY (payment_status on create)
│   └── CheckoutService.php                 ← MODIFY (validate payment method)
└── Models/User.php                         ← MODIFY (HasApiTokens)

config/
└── payments.php                            ← NEW

database/migrations/
├── xxxx_add_payment_status_to_orders_table.php     ← NEW
├── xxxx_create_payment_transactions_table.php        ← NEW
└── xxxx_create_personal_access_tokens_table.php      ← NEW (Sanctum)

resources/
├── js/
│   ├── echo.js                             ← NEW
│   └── app.js                              ← MODIFY (import echo)
└── views/
    ├── customer/
    │   ├── checkout/index.blade.php        ← MODIFY (payment method radio)
    │   └── orders/show.blade.php           ← MODIFY (Echo subscription)
    ├── kitchen/orders/index.blade.php      ← MODIFY (Echo subscription)
    ├── delivery/orders/index.blade.php     ← MODIFY (Echo subscription)
    ├── admin/orders/show.blade.php         ← MODIFY (payment details block)
    └── components/
        └── notification-bell.blade.php     ← MODIFY (Echo subscription)

routes/
├── api.php                                 ← NEW
├── channels.php                            ← NEW
└── web.php                                 ← MODIFY (Stripe return routes, webhook)

bootstrap/
└── app.php                                 ← MODIFY (register api routes, CSRF except webhook)
```

**Structure Decision**: Standard Laravel monolith with new `API/V1` namespace. Payment gateway adapter pattern under `app/Services/Gateways/`.

---

## Implementation Gaps (what must be built)

### Gap 1 — Package Installation & Config

- `composer require laravel/sanctum stripe/stripe-php`
- `npm install laravel-echo pusher-js`
- Publish Sanctum migration; run `php artisan install:broadcasting`
- Create `config/payments.php` per `data-model.md`
- Update `.env.example` with Stripe + Pusher keys
- Register API routes in `bootstrap/app.php`

---

### Gap 2 — Database Migrations (3 migrations)

**Migration 1**: `add_payment_status_to_orders_table`
- Column `payment_status` string(20) default `not_required`
- Index `(payment_status, created_at)`

**Migration 2**: `create_payment_transactions_table`
- Schema per `data-model.md`

**Migration 3**: Sanctum `personal_access_tokens`

---

### Gap 3 — Payment Domain

**`PaymentGateway` interface** (`app/Contracts/PaymentGateway.php`):
- `createCheckoutSession(Order $order): PaymentSessionResult`
- `handleWebhook(Request $request): WebhookResult`
- `refund(PaymentTransaction $transaction): RefundResult`

**`StripeGateway`**: Stripe Checkout Session creation, webhook signature verification, idempotent event processing.

**`PaymentService`**:
- `initiatePayment(Order $order): string` (redirect URL)
- `confirmPayment(string $sessionId): void`
- `processWebhook(Request $request): void`
- `refund(Order $order): void` (admin only, future admin action)
- Resolves gateway from `config('payments.default_provider')`

**`PaymentTransaction` model** + **`PaymentStatus` enum** on Order.

**Extend `OrderService::createFromCart()`**:
- Set `payment_status` based on payment method
- For stripe: return order without clearing until paid OR clear cart and create pending order (research decision: create pending, clear cart)

**Extend `PlaceOrderRequest`**: allow `payment_method` in `cash_on_delivery,stripe`

---

### Gap 4 — Checkout UI & Stripe Return Routes

**`customer/checkout/index.blade.php`**: Radio buttons COD vs Stripe.

**`CheckoutController`**:
- COD: existing flow
- Stripe: create order → `PaymentService::initiatePayment()` → redirect to Stripe

**New routes**:
- `GET customer/checkout/stripe/success`
- `GET customer/checkout/stripe/cancel`

**`StripeWebhookController`**: delegate to `PaymentService::processWebhook()`

---

### Gap 5 — Real-Time Broadcasting

**Broadcast events** (4 classes) per `contracts/broadcast-events.md`

**Listeners** registered on existing domain events:
- `OrderStatusChanged` → `BroadcastOrderStatusUpdate` + kitchen/delivery queue broadcasts
- Notification listeners → `NotificationReceived`

**`routes/channels.php`**: authorization callbacks

**Frontend**:
- `resources/js/echo.js` configure Echo + Pusher
- Alpine `x-data` blocks on 4 views subscribe/unsubscribe
- Conditional include when broadcasting enabled

---

### Gap 6 — REST API (v1)

**Controllers** under `API/V1/` per `contracts/api-routes.md` — thin wrappers calling existing services.

**API Resources** for consistent JSON shapes.

**Auth**: Sanctum `createToken` / `delete` in `AuthController`.

**Middleware stack**: `auth:sanctum`, `role:customer` on protected customer endpoints.

**Extend `bootstrap/app.php`**: `api: __DIR__.'/../routes/api.php'`

---

### Gap 7 — Admin Payment Display

**`admin/orders/show.blade.php`**: Show payment_method, payment_status, latest transaction provider_reference when online payment.

---

### Gap 8 — User Model & Policies

- Add `HasApiTokens` to `User`
- Reuse `OrderPolicy`, `AddressPolicy` for API authorization via `$this->authorize()`

---

### Gap 9 — Logging

- Configure `payments` log channel in `config/logging.php`
- Log webhook events, payment state transitions, signature failures (FR-026)

---

### Gap 10 — Seeders (optional update)

- `OrderSeeder`: mix of COD and one sample Stripe-paid order with `PaymentTransaction` for admin demo

---

## Complexity Tracking

No constitution violations. No complexity justification required.
