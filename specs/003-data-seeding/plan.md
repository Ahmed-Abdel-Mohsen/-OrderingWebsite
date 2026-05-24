# Implementation Plan: Data Seeding & Content Population

**Branch**: `003-data-seeding` | **Date**: 2026-05-25 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `specs/003-data-seeding/spec.md`

---

## Summary

Populate a fresh development database with a deterministic, realistic demo dataset — 4 roles, 4 demo users (one per role), 5 menu categories, and 20 menu products — via a single `php artisan migrate:fresh --seed` command, with image assets copied directly to `public/images/` (no storage symlink required), idempotent `firstOrCreate` insertions, future-phase seeder stubs, and documented demo credentials in the README.

The core seeder classes, models, migrations, and image assets are already present from earlier sessions. This phase closes three remaining gaps: (1) `updateOrCreate` → `firstOrCreate` in `CategorySeeder`/`ProductSeeder`, (2) `MenuImageHelper` uses `Storage::disk('public')` instead of copying directly to `public/images/`, and (3) missing README with demo credentials and future-phase stubs.

---

## Technical Context

**Language/Version**: PHP 8.3+ / Laravel 12

**Primary Dependencies**: Spatie Laravel Permission 6.x, Laravel Breeze, Eloquent ORM, Illuminate\Support\Facades\File

**Storage**: MySQL — Eloquent ORM exclusively; image assets copied to `public/images/` via `File::copy()`

**Testing**: None (Constitution v1.1.0 — no automated tests required; manual verification via admin UI)

**Target Platform**: XAMPP (local development), Linux/Apache (production)

**Project Type**: Web application — admin dashboard + customer-facing restaurant ordering system

**Performance Goals**: `migrate:fresh --seed` completes in under 60 seconds (SC-001)

**Constraints**:
- `firstOrCreate` for all seeder insertions; never overwrite admin edits (FR-008)
- Images copied directly to `public/images/`; no `storage:link` (FR-009)
- All seeder assets committed to repo; no external download at seed time
- Production safety: seeders are `migrate:fresh`-safe, not run standalone in prod

**Scale/Scope**: 4 roles, 4 users, 5 categories, 20 products; 4 future-phase stubs

---

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-checked post-design below.*

### Pre-Design Check

| Principle | Status | Notes |
|-----------|--------|-------|
| I. Laravel Conventions First | ✅ PASS | Seeders generated via `make:seeder`; Eloquent models; Artisan commands used throughout |
| II. Service Layer Architecture | ✅ PASS | Seeders are data-population scripts, not business logic; no service layer needed |
| III. Role-Based Authorization | ✅ PASS | `RolePermissionSeeder` seeds all 4 roles and permissions via Spatie; `DemoUserSeeder` assigns roles |
| IV. Security & Validation First | ✅ PASS | No user input; all seeder data is static/internal; no form requests required |
| V. Performance by Default | ✅ PASS | `Category::with('products')` used in menu; `Cache::forget('menu.index')` after each seeder run |
| VI. Phased Implementation | ✅ PASS | Phase 3 depends on Phase 1 (auth/roles) and Phase 2 (categories/products migrations) both complete |

**Complexity violations**: None.

### Post-Design Re-Check

| Principle | Status | Notes |
|-----------|--------|-------|
| I. Laravel Conventions First | ✅ PASS | `File` facade for direct copy; `public_path()` helper; no raw file paths |
| II. Service Layer | ✅ PASS | N/A — no business logic introduced |
| III. Role-Based Auth | ✅ PASS | All 4 roles seeded with permissions |
| IV. Security | ✅ PASS | Images copied from committed repo assets; no external input |
| V. Performance | ✅ PASS | Cache invalidation after seeding; no N+1 in models |
| VI. Phased Discipline | ✅ PASS | Stubs added for Modules 4, 5, 7, 8; Phase 3 seeders run after Phase 1/2 |

---

## Project Structure

### Documentation (this feature)

```text
specs/003-data-seeding/
├── plan.md              ← this file
├── research.md          ← Phase 0 output (all NEEDS CLARIFICATION resolved)
├── data-model.md        ← Phase 1 output (entity schemas for seeded data)
├── quickstart.md        ← Phase 1 output (how to seed and verify)
├── contracts/
│   └── seeder-interface.md   ← Phase 1 output (command contracts + credentials)
└── tasks.md             ← Phase 2 output (/speckit-tasks command — not yet created)
```

### Source Code (repository root)

```text
database/
├── migrations/
│   ├── 2026_05_25_000001_create_categories_table.php   ← EXISTS (Phase 2)
│   └── 2026_05_25_000002_create_products_table.php     ← EXISTS (Phase 2)
└── seeders/
    ├── DatabaseSeeder.php          ← EXISTS — needs future-phase stubs added
    ├── RolePermissionSeeder.php    ← EXISTS (Phase 1) — no changes
    ├── DemoUserSeeder.php          ← EXISTS — no changes
    ├── CategorySeeder.php          ← EXISTS — fix: updateOrCreate → firstOrCreate
    ├── ProductSeeder.php           ← EXISTS — fix: updateOrCreate → firstOrCreate
    ├── Support/
    │   └── MenuImageHelper.php     ← EXISTS — fix: Storage::disk('public') → File::copy to public/
    ├── assets/
    │   ├── categories/             ← EXISTS — 5 .jpg files committed
    │   └── products/               ← EXISTS — 20 .jpg files committed
    │
    ├── AddressSeeder.php           ← TO CREATE (empty stub for Module 4)
    ├── OrderSeeder.php             ← TO CREATE (empty stub for Module 5)
    ├── CouponSeeder.php            ← TO CREATE (empty stub for Module 7)
    └── ReviewSeeder.php            ← TO CREATE (empty stub for Module 8)

app/Models/
├── Category.php    ← EXISTS — fix: Storage::disk('public')->url() → asset()
└── Product.php     ← EXISTS — fix: Storage::disk('public')->url() → asset()

public/images/
├── placeholder-category.svg   ← EXISTS (committed static fallback)
├── placeholder-product.svg    ← EXISTS (committed static fallback)
├── categories/                ← TO CREATE at seed time (not committed)
└── products/                  ← TO CREATE at seed time (not committed)

README.md   ← TO CREATE — demo credentials + seeding instructions
```

**Structure Decision**: Standard Laravel monolith — single project root. All seeder files live in `database/seeders/`. No backend/frontend split needed for this phase.

---

## Implementation Gaps (what remains to be built)

The following items are confirmed not yet done and must be addressed in tasks:

### Gap 1 — `firstOrCreate` Idempotency (CategorySeeder, ProductSeeder)

**Files**: `database/seeders/CategorySeeder.php`, `database/seeders/ProductSeeder.php`

**Current**: Both use `updateOrCreate(slug, data)` which overwrites all fields on re-run, including admin edits to `is_active`, `image_path`, and price.

**Required**: Change to `firstOrCreate(slug, data)` — create only if absent; leave existing records entirely unchanged.

**Spec reference**: FR-008, spec clarification 2026-05-25.

---

### Gap 2 — Image Copy Mechanism (MenuImageHelper, Category model, Product model)

**Files**: `database/seeders/Support/MenuImageHelper.php`, `app/Models/Category.php`, `app/Models/Product.php`

**Current**: `MenuImageHelper::publish()` uses `Storage::disk('public')->put(...)` which writes to `storage/app/public/images/...`. The model accessor uses `Storage::disk('public')->url($this->image_path)` generating `/storage/images/...` URLs. This requires `php artisan storage:link`.

**Required**: 
- `MenuImageHelper::publish()` must copy to `public_path('images/categories/')` / `public_path('images/products/')` using `File::ensureDirectoryExists()` + `File::copy()`.
- `image_path` column stores a path relative to `public/` root (e.g., `images/categories/appetisers.jpg`).
- Model accessor changes to `asset($this->image_path)` → generates `http://…/images/categories/appetisers.jpg` (no symlink).

**Spec reference**: FR-009, research Decision 2.

---

### Gap 3 — Future-Phase Seeder Stubs (DatabaseSeeder + 4 new files)

**Files**: `database/seeders/DatabaseSeeder.php`, + 4 new stub files

**Current**: `DatabaseSeeder` has no stub entries for future modules. No stub seeder files exist.

**Required**:
- Create `AddressSeeder.php`, `OrderSeeder.php`, `CouponSeeder.php`, `ReviewSeeder.php` as empty stubs with "add after Module N" comment.
- Add commented-out stub entries in `DatabaseSeeder::run()` in the correct FK-safe order.

**Spec reference**: FR-013.

---

### Gap 4 — README with Demo Credentials

**File**: `README.md` (to create)

**Current**: No README exists.

**Required**: Create a `README.md` that includes at minimum:
- Project overview (1 paragraph)
- Requirements (PHP, Composer, MySQL)
- Setup instructions (`composer install`, `.env` config, `migrate:fresh --seed`)
- Demo user credentials table (role, email, password)
- Link to `specs/003-data-seeding/quickstart.md` for full verification steps

**Spec reference**: FR-012, SC-006.

---

## Complexity Tracking

No constitution violations. No complexity justification required.
