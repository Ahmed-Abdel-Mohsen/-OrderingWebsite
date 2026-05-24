---

description: "Task list for Phase 2 — Menu & Products"
---

# Tasks: Phase 2 — Menu & Products

**Input**: Design documents from `/specs/002-menu-products/`

**Prerequisites**: plan.md ✅ · spec.md ✅ · research.md ✅ · data-model.md ✅ · contracts/web-routes.md ✅ · quickstart.md ✅

**Tests**: No automated tests — explicitly out of scope per spec.md. Manual verification via `quickstart.md`.

**Organization**: Tasks are grouped by user story to enable independent implementation and testing of each story.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies)
- **[Story]**: Which user story this task belongs to (US1, US2, US3, US4)
- Exact file paths included in every task description

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: One-time setup tasks that unblock all subsequent phases

- [X] T001 Create `app/Exceptions/CannotDeleteCategoryException.php` — custom exception thrown by `CategoryService::delete()` when products exist
- [X] T002 [P] Create placeholder SVG assets `public/images/placeholder-category.svg` and `public/images/placeholder-product.svg` — grey rectangle with dish icon, no external CDN
- [X] T003 [P] Create Blade component `resources/views/components/placeholder-image.blade.php` — renders placeholder SVG when `$imagePath` is null, reused by categories and products
- [X] T004 Run `php artisan storage:link` to create the `public/storage → ../storage/app/public` symlink required for uploaded image delivery

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Database schema, Eloquent models, route definitions, and policy registration — MUST be complete before ANY user story can begin

**⚠️ CRITICAL**: No user story work can begin until this phase is complete

- [X] T005 Create migration `database/migrations/[timestamp]_create_categories_table.php` — columns: `id`, `name varchar(100) UNIQUE`, `slug varchar(120) UNIQUE`, `image_path varchar(255) nullable`, `is_active boolean default true`, `timestamps`; indexes: `categories_is_active_index`
- [X] T006 Create migration `database/migrations/[timestamp]_create_products_table.php` — columns: `id`, `category_id FK→categories.id restrictOnDelete`, `name varchar(150)`, `slug varchar(160) UNIQUE`, `description text nullable`, `price decimal(8,2)`, `preparation_time smallint unsigned nullable`, `image_path varchar(255) nullable`, `is_available boolean default true`, `timestamps`; indexes: `products_category_id_index`, `products_name_index`, `products_is_available_index`
- [X] T007 Run `php artisan migrate` to apply both migrations (categories first, then products)
- [X] T008 [P] Create `app/Models/Category.php` — `$fillable` (`name`, `slug`, `image_path`, `is_active`), `$casts` (`is_active => boolean`), `hasMany(Product::class)` relationship, `scopeActive()`, `withCount('products')` usage, `getImageUrlAttribute()` using `Storage::disk('public')->url()` or placeholder
- [X] T009 [P] Create `app/Models/Product.php` — `$fillable` (`category_id`, `name`, `slug`, `description`, `price`, `preparation_time`, `image_path`, `is_available`), `$casts` (`price => decimal:2`, `is_available => boolean`), `belongsTo(Category::class)` relationship, `scopeAvailable()`, `getImageUrlAttribute()` using `Storage::disk('public')->url()` or placeholder
- [X] T010 Register admin route group in `routes/web.php` — `middleware(['auth', 'verified', 'role:admin'])`, `prefix('admin')`, `name('admin.')`, containing two resource route stubs for `Admin\CategoryController` and `Admin\ProductController` (routes will be fulfilled in US1 and US2 phases)
- [X] T011 [P] Register public menu routes in `routes/web.php` — `GET /menu` → `MenuController@index` named `menu.index`; `GET /menu/{product:slug}` → `MenuController@show` named `menu.show`; both wrapped in `web` middleware group only
- [X] T012 Register `CategoryPolicy` and `ProductPolicy` in `app/Providers/AppServiceProvider.php` `boot()` method via `Gate::policy()` calls

**Checkpoint**: Database tables exist, models are functional, routes are registered, policies are wired — user story implementation can now begin

---

## Phase 3: User Story 1 — Admin Manages Categories (Priority: P1) 🎯 MVP

**Goal**: Admin can create, list, edit, toggle active state, and delete categories through the admin panel

**Independent Test**: Log in as admin → create "Test Category" → verify it appears in list → edit name → toggle inactive → confirm hidden on `/menu` → toggle active → delete (no products) → confirm gone; attempt to delete a category with products and confirm guard error

### Implementation for User Story 1

- [X] T013 [P] [US1] Create `app/Http/Requests/Admin/StoreCategoryRequest.php` — `authorize()` returns `true` (role:admin middleware handles auth); rules: `name required string max:100 unique:categories,name`, `image nullable image mimes:jpg,jpeg,png,webp max:2048`, `is_active boolean`
- [X] T014 [P] [US1] Create `app/Http/Requests/Admin/UpdateCategoryRequest.php` — same rules as Store but unique name excludes current record `unique:categories,name,{$this->category->id}`
- [X] T015 [US1] Create `app/Services/CategoryService.php` — `create(array $data): Category` (slug via `Str::slug`, image store to `images/categories/`, save), `update(Category $category, array $data): Category` (replace image, delete old via Storage), `delete(Category $category): void` (throw `CannotDeleteCategoryException` if `$category->products()->exists()`; delete image if set), `toggleActive(Category $category): Category`
- [X] T016 [US1] Create `app/Policies/CategoryPolicy.php` — `update(User $user, Category $category): bool` and `delete(User $user, Category $category): bool` — both return `$user->hasRole('admin')`
- [X] T017 [US1] Create `app/Http/Controllers/Admin/CategoryController.php` — `index()` passes `Category::withCount('products')->orderBy('name')->paginate(15)`; `create()` returns blank view; `store(StoreCategoryRequest $request)` delegates to `CategoryService::create()`, redirects to `admin.categories.index` with `success` flash; `edit(Category $category)` returns edit view; `update(UpdateCategoryRequest $request, Category $category)` authorizes via `CategoryPolicy@update`, delegates to `CategoryService::update()`; `destroy(Category $category)` authorizes via `CategoryPolicy@delete`, calls `CategoryService::delete()`, catches `CannotDeleteCategoryException` and redirects with `error` flash
- [X] T018 [P] [US1] Create `resources/views/admin/categories/index.blade.php` — extends admin layout; table with columns: Name, Image thumbnail, Product Count, Active badge, Actions (Edit link, Delete form with CSRF + `@method('DELETE')` and JS confirm); pagination links; success/error flash message display
- [X] T019 [P] [US1] Create `resources/views/admin/categories/create.blade.php` — extends admin layout; form `action=admin.categories.store` `method=POST` `enctype=multipart/form-data`; fields: name (text, `old('name')`), image (file input), is_active (checkbox, default checked); validation error display with `@error`
- [X] T020 [US1] Create `resources/views/admin/categories/edit.blade.php` — same as create but `@method('PUT')`, pre-fills `name`, shows current image thumbnail with "Remove" option, `is_active` checkbox reflects current state
- [X] T021 [P] [US1] Create `database/seeders/CategorySeeder.php` — inserts 5 categories: Appetisers, Burgers & Sandwiches, Mains, Desserts, Drinks; uses `Category::create()` with `Str::slug()` for slug; all `is_active = true`
- [X] T022 [US1] Register `CategorySeeder` in `database/seeders/DatabaseSeeder.php` after `RolePermissionSeeder` and `DemoUserSeeder`; run `php artisan db:seed --class=CategorySeeder`

**Checkpoint**: User Story 1 fully functional — Admin can create, list, edit, toggle, and delete categories; deletion guard blocks categories with products; public menu reflects category visibility changes

---

## Phase 4: User Story 2 — Admin Manages Products (Priority: P1)

**Goal**: Admin can create products under a category with optional image, edit all fields, toggle availability, and delete products

**Independent Test**: Log in as admin → create "Grilled Salmon" under Mains at £18.50 → verify in list → upload image → verify image on detail page → mark unavailable → confirm gone from `/menu` → delete → confirm gone

### Implementation for User Story 2

- [X] T023 [P] [US2] Create `app/Http/Requests/Admin/StoreProductRequest.php` — rules: `category_id required exists:categories,id`, `name required string max:150`, `description nullable string max:2000`, `price required numeric min:0`, `preparation_time nullable integer min:1 max:300`, `image nullable image mimes:jpg,jpeg,png,webp max:2048`, `is_available boolean`
- [X] T024 [P] [US2] Create `app/Http/Requests/Admin/UpdateProductRequest.php` — same rules as Store; `is_available` must handle checkbox absence (treat missing as false)
- [X] T025 [US2] Create `app/Services/ProductService.php` — `create(array $data): Product` (slug via `Str::slug` with uniqueness suffix if collision, image store to `images/products/`), `update(Product $product, array $data): Product` (replace image, delete old via `Storage::disk('public')->delete()`), `delete(Product $product): void` (delete image if set, then delete model), `toggleAvailability(Product $product): Product`
- [X] T026 [US2] Create `app/Policies/ProductPolicy.php` — `update(User $user, Product $product): bool` and `delete(User $user, Product $product): bool` — both return `$user->hasRole('admin')`
- [X] T027 [US2] Create `app/Http/Controllers/Admin/ProductController.php` — `index()` passes `Product::with('category')->orderBy('name')->paginate(15)`; `create()` passes `categories = Category::active()->orderBy('name')->pluck('name', 'id')`; `store(StoreProductRequest $request)` delegates to `ProductService::create()`; `edit(Product $product)` returns edit view with categories list; `update(UpdateProductRequest $request, Product $product)` authorizes via `ProductPolicy@update`, delegates to `ProductService::update()`; `destroy(Product $product)` authorizes via `ProductPolicy@delete`, calls `ProductService::delete()`, redirects with `success` flash
- [X] T028 [P] [US2] Create `resources/views/admin/products/index.blade.php` — extends admin layout; table with: image thumbnail, Name, Category, Price, Available badge, Actions (Edit, Delete with confirm); pagination links; success/error flash display
- [X] T029 [P] [US2] Create `resources/views/admin/products/create.blade.php` — extends admin layout; `multipart/form-data` form; fields: category_id (select from `$categories`), name, description (textarea), price, preparation_time, image (file), is_available (checkbox); `@error` validation display; `old()` repopulation
- [X] T030 [US2] Create `resources/views/admin/products/edit.blade.php` — same as create but `@method('PUT')`, pre-fills all fields, shows current image thumbnail; handles `is_available` checkbox state
- [X] T031 [P] [US2] Create `database/seeders/ProductSeeder.php` — inserts 20 products (4 per category); at least 3 across all with `is_available = false`; at least 6 with no image (to exercise placeholder); uses `Product::create()` with `Str::slug()` for slug
- [X] T032 [US2] Register `ProductSeeder` in `database/seeders/DatabaseSeeder.php` after `CategorySeeder`; run `php artisan db:seed --class=ProductSeeder`

**Checkpoint**: User Story 2 fully functional — Admin can create/edit/delete products; image upload and storage working; availability toggle reflected on public menu; validation errors shown clearly

---

## Phase 5: User Story 3 — Customer Browses the Menu (Priority: P2)

**Goal**: Public `/menu` page shows all active categories with their available products; customers can filter by category and search by name/description using Alpine.js — no page reload

**Independent Test**: Visit `/menu` as a guest → verify seeded categories and available products display → click a category tab → verify only that category's products show → type a search term → verify matching products shown → type non-matching term → verify empty-state message

### Implementation for User Story 3

- [X] T033 [US3] Implement `MenuController@index` in `app/Http/Controllers/MenuController.php` — query wrapped in `Cache::remember('menu.index', 60, fn() => Category::active()->with(['products' => fn($q) => $q->available()->orderBy('name')])->orderBy('name')->get())`; pass `compact('categories')` to `menu/index`
- [X] T034 [US3] Create `resources/views/menu/index.blade.php` — extends app layout; Alpine.js `x-data` component on wrapper with `activeCategory` (string, default `'all'`) and `search` (string, default `''`); category filter tabs (All + one per category) that set `activeCategory`; product grid where each card has `x-show` binding on `activeCategory` match AND `search` match against name+description (case-insensitive); `<x-placeholder-image>` for products without image; empty-state message (`"No dishes found. Try a different search."`) shown when no card is visible; product cards link to `route('menu.show', $product)`

**Checkpoint**: User Story 3 fully functional — Public menu renders with full content, Alpine.js filter and search work without page reload, empty state shown when no results

---

## Phase 6: User Story 4 — Customer Views Product Details (Priority: P2)

**Goal**: Each product has a detail page at `/menu/{slug}` showing all attributes; unavailable products show a banner and hide "Add to Cart"; deleted slugs return a friendly 404

**Independent Test**: Click any product card → verify detail page shows name, description, price, prep time, category, image (or placeholder) → navigate to an unavailable product URL → verify "not available" banner and hidden action → navigate to `/menu/nonexistent-slug` → verify friendly 404

### Implementation for User Story 4

- [X] T035 [US4] Implement `MenuController@show` in `app/Http/Controllers/MenuController.php` — route model binding resolves `Product` by `slug` column (`firstOrFail()` triggers 404 on miss); eager-load `$product->load('category')`; pass `compact('product')` to `menu/show`
- [X] T036 [US4] Create `resources/views/menu/show.blade.php` — extends app layout; displays product name, `<x-placeholder-image>` or `<img src="{{ $product->image_url }}">`, description, price (formatted), preparation time (if set), category name (linked to `/menu`); if `!$product->is_available`: show yellow "Currently unavailable" banner and hide the "Add to Cart" button; "Add to Cart" button is a visual placeholder (`disabled` or `pointer-events-none`) — wired in Phase 4

**Checkpoint**: User Story 4 fully functional — All 4 user stories are independently working; complete Phase 2 is deliverable

---

## Phase 7: Polish & Cross-Cutting Concerns

**Purpose**: Error pages, navigation integration, and final validation pass

- [X] T037 [P] Create/update `resources/views/errors/404.blade.php` — extends app layout; friendly "Page Not Found" message with link back to `/menu`
- [X] T038 [P] Create/update `resources/views/errors/403.blade.php` — extends app layout; friendly "Access Denied" message with link back to home/dashboard
- [X] T039 Add Categories (`admin.categories.index`) and Products (`admin.products.index`) links to the admin sidebar or navigation partial (check `resources/views/layouts/` or `resources/views/partials/` for the admin nav component used in Phase 1)
- [X] T040 Add `/menu` navigation link (labeled "Menu" or "Our Menu") to the customer-facing layout navigation in `resources/views/layouts/app.blade.php` or equivalent nav partial from Phase 1
- [X] T041 Run the full quickstart.md validation walkthrough (`specs/002-menu-products/quickstart.md`) — verify all acceptance scenarios across all 4 user stories, edge cases, authorization matrix, and performance spot-check pass

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: No dependencies — start immediately
- **Foundational (Phase 2)**: Depends on Phase 1 completion — BLOCKS all user stories
- **User Stories (Phases 3–6)**: All depend on Phase 2 completion
  - US1 and US2 are both P1 — implement sequentially or in parallel if on a team
  - US3 and US4 are both P2 — depend on US1+US2 data (seeders) but not on their controllers
  - US4 shares `MenuController.php` with US3 — complete US3 first, then add `show()` method
- **Polish (Phase 7)**: Depends on all user stories complete

### User Story Dependencies

- **US1 (P1)**: Can start after Phase 2 — no dependencies on other stories
- **US2 (P1)**: Can start after Phase 2 — depends on US1 seeder (CategorySeeder) for category dropdown
- **US3 (P2)**: Can start after Phase 2 — depends on US1+US2 seeders for meaningful demo data; does NOT depend on US1/US2 controllers
- **US4 (P2)**: Starts after US3 (shares `MenuController.php`) — adds `show()` to same file

### Within Each User Story

- Form Requests [P] before Service (Service references request types in PHPDoc)
- Service before Controller (Controller depends on Service)
- Controller before Views (Views reference route names and model attributes)
- Seeder can be written in parallel with any implementation task

### Parallel Opportunities

- T002, T003, T004 can run alongside T001 in Phase 1
- T005 and T006 can run in parallel (different migration files)
- T008 and T009 (models) can run in parallel
- T010 and T011 (route definitions) can run in parallel
- T013 and T014 (Store/Update requests for US1) can run in parallel
- T018, T019, T021 can run in parallel (different view/seeder files) within US1
- T023 and T024 (Store/Update requests for US2) can run in parallel
- T028, T029, T031 can run in parallel within US2
- T037 and T038 (error pages) can run in parallel in Phase 7

---

## Parallel Example: User Story 1

```bash
# Write Form Requests in parallel (different files, no deps):
Task: "Create StoreCategoryRequest.php"    # T013
Task: "Create UpdateCategoryRequest.php"   # T014

# Then Service (depends on requests being clear):
Task: "Create CategoryService.php"         # T015
Task: "Create CategoryPolicy.php"          # T016 (parallel with T015)

# Then Controller (depends on service):
Task: "Create CategoryController.php"      # T017

# Views and Seeder can run in parallel once controller interface is known:
Task: "Create admin/categories/index.blade.php"   # T018
Task: "Create admin/categories/create.blade.php"  # T019
Task: "Create CategorySeeder.php"                 # T021
```

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Complete Phase 1: Setup
2. Complete Phase 2: Foundational (CRITICAL — blocks everything)
3. Complete Phase 3: User Story 1 (Admin Categories)
4. **STOP and VALIDATE**: Run `quickstart.md` Section 1 manually
5. Demo category management to stakeholder if needed

### Incremental Delivery

1. Setup + Foundational → database schema and models ready
2. US1 complete → Admin can manage categories → test independently
3. US2 complete → Admin can manage products → test independently
4. US3 complete → Public menu with filter/search → test independently
5. US4 complete → Product detail pages → run full quickstart.md
6. Polish → ship Phase 2

### Parallel Team Strategy

With two developers after Phase 2 is complete:
- **Developer A**: US1 (Categories) → US3 (Menu listing) → T037–T040 (Polish)
- **Developer B**: US2 (Products) → US4 (Product detail) → T041 (Validation)

---

## Notes

- No automated tests — manual verification via `specs/002-menu-products/quickstart.md`
- [P] = parallelisable (different files, no blocking dependency)
- [Story] label maps each task to a specific user story for independent delivery
- "Add to Cart" button in US4 is a **visual placeholder only** — wired in Phase 4
- Slug uniqueness suffix logic in `ProductService` handles collisions (e.g., `burgers-sandwiches-2`)
- `Cache::remember('menu.index', 60, ...)` in `MenuController@index` — invalidate cache in `CategoryService` and `ProductService` on any write operation using `Cache::forget('menu.index')`
- Image deletion in service layer prevents orphaned files in `storage/app/public/images/`
- Run `php artisan migrate:rollback --step=2` to verify rollback works (products first, then categories)
