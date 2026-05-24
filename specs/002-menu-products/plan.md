# Implementation Plan: Phase 2 — Menu & Products

**Branch**: `002-menu-products` | **Date**: 2026-05-25 | **Spec**: [spec.md](./spec.md)

**Input**: Feature specification from `/specs/002-menu-products/spec.md`

## Summary

Phase 2 adds the full Menu & Products domain to the Laravel 12 restaurant platform. It introduces two core entities — `Category` and `Product` — with admin-only CRUD management (create, edit, toggle visibility, delete with guard), a public menu listing page with category filtering and name/description search, and an individual product detail page. Image uploads are handled via Laravel Storage. All business logic lives in `CategoryService` and `ProductService`; Blade + Alpine.js delivers the client-side filtering and search without extra page loads.

## Technical Context

**Language/Version**: PHP 8.3+, Laravel 12

**Primary Dependencies**:
- `spatie/laravel-permission` ^6.x — already installed; `role:admin` middleware applied to management routes
- Tailwind CSS 3.x + Alpine.js 3.x — client-side category filter and search (no extra packages)
- Laravel Storage (`local` disk + `storage:link`) — image file management
- No additional Composer packages required for this phase

**Storage**: MySQL 8.x via Eloquent ORM exclusively

**Target Platform**: XAMPP + Apache (development), Nginx + PHP-FPM (production)

**Project Type**: Multi-role web application (Blade-rendered, single domain)

**Performance Goals**:
- Public menu page renders with full content in < 3 seconds (SC-005)
- Availability toggle reflected on public menu in < 5 seconds on next page load (SC-003)
- Customer locates any product via search in < 30 seconds on a 50+ item menu (SC-004)
- Admin creates a new product including image upload in < 2 minutes (SC-002)

**Constraints**:
- Image uploads: validate MIME type (`image/jpeg`, `image/png`, `image/webp`), max 2 MB; store via `Storage::disk('public')` to `images/categories/` and `images/products/`
- Category deletion blocked when products exist (FR-003)
- Category names unique across the system (FR-004)
- Product slug and category slug auto-generated from name via `Str::slug()`; not user-editable
- Only `admin` role may access `/admin/categories/*` and `/admin/products/*` (FR-015)
- Single image per product; multi-image galleries out of scope
- Single currency; no multi-currency support
- "Add to Cart" on detail page is a visual placeholder — wired in Phase 4

**Scale/Scope**: Phase 2 only — 2 new DB entities, ~16 routes, ~6 Blade views, 2 services, 2 policies, 4 Form Requests

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| # | Principle | Status | Notes |
|---|-----------|--------|-------|
| I | **Laravel Conventions First** | ✅ PASS | `Category`, `Product` models via `make:model -m`; `Admin\CategoryController`, `Admin\ProductController`, `MenuController` via `make:controller -r`; Form Requests via `make:request`; routes in `routes/web.php`; Blade views under `resources/views/admin/categories/`, `resources/views/admin/products/`, `resources/views/menu/`. |
| II | **Service Layer Architecture** | ✅ PASS | `CategoryService` (`create`, `update`, `delete`, `toggleActive`) and `ProductService` (`create`, `update`, `delete`, `toggleAvailability`) encapsulate all business logic. Controllers delegate exclusively. Models hold only relationships, scopes, and casts. |
| III | **Role-Based Authorization Everywhere** | ✅ PASS | `role:admin` Spatie middleware wraps all `/admin/categories` and `/admin/products` route groups. `CategoryPolicy` and `ProductPolicy` guard update/delete. Blade views use `@role`/`@can` exclusively; no bare PHP `if` for auth. Public menu routes are open (no auth required). |
| IV | **Security & Validation First** | ✅ PASS | `StoreCategoryRequest`, `UpdateCategoryRequest`, `StoreProductRequest`, `UpdateProductRequest` — all user input goes through Form Requests. Image uploads validated for MIME type and max size. Output in Blade uses `{{ }}` exclusively. CSRF active on all state-changing routes. |
| V | **Performance by Default** | ✅ PASS | Public menu query eager-loads `categories.products` with scoped conditions. Admin lists paginated (15/page). Database indexes on `slug` (both tables), `category_id`, `is_available`, `is_active`. No N+1 on any listing page. `Cache::remember()` applied to the public menu query (TTL 60 s). |
| VI | **Phased Implementation Discipline** | ✅ PASS | Phase 1 is complete. No Phase 3+ entities (Cart, Order, etc.) introduced here. "Add to Cart" button is a static UI placeholder only. |

**Gate Result**: ALL PASS — proceed to Phase 0 research.

## Project Structure

### Documentation (this feature)

```text
specs/002-menu-products/
├── plan.md              # This file (/speckit-plan command output)
├── research.md          # Phase 0 output (/speckit-plan command)
├── data-model.md        # Phase 1 output (/speckit-plan command)
├── quickstart.md        # Phase 1 output (/speckit-plan command)
├── contracts/           # Phase 1 output (/speckit-plan command)
│   └── web-routes.md
└── tasks.md             # Phase 2 output (/speckit-tasks command — NOT created by /speckit-plan)
```

### Source Code (repository root)

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   │   ├── CategoryController.php        # Resourceful; delegates to CategoryService
│   │   │   └── ProductController.php         # Resourceful; delegates to ProductService
│   │   └── MenuController.php                # Public: index (list), show (detail)
│   └── Requests/
│       └── Admin/
│           ├── StoreCategoryRequest.php
│           ├── UpdateCategoryRequest.php
│           ├── StoreProductRequest.php
│           └── UpdateProductRequest.php
├── Models/
│   ├── Category.php                          # HasMany Product; scopes: active()
│   └── Product.php                           # BelongsTo Category; scopes: available()
├── Services/
│   ├── CategoryService.php                   # create(), update(), delete(), toggleActive()
│   └── ProductService.php                    # create(), update(), delete(), toggleAvailability()
└── Policies/
    ├── CategoryPolicy.php
    └── ProductPolicy.php

resources/views/
├── admin/
│   ├── categories/
│   │   ├── index.blade.php                   # Paginated list + delete form
│   │   ├── create.blade.php
│   │   └── edit.blade.php
│   └── products/
│       ├── index.blade.php                   # Paginated list + toggle + delete
│       ├── create.blade.php
│       └── edit.blade.php
└── menu/
    ├── index.blade.php                       # Public menu (Alpine.js filter + search)
    └── show.blade.php                        # Product detail page

database/
├── migrations/
│   ├── [timestamp]_create_categories_table.php
│   └── [timestamp]_create_products_table.php
└── seeders/
    ├── CategorySeeder.php                    # 4–6 demo categories
    └── ProductSeeder.php                     # 12–20 demo products

public/
└── storage -> ../storage/app/public          # Created by php artisan storage:link
```

**Structure Decision**: Single Laravel application, no frontend/backend split. Blade views server-rendered. Admin controllers namespaced under `Admin\`; public controller (`MenuController`) at root level. Matches the folder architecture defined in the constitution.

## Complexity Tracking

> No Constitution Check violations — this section is not applicable for Phase 2.
