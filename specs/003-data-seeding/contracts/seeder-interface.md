# Contract: Seeder Command Interface

**Branch**: `003-data-seeding` | **Phase**: 1 | **Date**: 2026-05-25

---

## Overview

Phase 3 does not introduce new HTTP routes or API endpoints. Its public interface is the Artisan seeder system: a set of commands that populate the database with deterministic demo data.

---

## Commands

### Full Reset (primary workflow)

```bash
php artisan migrate:fresh --seed
```

| Aspect | Contract |
|--------|----------|
| **Precondition** | Database connection configured in `.env`; migrations exist |
| **Side effects** | Drops and recreates all tables; copies image assets to `public/images/` |
| **Postcondition** | 4 roles, 4 users, 5 categories, 20 products present; all demo users can log in |
| **Time limit** | Must complete in under 60 seconds on a standard dev machine (SC-001) |
| **Idempotency** | Full reset by definition; safe to repeat |

### Seed Only (additive, no table drop)

```bash
php artisan db:seed
```

| Aspect | Contract |
|--------|----------|
| **Precondition** | Tables exist (migrations already run) |
| **Side effects** | Copies image assets to `public/images/`; invalidates `menu.index` cache key |
| **Postcondition** | All missing demo records are inserted; existing records are unchanged |
| **Idempotency** | Safe to repeat — uses `firstOrCreate`; no duplicate-record errors |

### Single Seeder (targeted)

```bash
php artisan db:seed --class=CategorySeeder
php artisan db:seed --class=ProductSeeder
php artisan db:seed --class=DemoUserSeeder
php artisan db:seed --class=RolePermissionSeeder
```

| Aspect | Contract |
|--------|----------|
| **Precondition** | Upstream FK tables must already exist and be populated |
| **Ordering** | `RolePermissionSeeder` → `DemoUserSeeder` → `CategorySeeder` → `ProductSeeder` |
| **Idempotency** | Same as `db:seed`; safe to repeat individually |

---

## Error Contracts

| Condition | Behaviour |
|-----------|-----------|
| Migrations not run | Artisan will throw `PDO::SQLSTATE[42S02]: Table not found`; seeder must NOT silence this |
| Image asset missing from `database/seeders/assets/` | `MenuImageHelper::publish()` returns `null`; seeder uses `null` as `image_path` and model falls back to placeholder |
| Duplicate slug on re-run | `firstOrCreate` skips insert; no exception thrown |
| Run in production (no `migrate:fresh`) | `db:seed` alone is safe; `migrate:fresh --seed` MUST NOT be run in production |

---

## `DatabaseSeeder` Call Order

```php
$this->call([
    RolePermissionSeeder::class,   // Phase 1 — roles + permissions
    DemoUserSeeder::class,         // Phase 3 — one user per role
    CategorySeeder::class,         // Phase 3 — 5 menu categories
    ProductSeeder::class,          // Phase 3 — 20 menu products

    // Stub — add after Module 4 (Customer / Addresses)
    // AddressSeeder::class,

    // Stub — add after Module 5 (Orders)
    // OrderSeeder::class,

    // Stub — add after Module 7 (Coupons)
    // CouponSeeder::class,

    // Stub — add after Module 8 (Reviews)
    // ReviewSeeder::class,
]);
```

---

## Demo User Credentials

These credentials are the canonical demo logins after running any seeding command:

| Role | Email | Password | Dashboard URL |
|------|-------|----------|---------------|
| Admin | `admin@demo.com` | `password` | `/admin/dashboard` |
| Kitchen | `kitchen@demo.com` | `password` | `/kitchen/dashboard` |
| Delivery | `delivery@demo.com` | `password` | `/delivery/dashboard` |
| Customer | `customer@demo.com` | `password` | `/customer/dashboard` |

> **Security note**: These credentials are for development/demo use only. Never use `migrate:fresh --seed` on a production database.
