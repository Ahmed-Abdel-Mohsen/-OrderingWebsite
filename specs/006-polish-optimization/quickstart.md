# Quickstart: Polish & Optimization Verification

**Feature**: `006-polish-optimization` | **Date**: 2026-05-25

Manual end-to-end verification of Phase 6 after implementation. No automated tests required (Constitution v1.1.0).

---

## Prerequisites

1. Phases 1–5 complete — orders can be placed and progressed through full workflow.
2. Migrations run including Phase 6 tables:
   ```bash
   php artisan migrate
   php artisan db:seed
   ```
   Or full reset:
   ```bash
   php artisan migrate:fresh --seed
   ```
3. Queue worker running (required for email notifications):
   ```bash
   php artisan queue:work
   ```
   Keep this terminal open during notification tests.
4. Mail configured (Mailtrap or `log` driver for local):
   ```bash
   # .env
   MAIL_MAILER=log
   QUEUE_CONNECTION=database
   CACHE_STORE=database
   ```
5. XAMPP running with Apache + MySQL.

---

## Demo User Credentials

| Role | Email | Password |
|------|-------|----------|
| Customer | customer@demo.test | password |
| Admin | admin@demo.test | password |
| Kitchen | kitchen@demo.test | password |
| Delivery | delivery@demo.test | password |

---

## 1. Admin Dashboard Analytics

1. Log in as `admin@demo.test`.
2. Navigate to `/admin`.
3. Verify five widgets appear:
   - Daily sales (currency amount)
   - Monthly revenue
   - Active orders count
   - Top-selling products (list with names and quantities)
   - Customer count
4. Apply a date range filter — metrics update to reflect the selected period.
5. Verify empty-state messaging is sensible if no orders exist in range.

---

## 2. Admin Reports

1. Still logged in as admin.
2. Navigate to `/admin/reports/revenue`:
   - Revenue trend chart and table visible.
   - Change date range — data updates.
3. Navigate to `/admin/reports/orders` — order volume trend displays.
4. Navigate to `/admin/reports/customers` — total customers, new customers, repeat rate shown.
5. Navigate to `/admin/reports/products` — product performance table with orders, revenue, ratings.

---

## 3. Coupon Management

1. Navigate to `/admin/coupons`.
2. Verify seeded coupons listed with code, type, value, expiry, usage count, status.
3. Create a new coupon:
   - Code: `SAVE10`
   - Type: percentage, Value: 10
   - No expiry, active
4. Log out. Log in as `customer@demo.test`.
5. Add items to cart, go to `/customer/checkout`.
6. Apply code `SAVE10` — discount reflected in total.
7. Log back in as admin. Deactivate `SAVE10`.
8. As customer, try applying `SAVE10` again — error message shown.

---

## 4. User Role Management

1. Log in as `admin@demo.test`.
2. Navigate to `/admin/users`.
3. Verify all users listed with name, email, role, registration date.
4. Filter by role **Kitchen** — only kitchen staff shown.
5. Open a customer user detail page.
6. Change role to **Delivery** and save.
7. Log in as that user — they should see the delivery dashboard, not customer menu.
8. Attempt to demote the only admin account to customer — system rejects with error message.

---

## 5. Order Notifications

1. Ensure `php artisan queue:work` is running.
2. Log in as `customer@demo.test`. Place a new order (note the order ID).
3. Log in as `admin@demo.test`. Confirm the order at `/admin/orders/{id}`.
4. Check customer notifications:
   - Log in as customer.
   - Click notification bell in navigation.
   - Verify "Order Confirmed" notification appears.
5. Check email (Mailtrap or `storage/logs/laravel.log` if `MAIL_MAILER=log`):
   - Order confirmed email sent to customer.
6. Log in as `kitchen@demo.test` — verify in-app notification for new kitchen order.
7. Progress order through kitchen → delivery workflow.
8. When delivery marks order **Out for Delivery** and **Delivered**:
   - Customer receives corresponding notifications (in-app + email).
9. Stop queue worker temporarily, confirm an order, restart worker — queued notification delivers when worker resumes.

---

## 6. Product Reviews

1. Ensure at least one order is in **Delivered** status for the customer.
2. Log in as `customer@demo.test`.
3. Open a delivered order at `/customer/orders/{id}`.
4. Submit a review for a product in that order:
   - Rating: 4 stars
   - Comment: `Great taste, would order again.`
5. Navigate to `/menu/{product-slug}` for that product.
6. Verify average rating shows 4 stars and review appears in list.
7. Log in as `admin@demo.test`. Navigate to `/admin/reviews`.
8. Hide the review.
9. View product page as guest — review no longer visible; average rating updates.
10. Try reviewing a product never ordered — system rejects.

---

## 7. Caching & Performance

1. Browse `/menu` — page loads quickly (cached categories/products).
2. Log in as admin. Edit a product name at `/admin/products/{id}/edit`.
3. Return to `/menu` — updated name appears (cache invalidated).
4. Open `/admin` dashboard twice in succession — second load uses cached metrics (within TTL).
5. Place and deliver a new order — refresh dashboard; active order count decreases after cache refresh/TTL.

---

## Verification Checklist

| # | Scenario | Pass |
|---|----------|------|
| 1 | Admin dashboard shows all 5 widgets | ☐ |
| 2 | Date range filter updates metrics | ☐ |
| 3 | All 4 report pages load with data | ☐ |
| 4 | Admin can create/edit/deactivate coupons | ☐ |
| 5 | Valid coupon works at checkout; inactive rejected | ☐ |
| 6 | Admin can list/filter users and change roles | ☐ |
| 7 | Last admin cannot be demoted | ☐ |
| 8 | Customer receives email + in-app on order confirmed | ☐ |
| 9 | Kitchen receives in-app on new confirmed order | ☐ |
| 10 | Customer receives notifications on out for delivery + delivered | ☐ |
| 11 | Notifications survive queue worker restart | ☐ |
| 12 | Customer can review delivered order products | ☐ |
| 13 | Product page shows rating and reviews | ☐ |
| 14 | Admin can hide review from public | ☐ |
| 15 | Menu cache invalidates on product update | ☐ |

---

## Troubleshooting

| Issue | Fix |
|-------|-----|
| Emails not sending | Ensure `queue:work` is running; check `failed_jobs` table |
| Notifications not appearing | Run `php artisan migrate` for notifications table |
| Dashboard shows stale data | Wait 5 min for TTL or clear cache: `php artisan cache:clear` |
| Review rejected | Confirm order status is **delivered** and product was in that order |
| Coupon not applying | Check `is_active`, expiry, and usage limit in admin coupons list |
