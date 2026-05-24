# Tasks: Data Seeding & Content Population

**Input**: Design documents from `specs/003-data-seeding/`

**Prerequisites**: plan.md ✅ | spec.md ✅ | research.md ✅ | data-model.md ✅ | contracts/seeder-interface.md ✅ | quickstart.md ✅

**Tests**: None — Constitution v1.1.0; manual verification via admin UI and `migrate:fresh --seed` run.

**Organization**: Tasks are grouped by user story. No automated tests are generated (spec assumption + research Decision 5).

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies)
- **[Story]**: Which user story this task belongs to (US1, US2, US3)
- No story label = Setup, Foundational, or Polish phase task

## Path Conventions (Laravel monolith)

- Seeders: `database/seeders/`
- Seeder support: `database/seeders/Support/`
- Seeder assets: `database/seeders/assets/`
- Models: `app/Models/`
- Controllers: `app/Http/Controllers/`
- Views: `resources/views/`
- Public images: `public/images/`
- Project root: `README.md`

---

## Phase 1: Setup (Verify Prerequisites)

**Purpose**: Confirm committed assets and static fallback files are in place before any implementation begins.

- [X] T001 Verify 5 category image assets exist under `database/seeders/assets/categories/` (`appetisers.jpg`, `burgers-sandwiches.jpg`, `mains.jpg`, `desserts.jpg`, `drinks.jpg`) and 20 product image assets exist under `database/seeders/assets/products/`; confirm `public/images/placeholder-category.svg` and `public/images/placeholder-product.svg` are committed

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Fix the image copy pipeline and model accessors so that all three user stories can display seeded images correctly. This phase MUST be complete before any user story phase begins.

**⚠️ CRITICAL**: No user story work can begin until this phase is complete — image URLs will be broken without it.

- [X] T002 Fix `MenuImageHelper::publish()` to copy assets using `File::ensureDirectoryExists()` + `File::copy()` into `public_path('images/categories/')` / `public_path('images/products/')` and return the relative path (e.g. `images/categories/appetisers.jpg`); remove all `Storage::disk('public')` usage in `database/seeders/Support/MenuImageHelper.php`
- [X] T003 [P] Fix `Category` model `image_url` accessor to return `asset($this->image_path)` when `image_path` is set, falling back to `asset('images/placeholder-category.svg')` when null; remove `Storage::disk('public')->url()` usage in `app/Models/Category.php`
- [X] T004 [P] Fix `Product` model `image_url` accessor to return `asset($this->image_path)` when `image_path` is set, falling back to `asset('images/placeholder-product.svg')` when null; remove `Storage::disk('public')->url()` usage in `app/Models/Product.php`

**Checkpoint**: Image pipeline fixed — seeded images will resolve to `/images/categories/*.jpg` and `/images/products/*.jpg` without a storage symlink.

---

## Phase 3: User Story 1 — Developer Resets to a Clean Demo State (Priority: P1) 🎯 MVP

**Goal**: A single `php artisan migrate:fresh --seed` command produces a consistent, fully-populated demo database — 4 roles, 4 demo users, 5 categories, 20 products — with idempotent seeders, future-phase stubs, and cache invalidation.

**Independent Test**: Run `php artisan migrate:fresh --seed` on a clean environment and verify in the database that 4 roles, 4 users, 5 categories, and 20 products exist; re-run `php artisan db:seed` and confirm no duplicate-record errors and no admin-edit overwrites.

### Implementation for User Story 1

- [X] T005 [P] [US1] Fix `CategorySeeder` to replace `updateOrCreate` with `firstOrCreate(['slug' => $slug], $data)` for all 5 category records in `database/seeders/CategorySeeder.php`
- [X] T006 [P] [US1] Fix `ProductSeeder` to replace `updateOrCreate` with `firstOrCreate(['slug' => $slug], $data)` for all 20 product records in `database/seeders/ProductSeeder.php`
- [X] T007 [US1] Verify `DemoUserSeeder` uses `User::firstOrCreate(['email' => $email], $data)` then `$user->syncRoles($role)` for all 4 demo users (admin, kitchen, delivery, customer) in `database/seeders/DemoUserSeeder.php`
- [X] T008 [P] [US1] Create `AddressSeeder` as an empty `Seeder` subclass with a prominent comment `// TODO: add after Module 4 (Customer / Addresses)` in `database/seeders/AddressSeeder.php`
- [X] T009 [P] [US1] Create `OrderSeeder` as an empty `Seeder` subclass with a prominent comment `// TODO: add after Module 5 (Orders)` in `database/seeders/OrderSeeder.php`
- [X] T010 [P] [US1] Create `CouponSeeder` as an empty `Seeder` subclass with a prominent comment `// TODO: add after Module 7 (Coupons)` in `database/seeders/CouponSeeder.php`
- [X] T011 [P] [US1] Create `ReviewSeeder` as an empty `Seeder` subclass with a prominent comment `// TODO: add after Module 8 (Reviews)` in `database/seeders/ReviewSeeder.php`
- [X] T012 [US1] Update `DatabaseSeeder::run()` to call seeders in FK-safe order (`RolePermissionSeeder` → `DemoUserSeeder` → `CategorySeeder` → `ProductSeeder`) and add four commented-out stub entries (`AddressSeeder`, `OrderSeeder`, `CouponSeeder`, `ReviewSeeder`) with "add after Module N" notes in `database/seeders/DatabaseSeeder.php`
- [X] T013 [US1] Add `Cache::forget('menu.index')` at the end of `CategorySeeder::run()` and `ProductSeeder::run()` to invalidate the menu cache after each seeder completes in `database/seeders/CategorySeeder.php` and `database/seeders/ProductSeeder.php`

**Checkpoint**: US1 complete — `php artisan migrate:fresh --seed` produces a deterministic demo dataset with no duplicate errors on re-run. Verify against acceptance scenarios 1–5 in spec.md.

---

## Phase 4: User Story 2 — Admin Browses a Realistic Menu (Priority: P2)

**Goal**: The admin can log in and immediately see all seeded categories and products with images, availability badges, and pricing — no manual data entry required.

**Independent Test**: Log in as `admin@demo.com` / `password`, navigate to `/admin/categories` and confirm 5 categories appear with images; navigate to `/admin/products` and confirm 20 products appear with name, category, price, availability badge, and image (including both available and unavailable items).

### Implementation for User Story 2

- [X] T014 [P] [US2] Verify admin categories index view renders `$category->image_url` (not a raw storage path) and displays category name and image; update the `<img>` src attribute if it uses a hardcoded storage path in `resources/views/admin/categories/index.blade.php`
- [X] T015 [P] [US2] Verify admin products index view renders `$product->image_url` and displays name, category name, price, availability badge (available/unavailable); update any hardcoded storage paths if present in `resources/views/admin/products/index.blade.php`

**Checkpoint**: US2 complete — admin UI shows a fully populated menu with working images and availability status. Verify against acceptance scenarios 1–3 in spec.md.

---

## Phase 5: User Story 3 — Customer Browses a Populated Menu (Priority: P3)

**Goal**: A visitor (or `customer@demo.com`) can open `/menu` and see a categorised, realistic restaurant menu with product images, names, descriptions, and prices.

**Independent Test**: Visit `/menu` as a guest and confirm all active categories are listed, each showing their available products with name, description, price, and image. Confirm no broken image errors appear (placeholder SVG renders for any missing asset).

### Implementation for User Story 3

- [X] T016 [P] [US3] Verify the customer `MenuController` loads categories using `Category::with('products')->where('is_active', true)->get()` (no N+1); update the query if eager loading is missing in `app/Http/Controllers/Customer/MenuController.php`
- [X] T017 [P] [US3] Verify the customer menu view renders `$product->image_url` (not a raw storage path) and displays category name, product name, description, price, and image per product; update any hardcoded storage paths if present in `resources/views/customer/menu/index.blade.php`

**Checkpoint**: US3 complete — public menu page shows a fully categorised, realistic menu with working images. Verify against acceptance scenarios 1–2 in spec.md.

---

## Phase 6: Polish & Cross-Cutting Concerns

**Purpose**: Documentation and final cross-cutting improvements that span all three user stories.

- [X] T018 Create `README.md` at the project root with: (1) one-paragraph project overview, (2) requirements (PHP 8.3+, Composer, MySQL/XAMPP), (3) setup instructions (`composer install`, `.env` config, `php artisan migrate:fresh --seed`), (4) demo credentials table (role / email / password / dashboard URL for all 4 users), (5) link to `specs/003-data-seeding/quickstart.md` for full verification steps — per FR-012 and SC-006

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: No dependencies — verify assets immediately
- **Foundational (Phase 2)**: Depends on Phase 1 completion — BLOCKS all user stories
- **User Stories (Phase 3–5)**: All depend on Foundational (Phase 2) completion
  - US1 (Phase 3) can start as soon as Phase 2 is complete
  - US2 (Phase 4) can start as soon as Phase 2 is complete — independent of US1
  - US3 (Phase 5) can start as soon as Phase 2 is complete — independent of US1 and US2
- **Polish (Phase 6)**: Depends on all desired user stories being complete; T018 (README) can be written in parallel with any phase

### User Story Dependencies

- **US1 (P1)**: Depends on Foundational (Phase 2) only; no dependency on US2 or US3
- **US2 (P2)**: Depends on Foundational (Phase 2) and US1 (Phase 3) — needs seeded data to be present
- **US3 (P3)**: Depends on Foundational (Phase 2) and US1 (Phase 3) — needs seeded data to be present

### Within User Story 1

- T005 and T006 (seeder idempotency fixes) are independent — run in parallel
- T008, T009, T010, T011 (stub files) are all independent — run in parallel
- T012 (DatabaseSeeder update) depends on T008–T011 being created first
- T013 (cache invalidation) can be done alongside T005/T006

### Within User Stories 2 & 3

- T014, T015 (US2) are independent — run in parallel
- T016, T017 (US3) are independent — run in parallel
- US2 and US3 phases can be worked in parallel if two developers are available

---

## Parallel Execution Examples

### Phase 2: Foundational (all 3 tasks are parallel after T002)

```
T002 → MenuImageHelper fix (must complete first)
         ↓ (T002 done)
T003 ║  T004   ← model accessor fixes (parallel, different files)
```

### Phase 3: User Story 1

```
T005 ║ T006 ║ T007  ← seeder idempotency (parallel, different files)
T008 ║ T009 ║ T010 ║ T011  ← stub files (parallel, independent)
         ↓ (T008–T011 done)
       T012  ← DatabaseSeeder update
       T013  ← cache invalidation (can be done with T005/T006)
```

### Phase 4 & 5 (parallel across US2 and US3)

```
T014 ║ T015  ← US2 admin views (parallel, different files)
T016 ║ T017  ← US3 customer views (parallel, different files)
```

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Complete Phase 1: Setup (verify assets)
2. Complete Phase 2: Foundational — fix image pipeline (CRITICAL, blocks everything)
3. Complete Phase 3: User Story 1 — idempotent seeders + stubs + DatabaseSeeder
4. **STOP and VALIDATE**: Run `php artisan migrate:fresh --seed`; check DB has 4 roles, 4 users, 5 categories, 20 products; re-run `db:seed` and confirm no errors
5. Demo: log in with each demo user credential

### Incremental Delivery

1. Complete Setup + Foundational → image pipeline ready
2. Add US1 → `migrate:fresh --seed` works end-to-end → **MVP!**
3. Add US2 → admin UI shows realistic seeded content with images
4. Add US3 → customer-facing menu page is demo-ready
5. Polish → README documents credentials for team onboarding

### Solo Developer Strategy

Work sequentially in priority order:

1. Phase 1 → Phase 2 (foundation)
2. Phase 3 US1 (core seeding pipeline)
3. Phase 4 US2 (admin verification)
4. Phase 5 US3 (customer verification)
5. Phase 6 Polish (README)

---

## Notes

- No automated tests — manual verification via admin UI and `migrate:fresh --seed`
- `[P]` tasks operate on different files and have no unresolved dependencies
- `[Story]` label maps each task to a specific user story for traceability
- All seeders use `firstOrCreate` — never overwrite existing admin edits (FR-008)
- Images served from `public/images/` — no `storage:link` required (FR-009)
- Commit after each phase or logical group
- Stop at Phase 3 checkpoint to validate US1 before proceeding to US2/US3
- Future-phase stubs (T008–T011) require no implementation — empty class body only
