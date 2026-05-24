# Quickstart: Advanced Features Verification

**Feature**: `007-advanced-features` | **Date**: 2026-05-25

Manual verification for Phase 7: online payments (Stripe), real-time dashboards (Pusher/Echo), and mobile REST API (Sanctum). No automated tests per spec.

---

## Prerequisites

1. Phases 1–6 complete: `php artisan migrate:fresh --seed`
2. XAMPP: Apache + MySQL running
3. Stripe account (test mode): [https://dashboard.stripe.com/test/apikeys](https://dashboard.stripe.com/test/apikeys)
4. Pusher account (free tier): [https://pusher.com](https://pusher.com)
5. Stripe CLI for local webhooks (optional): `stripe listen --forward-to localhost:8000/webhooks/stripe`

---

## 1. Install Dependencies

```bash
composer require laravel/sanctum stripe/stripe-php
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
npm install laravel-echo pusher-js
php artisan migrate
```

---

## 2. Environment Configuration

Add to `.env`:

```env
# Payments
PAYMENT_PROVIDER=stripe
PAYMENT_CURRENCY=usd
STRIPE_KEY=pk_test_...
STRIPE_SECRET=sk_test_...
STRIPE_WEBHOOK_SECRET=whsec_...

# Broadcasting
BROADCAST_CONNECTION=pusher
PUSHER_APP_ID=
PUSHER_APP_KEY=
PUSHER_APP_SECRET=
PUSHER_APP_CLUSTER=mt1

# Vite (Echo)
VITE_PUSHER_APP_KEY="${PUSHER_APP_KEY}"
VITE_PUSHER_APP_CLUSTER="${PUSHER_APP_CLUSTER}"

# Sanctum (local dev)
SANCTUM_STATEFUL_DOMAINS=localhost,127.0.0.1
```

Rebuild assets after Vite env changes:

```bash
npm run build
# or npm run dev during development
```

Start queue worker (notifications + broadcast queue if configured):

```bash
php artisan queue:work
```

---

## 3. Demo Credentials

| Role | Email | Password |
|------|-------|----------|
| Customer | customer@restaurant.test | password |
| Admin | admin@restaurant.test | password |
| Kitchen | kitchen@restaurant.test | password |
| Delivery | delivery@restaurant.test | password |

---

## 4. Cash on Delivery Regression (SC-010)

1. Log in as customer.
2. Add items to cart → proceed to checkout.
3. Select **Cash on Delivery** → place order.
4. Verify order appears in `/customer/orders` with status `pending`, payment method COD.
5. Confirm admin can still confirm order at `/admin/orders`.

**Expected**: Identical behaviour to Phase 4 — no regression.

---

## 5. Online Card Payment (Stripe)

1. Add items to cart → checkout.
2. Select **Pay with Card (Stripe)** → submit.
3. Redirected to Stripe Checkout — use test card `4242 4242 4242 4242`, any future expiry, any CVC.
4. Complete payment → redirected to success page.
5. Verify order shows `payment_status: paid` on customer order detail and admin order detail.
6. Verify `payment_transactions` table has row with `status=succeeded` and Stripe session ID.

**Failure path**:
1. Use card `4000 0000 0000 0002` (decline).
2. Verify customer sees error with option to retry or switch to COD.
3. Order should have `payment_status: failed` or remain unpaid — not treated as paid.

**Webhook path** (with Stripe CLI):
1. Run `stripe listen --forward-to http://localhost:8000/webhooks/stripe`
2. Complete a test payment.
3. Verify webhook updates order even if success redirect is skipped (close browser after paying).

---

## 6. Real-Time Customer Order Tracking

**Setup**: Two browser windows — customer order detail + admin orders.

1. Customer places COD order and opens order detail page (`/customer/orders/{id}`).
2. Admin confirms order in other window.
3. **Without refreshing** customer page, status should update to `confirmed` within ~5 seconds.
4. Kitchen marks preparing → customer timeline updates live.
5. Continue through delivery → delivered; live updates stop on terminal status.

**Fallback**: Disable Pusher keys → refresh page → data still accurate (FR-014).

---

## 7. Real-Time Kitchen Dashboard

**Setup**: Kitchen dashboard open in one window; admin in another.

1. Admin confirms a pending order.
2. Kitchen queue (`/kitchen/orders`) should show new order without refresh.
3. Kitchen staff marks order preparing → row updates on all open kitchen dashboards.
4. Mark ready for delivery → order removed from kitchen queue live.

---

## 8. Real-Time Delivery Dashboard

1. Admin assigns delivery staff to a ready order.
2. Delivery staff dashboard shows assignment without refresh.
3. Delivery staff marks out for delivery → customer sees live update (cross-check §6).

---

## 9. Live In-App Notifications

1. Customer logged in with notification bell visible.
2. Admin confirms customer's order.
3. Bell badge increments without page refresh; dropdown shows new notification.
4. Click notification → navigates to order; marked read.

---

## 10. REST API — Authentication

```bash
# Register
curl -X POST http://localhost:8000/api/v1/auth/register \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"name":"API User","email":"api@test.com","password":"password123","password_confirmation":"password123"}'

# Login
curl -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email":"customer@restaurant.test","password":"password"}'
```

Save the `token` from response for subsequent requests:

```bash
export TOKEN="1|..."
```

---

## 11. REST API — Menu & Cart

```bash
# List products
curl http://localhost:8000/api/v1/products \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"

# Add to cart
curl -X POST http://localhost:8000/api/v1/cart/items \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"product_id":1,"quantity":2}'

# View cart
curl http://localhost:8000/api/v1/cart \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"
```

**Expected**: Cart totals match web cart for same user/product.

---

## 12. REST API — Checkout & Orders

```bash
# Place COD order (use valid address_id from GET /api/v1/addresses)
curl -X POST http://localhost:8000/api/v1/checkout \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"address_id":1,"payment_method":"cash_on_delivery"}'

# Order history
curl http://localhost:8000/api/v1/orders \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"
```

**Stripe via API**: Response includes `payment.checkout_url` — open in browser to complete.

---

## 13. REST API — Error Cases

```bash
# Unauthenticated
curl http://localhost:8000/api/v1/cart -H "Accept: application/json"
# Expected: 401

# Validation error
curl -X POST http://localhost:8000/api/v1/cart/items \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"product_id":99999,"quantity":1}'
# Expected: 422 with errors.product_id
```

---

## 14. Admin Payment Details

1. Open a Stripe-paid order in `/admin/orders/{id}`.
2. Verify payment method, payment status, and Stripe transaction reference displayed.

---

## Success Checklist

| Criterion | Section |
|-----------|---------|
| SC-001 | §5 — payment under 3 minutes |
| SC-002 | §5 webhook — paid within 30s |
| SC-003 | §6 — customer live tracking |
| SC-004 | §7 — kitchen live queue |
| SC-005 | §10–12 — full API journey |
| SC-006 | §11 — products list < 2s |
| SC-007 | §13 — structured 422 errors |
| SC-008 | §6 fallback refresh |
| SC-009 | §5 webhook duplicate handling |
| SC-010 | §4 — COD regression |

---

## Troubleshooting

| Issue | Fix |
|-------|-----|
| Echo not connecting | Check Vite env vars rebuilt; Pusher app key/cluster match |
| Webhook 400 | Verify `STRIPE_WEBHOOK_SECRET` matches CLI/dashboard endpoint |
| API 401 | Include `Authorization: Bearer {token}` and `Accept: application/json` |
| Broadcast not firing | Confirm `BROADCAST_CONNECTION=pusher`; queue worker running if events queued |
| Sanctum migration missing | Run `php artisan migrate` after publish |
