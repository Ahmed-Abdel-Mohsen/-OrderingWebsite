# Quickstart: Phase 2 — Menu & Products

> Manual verification walkthrough | Branch: `002-menu-products` | Date: 2026-05-25

This guide walks through all acceptance scenarios from the spec to verify that Phase 2 is working correctly after implementation. No automated tests are written for this project; this document is the accepted quality gate.

**Prerequisites**: Phase 1 fully working (Breeze auth, Spatie roles, all four role dashboards accessible).

---

## 0. Setup

```bash
# Run new migrations and seed demo data
php artisan migrate
php artisan db:seed --class=CategorySeeder
php artisan db:seed --class=ProductSeeder

# Expose uploaded images via symlink (one-time)
php artisan storage:link
```

After seeding you should have:
- 5 demo categories (Appetisers, Burgers & Sandwiches, Mains, Desserts, Drinks)
- 20 demo products (4 per category; at least 2 marked unavailable across all)

---

## 1. User Story 1 — Admin Manages Categories

**Login**: Use the demo admin account (e.g., `admin@demo.com` / `password`).

### Scenario 1.1 — Create a new category

1. Navigate to `/admin/categories/create`.
2. Enter name: **"Test Category"**. Leave image blank. Leave active = checked.
3. Submit the form.
4. **Expected**: Redirect to `/admin/categories` with a green "success" flash. "Test Category" appears in the list.
5. Navigate to `/menu`. **Expected**: "Test Category" appears as a category tab (no products yet, but the tab is present).

### Scenario 1.2 — Edit a category

1. On `/admin/categories`, click Edit next to "Test Category".
2. Change name to **"Updated Category"**. Upload any small JPG image. Save.
3. **Expected**: Redirect to list with success flash. Name shows "Updated Category". Image thumbnail visible.
4. Navigate to `/menu`. **Expected**: Category tab shows "Updated Category".

### Scenario 1.3 — Toggle category inactive

1. On `/admin/categories`, click the toggle (or edit form) to set "Updated Category" to **inactive**.
2. Save.
3. Navigate to `/menu`. **Expected**: "Updated Category" tab is **absent**.
4. Toggle it back to active. Navigate to `/menu`. **Expected**: Tab reappears.

### Scenario 1.4 — Delete a category with no products

1. Make sure "Updated Category" has no products (it was created empty).
2. Click Delete on `/admin/categories`. Confirm deletion.
3. **Expected**: Redirect to list with success flash. "Updated Category" is gone.

### Scenario 1.5 — Attempt to delete a category with products

1. On `/admin/categories`, click Delete next to "Burgers & Sandwiches" (which has 4 products).
2. **Expected**: Redirect back with a red error flash — "Category cannot be deleted because it still has products."
3. "Burgers & Sandwiches" remains in the list.

### Scenario 1.6 — Duplicate category name

1. Navigate to `/admin/categories/create`.
2. Enter name: **"Desserts"** (already exists).
3. Submit.
4. **Expected**: Form reloads with a validation error on the name field.

---

## 2. User Story 2 — Admin Manages Products

### Scenario 2.1 — Create a product

1. Navigate to `/admin/products/create`.
2. Fill in:
   - Category: Mains
   - Name: **"Grilled Salmon"**
   - Price: **18.50**
   - Availability: checked
3. Submit.
4. **Expected**: Redirect to `/admin/products` with success flash. "Grilled Salmon" appears in the list under "Mains".
5. Navigate to `/menu`. **Expected**: "Grilled Salmon" appears under the Mains category.

### Scenario 2.2 — Validation errors on required fields

1. Navigate to `/admin/products/create`.
2. Leave Name and Price blank. Select no category.
3. Submit.
4. **Expected**: Form reloads with validation errors on `name`, `price`, and `category_id` fields. No product is saved.

### Scenario 2.3 — Upload a product image

1. Edit "Grilled Salmon" from the product list.
2. Upload a JPG image (< 2 MB).
3. Save.
4. Navigate to `/menu` and click "Grilled Salmon".
5. **Expected**: The uploaded image is displayed on both the menu card and the product detail page.

### Scenario 2.4 — Toggle product unavailable

1. On `/admin/products`, click the availability toggle (or edit form) for "Grilled Salmon" to mark it **unavailable**.
2. Navigate to `/menu`. **Expected**: "Grilled Salmon" does **not** appear.
3. Toggle it back to available. Navigate to `/menu`. **Expected**: "Grilled Salmon" reappears.

### Scenario 2.5 — Delete a product

1. On `/admin/products`, click Delete next to "Grilled Salmon". Confirm.
2. **Expected**: Redirect with success flash. "Grilled Salmon" is gone from the list and from `/menu`.

---

## 3. User Story 3 — Customer Browses the Menu

**Login** (or browse as guest if menu is public): Navigate to `/menu`.

### Scenario 3.1 — Menu loads with categories and products

1. Open `/menu`.
2. **Expected**: All 5 active categories are displayed. Each shows its available products. Unavailable products are absent.

### Scenario 3.2 — Filter by category

1. On `/menu`, click the **"Desserts"** tab or filter button.
2. **Expected**: Only Desserts products are shown. Products from other categories disappear.
3. Click **"All"** tab. **Expected**: All categories' products reappear.

### Scenario 3.3 — Search by name or description

1. On `/menu`, type **"burger"** in the search field.
2. **Expected**: Only products whose name or description contains "burger" (case-insensitive) are shown.
3. Clear the search field. **Expected**: All products reappear.

### Scenario 3.4 — Unavailable product not shown

1. Ensure a product (e.g., "Demo Unavailable Item") has `is_available = false` in the database.
2. Open `/menu`. **Expected**: That product does not appear anywhere on the page.

### Scenario 3.5 — Inactive category hidden

1. Set "Drinks" category to `is_active = false` via the admin panel.
2. Open `/menu`. **Expected**: The "Drinks" tab is absent and its products are not shown.
3. Re-activate "Drinks". **Expected**: Tab and products return.

### Scenario 3.6 — Empty search state

1. On `/menu`, type a search term that matches nothing (e.g., **"zzzzzzz"**).
2. **Expected**: An "empty state" message is shown (e.g., "No dishes found. Try a different search."). Page does not break or show blank space.

---

## 4. User Story 4 — Customer Views Product Detail

### Scenario 4.1 — Detail page shows all attributes

1. On `/menu`, click any product card.
2. **Expected**: Product detail page shows name, description, price, preparation time, category name, and image (or placeholder if no image).

### Scenario 4.2 — Unavailable product detail page

1. Navigate directly to `/menu/{slug}` for an unavailable product.
2. **Expected**: Page loads with a "not available" banner. The "Add to Cart" button is hidden or disabled.

### Scenario 4.3 — Invalid/deleted product slug

1. Navigate to `/menu/this-product-does-not-exist`.
2. **Expected**: A friendly 404 page ("Page Not Found" or similar). No stack trace or application error.

---

## 5. Edge Case Checks

| Edge Case | Steps | Expected |
|-----------|-------|----------|
| No image on product | Create/view a product with no image | Placeholder image shown on card and detail page |
| Image exceeds 2 MB | Attempt upload of a file > 2 MB on create/edit | Validation error: "The image may not be greater than 2048 kilobytes." |
| Non-admin accesses admin route | Log in as a customer and visit `/admin/categories` | 403 Forbidden page |
| Unauthenticated admin route | Log out and visit `/admin/products` | Redirect to `/login` |
| Duplicate category name | Create category with existing name | Validation error on name field |

---

## 6. Authorization Quick-Check

| Role | `/menu` | `/admin/categories` | `/admin/products` |
|------|---------|--------------------|--------------------|
| Guest (unauthenticated) | ✅ accessible | ➡️ redirected to `/login` | ➡️ redirected to `/login` |
| customer | ✅ accessible | ❌ 403 Forbidden | ❌ 403 Forbidden |
| kitchen | ✅ accessible | ❌ 403 Forbidden | ❌ 403 Forbidden |
| delivery | ✅ accessible | ❌ 403 Forbidden | ❌ 403 Forbidden |
| admin | ✅ accessible | ✅ accessible | ✅ accessible |

---

## 7. Performance Spot-Check

1. Ensure `APP_DEBUG=true` and Laravel Debugbar is enabled.
2. Open `/menu`. In the Debugbar "Queries" tab, verify:
   - The number of queries is **2** (one for categories, one for products via eager load) — no N+1.
3. Open `/admin/products`. Verify products load with category names in a **single JOIN query** (eager load).
4. Open `/menu` three times quickly. On the third load, verify in Debugbar that the category+product query hits the cache (query count = 0 for the main menu query).

---

## 8. Rollback Test

```bash
php artisan migrate:rollback --step=2
```

**Expected**: `products` table dropped first (FK dependency), then `categories` table dropped. No errors.

Re-run:

```bash
php artisan migrate
php artisan db:seed --class=CategorySeeder
php artisan db:seed --class=ProductSeeder
```

Application should return to normal working state.
