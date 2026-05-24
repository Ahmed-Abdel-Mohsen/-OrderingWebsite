# Research: Advanced Features

**Feature**: `007-advanced-features` | **Phase**: 0 | **Date**: 2026-05-25

---

## Research Questions

Phase 7 adds four workstreams on top of Phases 1–6: online payments, real-time broadcasting, versioned REST API, and live in-app notifications. The items below were validated against the spec, constitution, and existing codebase (Laravel 12, Blade + Alpine.js, no `routes/api.php` yet, no Sanctum/Stripe installed, `OrderStatusChanged`/`OrderAssigned` events exist but do not broadcast).

---

### Decision 1 — Online Payment Provider & Flow

**Question**: Which payment provider should be integrated first, and how should checkout handle the async payment lifecycle?

**Decision**: Integrate **Stripe Checkout Sessions** as the first provider behind a `PaymentGateway` interface in `PaymentService`. Checkout flow for online payment:

1. Customer submits checkout with `payment_method=stripe`.
2. `OrderService` creates order with `status=pending`, `payment_status=pending`, `payment_method=stripe`.
3. `PaymentService::initiatePayment()` creates a `PaymentTransaction` row and a Stripe Checkout Session; customer is redirected to Stripe-hosted payment page.
4. On Stripe success redirect (`/customer/checkout/stripe/success`), `PaymentService::confirmPayment()` verifies session status and sets `payment_status=paid`.
5. Stripe webhook (`POST /webhooks/stripe`) idempotently reconciles `payment_status` using `PaymentTransaction.provider_reference` + Stripe event ID deduplication.
6. On failure/cancel redirect, order remains with `payment_status=failed` or `pending`; customer sees retry/COD options. Abandoned pending-payment orders older than 24 hours may be auto-cancelled by a scheduled command (optional, documented in quickstart).

**PaymentGateway interface methods**:
- `createCheckoutSession(Order $order): PaymentSessionResult` (redirect URL + provider reference)
- `handleWebhook(Request $request): WebhookResult`
- `refund(PaymentTransaction $transaction): RefundResult` (admin-initiated full refund only)

**Rationale**:
- Stripe Checkout is PCI-compliant hosted UI — no card data touches our server (Principle IV).
- Constitution mandates `PaymentService` abstraction; interface allows Paymob/Moyasar adapters later.
- Order exists before redirect so webhook can reconcile even if customer closes browser (spec edge case).
- COD flow unchanged — `payment_method=cash_on_delivery`, `payment_status=paid` set only on delivery (or `pending` until delivered — keep existing behaviour: no payment_status column needed for COD; COD orders have `payment_status=null` or `not_required`).

**Alternatives considered**:
- Stripe Payment Intents with custom card form: more UI work, PCI scope increases.
- Pay-first-then-create-order: webhook has nothing to attach to if customer abandons.
- Moyasar/Paymob first: Stripe has better local dev tooling (CLI webhooks) and broader docs for learning project.

---

### Decision 2 — Payment Data Model

**Question**: Where should payment status and transaction references live?

**Decision**:
- Add to `orders` table: `payment_status` enum (`not_required`, `pending`, `paid`, `failed`, `refunded`), default `not_required` for COD.
- New `payment_transactions` table: one order may have multiple attempts; latest successful transaction is the source of truth for admin display.

**Rationale**: FR-004/FR-009 require payment status and external reference on orders; separate transactions table supports retries and webhook idempotency without overwriting history.

**Alternatives considered**:
- JSON column on orders only: loses retry/audit history.
- Stripe as sole source of truth: offline admin views break without API call.

---

### Decision 3 — Real-Time Broadcasting Stack

**Question**: How should order status, queue, and notification updates reach browsers in near real time?

**Decision**: **Laravel Broadcasting + Pusher** (constitution Technology Stack) with **Laravel Echo** on the frontend.

**Broadcast events** (new classes implementing `ShouldBroadcast`, dispatched from existing listeners or `OrderService` after commit):

| Event | Channel | Payload | Trigger |
|-------|---------|---------|---------|
| `OrderStatusUpdated` | `private-order.{orderId}` | order id, status, timeline entry | `OrderStatusChanged` |
| `KitchenQueueUpdated` | `private-kitchen` | action, order summary | confirmed/preparing/ready transitions |
| `DeliveryQueueUpdated` | `private-delivery.{userId}` | action, order summary | assign + delivery transitions |
| `NotificationReceived` | `private-user.{userId}` | notification id, title, url | after database notification created |

**Channel authorization** in `routes/channels.php`:
- `order.{orderId}`: order owner (customer) OR admin/kitchen/delivery with role access
- `kitchen`: role `kitchen` or `admin`
- `delivery.{userId}`: authenticated user id matches OR admin
- `user.{userId}`: authenticated user id matches

**Frontend**: Add `laravel-echo` + `pusher-js` via npm; Alpine.js components on order show, kitchen index, delivery index, and notification bell subscribe on mount, unsubscribe on destroy. Fallback: existing page still works on manual refresh (FR-014).

**Rationale**:
- Constitution explicitly names Echo + Pusher for this phase.
- Private channels enforce authorization (Principle III).
- Separate broadcast events from domain events keeps `OrderStatusChanged` usable for queued email listeners without coupling to Pusher.

**Alternatives considered**:
- Polling every N seconds: spec requires push; Phase 5 polling is replaced.
- Laravel Reverb (self-hosted): acceptable per spec but Pusher free tier is simpler for XAMPP dev; document Reverb as production alternative.
- SSE without Echo: non-standard for Laravel multi-channel auth.

---

### Decision 4 — API Authentication & Versioning

**Question**: How should mobile clients authenticate and how is API versioning enforced?

**Decision**:
- Install **Laravel Sanctum** (constitution: "Laravel Breeze + Sanctum for API token auth").
- Token issuance: `POST /api/v1/auth/login` and `POST /api/v1/auth/register` return `{ token, user }`; `POST /api/v1/auth/logout` revokes current token.
- All protected routes under `Route::prefix('v1')->middleware('auth:sanctum')` in new `routes/api.php`.
- Register API routes in `bootstrap/app.php` via `->withRouting(api: ...)`.
- Rate limiting: `throttle:api` — 60 requests/minute per user (or IP for auth routes: 10/minute).

**Rationale**: Sanctum ships with Laravel ecosystem, supports SPA + mobile tokens, constitution-mandated. URL prefix versioning satisfies FR-022 with zero magic headers.

**Alternatives considered**:
- Passport: OAuth overhead unnecessary for first-party mobile app.
- Session-based API: unsuitable for mobile clients (spec FR-017).

---

### Decision 5 — API Controller Architecture

**Question**: How avoid duplicating business logic between web and API controllers?

**Decision**: Thin API controllers under `app/Http/Controllers/API/V1/` delegate to **existing services** (`ProductService`, `CartService`, `CheckoutService`, `OrderService`, `CouponService`). Use **API Resource** classes (`app/Http/Resources/V1/`) for consistent JSON shapes. Form Requests reused where possible (`PlaceOrderRequest` extended for API) or dedicated `API/V1/*Request` classes that share validation rules.

**Standard JSON envelope**:
```json
{ "data": { ... } }
{ "message": "...", "errors": { "field": ["..."] } }
```

Paginated lists use Laravel's `LengthAwarePaginator` → `{ "data": [], "meta": { "current_page", "last_page", "per_page", "total" } }`.

**Rationale**: FR-025 constitution Principle II — single service layer. API Resources satisfy FR-019 without duplicating serialization in controllers.

**Alternatives considered**:
- Duplicate logic in API controllers: violates Principle II.
- GraphQL: out of scope; REST specified in PLAN.md.

---

### Decision 6 — Webhook Security

**Question**: How protect payment webhook endpoints from spoofed requests?

**Decision**: Stripe webhook signature verification via `Stripe\Webhook::constructEvent()` using `STRIPE_WEBHOOK_SECRET`. Route excluded from CSRF (`bootstrap/app.php` verifyCsrfExcept). No session/auth middleware. Log all webhook payloads (sanitised) to `storage/logs/payments.log` channel. Return 200 only after idempotent processing succeeds; 400 on signature failure.

**Rationale**: FR-008; industry standard for Stripe.

---

### Decision 7 — Concurrent Cart (Web + Mobile)

**Question**: How handle concurrent cart updates from web and mobile for the same user?

**Decision**: Both channels use the same `CartService` backed by the user's DB cart (logged-in users). Last-write-wins on quantity updates with optimistic behaviour: `updateQuantity` replaces quantity atomically in a transaction. No merge conflict UI — acceptable for demo scale per spec assumptions.

**Rationale**: Phase 4 already uses DB cart for authenticated users; API reuses same service.

---

### Decision 8 — Live Notifications Integration

**Question**: How extend Phase 6 database notifications with real-time delivery?

**Decision**: After queued notification listener persists database notification, dispatch `NotificationReceived` broadcast event with user id + notification summary. `<x-notification-bell>` subscribes to `private-user.{id}` and increments unread count + prepends to dropdown. Full list still loaded from `/notifications` on navigation (FR persistence).

**Rationale**: Minimal change to Phase 6 listener chain; broadcast is additive.

---

### Decision 9 — Package & Environment Additions

**New Composer packages**:
- `laravel/sanctum`
- `stripe/stripe-php`

**New npm packages**:
- `laravel-echo`
- `pusher-js`

**New `.env` keys** (document in quickstart):
```
STRIPE_KEY=
STRIPE_SECRET=
STRIPE_WEBHOOK_SECRET=
PUSHER_APP_ID=
PUSHER_APP_KEY=
PUSHER_APP_SECRET=
PUSHER_APP_CLUSTER=
BROADCAST_CONNECTION=pusher
VITE_PUSHER_APP_KEY=
VITE_PUSHER_APP_CLUSTER=
```

**Artisan commands**:
- `php artisan install:broadcasting` (generates channels.php, echo config)
- `php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"`

---

## Resolved Unknowns

All Technical Context items resolved — no NEEDS CLARIFICATION remains.
