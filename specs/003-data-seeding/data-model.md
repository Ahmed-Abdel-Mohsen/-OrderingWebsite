# Data Model: Data Seeding & Content Population

**Branch**: `003-data-seeding` | **Phase**: 1 | **Date**: 2026-05-25

This document covers the entities seeded in Phase 3. All tables and migrations already exist (Phase 1 & 2); this is a reference-only data model for the seeding phase — no new migrations are introduced.

---

## Entity: Role *(Spatie Permission — Phase 1)*

**Table**: `roles` (managed by Spatie Laravel Permission)

| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| `id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | |
| `name` | VARCHAR(255) | NOT NULL | e.g., `admin`, `kitchen`, `delivery`, `customer` |
| `guard_name` | VARCHAR(255) | NOT NULL | Always `web` |
| `created_at` | TIMESTAMP | | |
| `updated_at` | TIMESTAMP | | |

**Seeded records** (via `RolePermissionSeeder`):

| name | guard_name | permission |
|------|-----------|------------|
| `customer` | `web` | `view customer dashboard` |
| `admin` | `web` | `view admin dashboard` |
| `kitchen` | `web` | `view kitchen dashboard` |
| `delivery` | `web` | `view delivery dashboard` |

**Idempotency**: `Permission::firstOrCreate`, `Role::firstOrCreate`, then `syncPermissions`.

---

## Entity: User *(Phase 1)*

**Table**: `users`

| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| `id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | |
| `name` | VARCHAR(255) | NOT NULL | |
| `email` | VARCHAR(255) | UNIQUE, NOT NULL | |
| `email_verified_at` | TIMESTAMP | NULLABLE | Set to `now()` for demo users |
| `password` | VARCHAR(255) | NOT NULL | Bcrypt hash of `password` |
| `created_at` | TIMESTAMP | | |
| `updated_at` | TIMESTAMP | | |

**Seeded demo users** (via `DemoUserSeeder`):

| name | email | password | role |
|------|-------|----------|------|
| Demo Admin | `admin@demo.com` | `password` | `admin` |
| Demo Kitchen | `kitchen@demo.com` | `password` | `kitchen` |
| Demo Delivery | `delivery@demo.com` | `password` | `delivery` |
| Demo Customer | `customer@demo.com` | `password` | `customer` |

**Idempotency**: `User::firstOrCreate(email)` then `syncRoles`.

---

## Entity: Category *(Phase 2)*

**Table**: `categories`

| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| `id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | |
| `name` | VARCHAR(100) | UNIQUE, NOT NULL | Display name |
| `slug` | VARCHAR(120) | UNIQUE, NOT NULL | URL-friendly, auto-derived |
| `image_path` | VARCHAR(255) | NULLABLE | Relative to `public/`; e.g., `images/categories/appetisers.jpg` |
| `is_active` | BOOLEAN | NOT NULL, DEFAULT `1` | Soft-toggle for visibility |
| `created_at` | TIMESTAMP | | |
| `updated_at` | TIMESTAMP | | |

**Indexes**: `categories_is_active_index` on `is_active`.

**Seeded categories** (via `CategorySeeder`):

| name | slug | is_active | asset file |
|------|------|-----------|------------|
| Appetisers | `appetisers` | true | `database/seeders/assets/categories/appetisers.jpg` |
| Burgers & Sandwiches | `burgers-sandwiches` | true | `database/seeders/assets/categories/burgers-sandwiches.jpg` |
| Mains | `mains` | true | `database/seeders/assets/categories/mains.jpg` |
| Desserts | `desserts` | true | `database/seeders/assets/categories/desserts.jpg` |
| Drinks | `drinks` | true | `database/seeders/assets/categories/drinks.jpg` |

**Idempotency**: `Category::firstOrCreate(slug)`.

**Image URL accessor** (model): `asset($this->image_path)` → `http://…/images/categories/appetisers.jpg`.
Fallback when `image_path` is `null`: `asset('images/placeholder-category.svg')`.

---

## Entity: Product *(Phase 2)*

**Table**: `products`

| Column | Type | Constraints | Notes |
|--------|------|-------------|-------|
| `id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | |
| `category_id` | BIGINT UNSIGNED | FK → `categories.id` RESTRICT | |
| `name` | VARCHAR(150) | NOT NULL | |
| `slug` | VARCHAR(160) | UNIQUE, NOT NULL | Route key |
| `description` | TEXT | NULLABLE | |
| `price` | DECIMAL(8,2) | NOT NULL | |
| `preparation_time` | SMALLINT UNSIGNED | NULLABLE | Minutes |
| `image_path` | VARCHAR(255) | NULLABLE | Relative to `public/`; e.g., `images/products/garlic-bread.jpg` |
| `is_available` | BOOLEAN | NOT NULL, DEFAULT `1` | |
| `created_at` | TIMESTAMP | | |
| `updated_at` | TIMESTAMP | | |

**Indexes**: `products_category_id_index`, `products_name_index`, `products_is_available_index`.

**Seeded products** (via `ProductSeeder` — 20 total, 4 unavailable to satisfy FR-007):

| category | name | price | prep_time | is_available |
|----------|------|-------|-----------|--------------|
| Appetisers | Garlic Bread | 4.50 | 10 | ✅ |
| Appetisers | Soup of the Day | 5.95 | 5 | ✅ |
| Appetisers | Calamari | 8.50 | 12 | ❌ |
| Appetisers | Bruschetta | 6.25 | 8 | ✅ |
| Burgers & Sandwiches | Classic Cheeseburger | 12.95 | 15 | ✅ |
| Burgers & Sandwiches | Chicken Club | 11.50 | 14 | ✅ |
| Burgers & Sandwiches | Veggie Wrap | 9.95 | 10 | ❌ |
| Burgers & Sandwiches | BBQ Pulled Pork Sandwich | 13.50 | 12 | ✅ |
| Mains | Grilled Salmon | 18.50 | 20 | ✅ |
| Mains | Steak Frites | 22.95 | 25 | ✅ |
| Mains | Vegetable Curry | 14.50 | 18 | ❌ |
| Mains | Spaghetti Bolognese | 13.95 | 15 | ✅ |
| Desserts | Chocolate Brownie | 6.95 | 5 | ✅ |
| Desserts | Cheesecake | 7.50 | 5 | ✅ |
| Desserts | Tiramisu | 7.25 | 5 | ❌ |
| Desserts | Ice Cream Sundae | 5.95 | 3 | ✅ |
| Drinks | Fresh Orange Juice | 3.50 | 2 | ✅ |
| Drinks | Espresso | 2.75 | 3 | ✅ |
| Drinks | Sparkling Water | 2.50 | 1 | ✅ |
| Drinks | House Red Wine | 6.50 | 1 | ❌ |

**Idempotency**: `Product::firstOrCreate(slug)`.

**Image URL accessor** (model): `asset($this->image_path)` → `http://…/images/products/garlic-bread.jpg`.
Fallback when `image_path` is `null`: `asset('images/placeholder-product.svg')`.

---

## Future-Phase Stub Entities *(stubs only — no migrations in Phase 3)*

These entities are out of scope for Phase 3 but their seeder stubs must be present in `database/seeders/`.

| Seeder stub | Target entity | Add after |
|-------------|---------------|-----------|
| `AddressSeeder.php` | User delivery addresses | Module 4 (Customer) |
| `OrderSeeder.php` | Demo orders | Module 5 (Orders) |
| `CouponSeeder.php` | Discount coupons | Module 7 (Coupons) |
| `ReviewSeeder.php` | Product reviews | Module 8 (Reviews) |

---

## Entity Relationships

```
roles ──────── role_has_permissions ──── permissions
  │
model_has_roles
  │
users ── (belongsToMany via Spatie) ── roles

categories (1) ──── (N) products
```

**Loading patterns** (no N+1):
- `Category::with('products')` for menu index.
- `Product::with('category')` for product detail / admin list.

---

## Image Asset Layout

```
database/seeders/assets/          ← committed to repo (source)
├── categories/
│   ├── appetisers.jpg
│   ├── burgers-sandwiches.jpg
│   ├── mains.jpg
│   ├── desserts.jpg
│   └── drinks.jpg
└── products/
    ├── garlic-bread.jpg
    ├── soup-of-the-day.jpg
    └── … (20 total)

public/images/                    ← copied at seed time (web-accessible, no symlink)
├── placeholder-category.svg      ← committed static fallback
├── placeholder-product.svg       ← committed static fallback
├── categories/                   ← created by CategorySeeder
│   └── *.jpg
└── products/                     ← created by ProductSeeder
    └── *.jpg
```
