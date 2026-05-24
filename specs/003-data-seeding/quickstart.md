# Quickstart: Data Seeding & Content Population

**Branch**: `003-data-seeding` | **Phase**: 1 | **Date**: 2026-05-25

Use this guide to reach a fully populated demo state from a fresh checkout.

---

## Prerequisites

- PHP 8.3+, Composer, XAMPP (MySQL running)
- `.env` configured with a valid `DB_*` connection
- Dependencies installed: `composer install`

---

## Step 1 — Fresh Install (recommended for first-time setup)

```bash
php artisan migrate:fresh --seed
```

This drops and recreates all tables, then runs all seeders in dependency order:

1. Roles & permissions (`RolePermissionSeeder`)
2. Demo users (`DemoUserSeeder`)
3. Menu categories (`CategorySeeder`)
4. Menu products (`ProductSeeder`)

Category and product images are copied from `database/seeders/assets/` into `public/images/categories/` and `public/images/products/` automatically. No `storage:link` step is needed.

Expected runtime: **under 60 seconds** on a standard development machine.

---

## Step 2 — Verify the Seeded State

### 2a. Check demo user logins

| Role | Email | Password |
|------|-------|----------|
| Admin | `admin@demo.com` | `password` |
| Kitchen | `kitchen@demo.com` | `password` |
| Delivery | `delivery@demo.com` | `password` |
| Customer | `customer@demo.com` | `password` |

Log in at `/login` with any of the above credentials.

### 2b. Admin UI checks

1. Log in as `admin@demo.com`
2. Navigate to `/admin/categories` → expect **5 categories** listed with images
3. Navigate to `/admin/products` → expect **20 products** with names, prices, and availability status
4. Confirm a mix of available (✅) and unavailable (❌) products is visible

### 2c. Public menu check

1. Visit `/menu` (or log in as `customer@demo.com`)
2. Expect categorised product listings with names, descriptions, prices, and images
3. Confirm no broken image errors appear (fallback placeholders display if an asset is missing)

---

## Step 3 — Re-running Seeders (without table drop)

If tables already exist and you only want to fill in any missing records:

```bash
php artisan db:seed
```

This is safe to run multiple times — existing records are **not overwritten** (uses `firstOrCreate`). Any admin edits made via the UI are preserved.

---

## Step 4 — Running a Single Seeder

```bash
# Run in this order if running individually
php artisan db:seed --class=RolePermissionSeeder
php artisan db:seed --class=DemoUserSeeder
php artisan db:seed --class=CategorySeeder
php artisan db:seed --class=ProductSeeder
```

---

## Troubleshooting

| Symptom | Cause | Fix |
|---------|-------|-----|
| `Table 'categories' not found` | Migrations not run | Run `php artisan migrate` first |
| Images not showing (broken link) | Images not copied | Re-run the seeder; check `public/images/categories/` exists |
| Login fails with valid credentials | Users table empty | Run `php artisan db:seed --class=DemoUserSeeder` |
| `Duplicate entry` error | Using `updateOrCreate` instead of `firstOrCreate` | Ensure seeder code uses `firstOrCreate` |
| Cache shows stale category list | Cache not invalidated | Run `php artisan cache:clear` |
