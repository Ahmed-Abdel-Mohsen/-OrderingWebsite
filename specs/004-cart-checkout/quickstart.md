# Quickstart: Cart & Checkout Verification

**Feature**: `004-cart-checkout` | **Date**: 2026-05-25

This guide walks through manual end-to-end verification of Phase 4 after implementation is complete and migrations have been run.

---

## Prerequisites

1. Phase 3 seeding complete: `php artisan migrate:fresh --seed`
2. XAMPP running with Apache + MySQL
3. Browser open to `http://localhost/ordering-website/`

---

## 1. Environment Setup

Add the delivery fee to your `.env`:

```
DELIVERY_FEE=5.00
```

Verify `config/ordering.php` returns the value:

```bash
php artisan tinker
>>> config('ordering.delivery_fee')
# Expected: 5.0
```

---

## 2. Demo User Credentials

| Role | Email | Password |
|------|-------|----------|
| customer | customer@demo.test | password |
| admin | admin@demo.test | password |

---

## 3. Guest Cart Flow

1. Navigate to `/menu` (without logging in).
2. Click "Add to Cart" on any product.
3. Verify the cart badge in the header increments.
4. Add a second product; verify badge shows 2.
5. Visit `/customer/cart` — you should be redirected to the login page (auth guard).

---

## 4. Login and Cart Merge

1. Log in as `customer@demo.test`.
2. After login, the guest cart items from step 3 should automatically appear in the DB cart.
3. Visit `/customer/cart`:
   - Both items should be present.
   - Subtotal should equal sum of (quantity × unit_price).
   - Delivery fee should show the configured value (e.g. $5.00).

---

## 5. Cart Management

1. Increase the quantity of one item using the `+` stepper → verify subtotal updates.
2. Set quantity to the same value (no change) → verify no duplicate row is created.
3. Remove one item using the delete button → verify it disappears and subtotal decreases.
4. Add the same product twice from the menu → verify quantity increments rather than adding a duplicate row.

---

## 6. Address Management

1. Visit `/customer/addresses`.
2. Click "Add New Address" and submit the form with valid data:
   - Label: `Home`
   - Address: `123 Test Street`
   - City: `Cairo`
   - Phone: `+201001234567`
3. Verify the address appears in the list.
4. Edit the label to `Main Home` → verify the change is saved.
5. Attempt to delete the address (should succeed if no orders exist yet).

---

## 7. Checkout Page Rendering

1. Ensure the cart has at least one item.
2. Visit `/customer/checkout`:
   - Cart items, quantities, and unit prices should be listed.
   - Subtotal, delivery fee, and total should be displayed correctly.
   - Address selector should show saved addresses.
   - Payment method should default to "Cash on Delivery".

---

## 8. Coupon Validation

**Apply valid coupon** (seed a test coupon first):

```bash
php artisan tinker
>>> \App\Models\Coupon::create([
...     'code' => 'SAVE10',
...     'discount_type' => 'percentage',
...     'value' => 10,
...     'expires_at' => now()->addDays(30),
...     'usage_limit' => 100,
... ]);
```

1. On the checkout page, enter `SAVE10` and click "Apply".
2. Verify the discount row appears (10% of subtotal) and total updates.
3. Try `INVALIDCODE` → verify an error message is shown and the total is unchanged.
4. Try an expired coupon (set `expires_at` to the past in Tinker) → verify rejection.

---

## 9. Place an Order

1. On the checkout page:
   - Select the saved address.
   - Apply coupon `SAVE10`.
   - Leave payment method as "Cash on Delivery".
   - Add notes: "Extra napkins please".
   - Click "Place Order".
2. Verify redirect to the order confirmation page (`/customer/orders/{id}`).
3. On the confirmation page verify:
   - Order items list with quantities and unit prices matches the cart.
   - Address shown is the one selected.
   - Discount shown matches the coupon applied.
   - Total = subtotal + delivery_fee − discount.
   - Status is `pending`.

---

## 10. Post-Order Verification

1. Visit `/customer/cart` — verify the cart is empty.
2. Visit `/customer/orders` — verify the new order appears at the top.
3. Check the database directly:

```bash
php artisan tinker
>>> \App\Models\Order::with('orderItems')->latest()->first()->toArray();
```

Verify:
- `status` = `pending`
- `order_items[*].unit_price` matches what was in the cart (price snapshot).
- `coupon.times_used` incremented by 1.

---

## 11. Empty Cart Guard

1. Clear the cart (remove all items or use a fresh session).
2. Visit `/customer/checkout` directly.
3. Verify redirect to `/menu` with message "Your cart is empty."

---

## 12. Checkout with No Address

1. Delete all addresses for the demo customer.
2. Add a product to the cart and visit `/customer/checkout`.
3. Verify the checkout page prompts to add an address (address selector is empty).
4. Try to submit the order with no address selected → verify validation error.

---

## 13. Price Snapshot Integrity (SC-006)

1. Place an order with product "Bruschetta" at price $8.00.
2. As admin, change "Bruschetta" price to $12.00.
3. Visit `/customer/orders/{id}` (the previously placed order).
4. Verify `unit_price` on the order item still shows $8.00, not $12.00.

---

## Expected Outcomes Summary

| Test | Expected Result |
|------|----------------|
| Guest cart add | Badge increments; items stored in session |
| Login merge | Session cart items appear in DB cart |
| Duplicate add | Quantity incremented, not duplicate row |
| Cart empty guard | Redirect to menu with message |
| Valid coupon | Discount applied, total reduced |
| Invalid/expired coupon | Error message shown, total unchanged |
| Order placement | Order created, cart cleared, confirmation page shown |
| Price snapshot | Past order unit_price unaffected by product price change |
| Address ownership | User cannot see/edit another user's addresses |
