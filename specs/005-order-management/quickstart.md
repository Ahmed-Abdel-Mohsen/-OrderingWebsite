# Quickstart: Order Management Verification

**Feature**: `005-order-management` | **Date**: 2026-05-25

Manual end-to-end verification of Phase 5 after implementation. No automated tests required (Constitution v1.1.0).

---

## Prerequisites

1. Phase 4 complete — customers can place orders (status starts as `pending`).
2. Migrations run including Phase 5 additive migration and seeder:
   ```bash
   php artisan migrate
   php artisan db:seed --class=OrderSeeder
   ```
   Or full reset:
   ```bash
   php artisan migrate:fresh --seed
   ```
3. XAMPP running with Apache + MySQL.
4. Browser open to your local app URL.

---

## Demo User Credentials

| Role | Email | Password |
|------|-------|----------|
| Customer | customer@demo.test | password |
| Admin | admin@demo.test | password |
| Kitchen | kitchen@demo.test | password |
| Delivery | delivery@demo.test | password |

---

## 1. Place a Fresh Order (Customer)

1. Log in as `customer@demo.test`.
2. Add a product from `/menu` to cart.
3. Ensure a delivery address exists (`/customer/addresses`).
4. Complete checkout at `/customer/checkout`.
5. On the order confirmation page (`/customer/orders/{id}`):
   - Status badge shows **Pending**.
   - Timeline shows one entry: "Pending" with timestamp and customer name.
6. Note the order ID for admin steps below.

---

## 2. Admin Order Management

1. Log out and log in as `admin@demo.test`.
2. Navigate to `/admin/orders` via the **Orders** nav link.
3. Verify the order list shows all orders with ID, customer, status, total, and date.
4. Filter by status **Pending** — only pending orders appear.
5. Open the order placed in step 1.
6. Click **Confirm Order**:
   - Status changes to **Confirmed**.
   - Timeline adds a "Confirmed" entry with admin as actor.
7. Open a **Preparing** seeded order and click **Cancel Order**:
   - Enter reason: `Customer called to cancel`.
   - Status changes to **Cancelled**; order disappears from kitchen queue.

---

## 3. Kitchen Workflow

1. Log out and log in as `kitchen@demo.test`.
2. Navigate to `/kitchen`.
3. Verify the queue shows **Confirmed** and **Preparing** orders, oldest first.
4. Open a **Confirmed** order — verify items, quantities, and customer notes are visible.
5. Click **Start Preparing**:
   - Status updates to **Preparing**; order remains in queue.
6. Click **Mark Ready for Delivery**:
   - Status updates to **Ready for Delivery**.
   - Order disappears from kitchen queue.
7. Refresh the page — cancelled orders from step 2 must not appear.

---

## 4. Admin Delivery Assignment

1. Log in as `admin@demo.test`.
2. Open an order in **Ready for Delivery** status (from step 3 or seeder).
3. Select `delivery@demo.test` from the delivery staff dropdown.
4. Click **Assign Delivery Staff**.
5. Verify the order detail shows the assigned delivery staff name.

---

## 5. Delivery Workflow

1. Log out and log in as `delivery@demo.test`.
2. Navigate to `/delivery`.
3. Verify assigned orders appear with status **Ready for Delivery** or **Out for Delivery**.
4. Open an assigned **Ready for Delivery** order:
   - Delivery address, phone, items summary, and payment method are visible.
5. Click **Out for Delivery** — status updates accordingly.
6. Click **Mark Delivered** — status updates to **Delivered**; order leaves active queue.
7. Navigate to `/delivery/history`:
   - Delivered order appears, sorted most recent first.

---

## 6. Customer Order Tracking

1. Log in as `customer@demo.test`.
2. Navigate to `/customer/orders`.
3. Verify order history lists all customer orders with status, date, and total.
4. Open the order progressed through the full workflow:
   - Current status badge reflects latest state (**Delivered** if fully completed).
   - Timeline shows all transitions in chronological order with timestamps and actor names.
5. Open a **Cancelled** order — timeline includes the cancellation entry with reason.

---

## 7. Authorization Checks

Verify unauthorized access is blocked (expect 403):

| Action | User | Expected |
|--------|------|----------|
| Visit `/admin/orders` | kitchen@demo.test | 403 |
| Confirm order | customer@demo.test | 403 |
| Mark preparing | delivery@demo.test | 403 |
| View unassigned delivery order | delivery@demo.test | 403 |
| Cancel out-for-delivery order | admin@demo.test | Flash error |

---

## 8. Invalid Transition Checks

1. As admin, attempt to confirm an already **Confirmed** order — expect flash `order.invalid_transition`.
2. As kitchen, attempt to mark a **Pending** order as preparing — expect flash error.
3. As delivery, attempt to mark delivered on an order assigned to a different staff member — expect 403.

---

## 9. Navigation Updates

1. As admin, verify **Orders** nav link points to `/admin/orders` (not `#`).
2. As delivery, verify **Delivery History** link appears in navigation pointing to `/delivery/history`.

---

## Success Checklist

- [ ] Admin can list, filter, confirm, cancel, and assign delivery
- [ ] Kitchen queue shows correct orders and supports two-step preparation
- [ ] Delivery staff see only assigned orders and can complete delivery
- [ ] Customer order detail shows status timeline
- [ ] All invalid transitions are rejected
- [ ] Role-based access enforced on all routes
