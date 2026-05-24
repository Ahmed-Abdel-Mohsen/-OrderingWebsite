# Tasks: Polish & Optimization

**Input**: Design documents from `specs/006-polish-optimization/`

**Prerequisites**: plan.md ✅ spec.md ✅ research.md ✅ data-model.md ✅ contracts/web-routes.md ✅ quickstart.md ✅

**Tests**: No automated tests (Constitution v1.1.0 — no test requirement; spec assumption). Manual verification via `quickstart.md`.

**Organization**: Tasks are grouped by user story to enable independent implementation and testing of each story.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies on incomplete tasks)
- **[Story]**: Which user story this task belongs to (US1–US7)

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Verify Phases 1–5 prerequisites before building Phase 6 features.

- [x] T001 Verify Phase 5 prerequisites exist — `app/Services/OrderService.php` (`transitionTo`, role-specific methods), `app/Models/Coupon.php`, `app/Services/CouponService.php` (`validate`, `calculateDiscount`), `app/Http/Controllers/Admin/DashboardController.php` (stub), customer checkout coupon routes in `routes/web.php`, and `database/migrations/0001_01_01_000002_create_jobs_table.php` for queue support

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Migrations, Review model, cache invalidation observers, and shared Blade components. Must be complete before any user story begins.

**⚠️ CRITICAL**: No user story work can begin until this phase is complete.

### Migrations

- [x] T002 Create migration `database/migrations/2026_05_25_100009_create_reviews_table.php` — `user_id` (FK→users cascade), `product_id` (FK→products cascade), `rating` unsignedTinyInteger, `comment` text nullable, `is_visible` boolean default true, timestamps; unique `(user_id, product_id)`; indexes on `product_id` and `is_visible`; include `down()`
- [x] T003 [P] Generate and create migration for notifications table via `php artisan notifications:table` — standard Laravel UUID schema; include `down()`

### Models

- [x] T004 Create `app/Models/Review.php` via `php artisan make:model Review` — `$fillable = ['user_id','product_id','rating','comment','is_visible']`; casts for `is_visible` boolean; `belongsTo User`; `belongsTo Product`; scopes `scopeVisible`, `scopeForProduct` per `specs/006-polish-optimization/data-model.md`
- [x] T005 [P] Extend `app/Models/Product.php` — add `reviews()` hasMany and `visibleReviews()` hasMany scoped to `is_visible = true`
- [x] T006 [P] Extend `app/Models/User.php` — add `reviews()` hasMany

### Cache Observers

- [x] T007 Create `app/Observers/ProductObserver.php` — on saved/deleted call `Cache::forget('menu.index')` and `Cache::forget("product.{$product->id}.rating")`
- [x] T008 [P] Create `app/Observers/CategoryObserver.php` — on saved/deleted call `Cache::forget('menu.index')`
- [x] T009 Register `ProductObserver` and `CategoryObserver` on respective models in `app/Providers/AppServiceProvider.php` boot method

### Shared Blade Components

- [x] T010 [P] Create `resources/views/components/metric-card.blade.php` — accept `$label`, `$value`, optional `$icon` props; Tailwind stat card layout for dashboard widgets
- [x] T011 [P] Create `resources/views/components/star-rating.blade.php` — accept `$rating` (float/int) and optional `$interactive` boolean; render 1–5 stars for display or form input

### Migration Run

- [x] T012 Run `php artisan migrate` and verify `reviews` and `notifications` tables exist

**Checkpoint**: `Review` model creatable via tinker; observers registered; shared components render in isolation.

---

## Phase 3: User Story 1 — Admin Views Business Analytics (Priority: P1) 🎯 MVP

**Goal**: Admin dashboard displays daily sales, monthly revenue, active orders count, top-selling products, and customer count with optional date range filter.

**Independent Test**: Log in as admin, visit `/admin`, verify all five metric widgets render with plausible data from seeded orders. Apply date range filter and confirm metrics update.

### Implementation

- [x] T013 [US1] Create `app/Services/AnalyticsService.php` — implement `getDashboardMetrics(?Carbon $from, ?Carbon $to): array` returning dailySales, monthlyRevenue, activeOrders, customerCount, topProducts; wrap in `Cache::remember()` with 5-minute TTL and cache key including date range; exclude cancelled orders from revenue; active orders = not delivered/cancelled per `specs/006-polish-optimization/research.md` Decision 3
- [x] T014 [US1] Modify `app/Http/Controllers/Admin/DashboardController.php` — inject `AnalyticsService`; parse optional `from`/`to` query params; pass `$metrics` and `$filters` to view
- [x] T015 [US1] Replace `resources/views/admin/dashboard.blade.php` — date range filter form; five `<x-metric-card>` widgets; top-selling products table (name + quantity sold); empty state when no data in range

**Checkpoint**: Admin dashboard loads within 3 seconds with cached metrics. All five widgets visible.

---

## Phase 4: User Story 2 — Admin Accesses Reports (Priority: P2)

**Goal**: Admin can view revenue trends, order volume trends, customer insights, and product performance reports with date range filters and Chart.js visualisations.

**Independent Test**: Log in as admin, visit each of the four report URLs, apply a date filter, verify chart and table data update.

### Implementation

- [x] T016 [US2] Extend `app/Services/AnalyticsService.php` — add `getRevenueTrend($from, $to, $groupBy)`, `getOrderTrend(...)`, `getCustomerInsights($from, $to)`, `getProductPerformance($from, $to)` with 10-minute cache TTL per `specs/006-polish-optimization/data-model.md`
- [x] T017 [US2] Create `app/Http/Controllers/Admin/ReportController.php` via `php artisan make:controller Admin/ReportController` — inject `AnalyticsService`; actions: `revenue`, `orders`, `customers`, `products`; each parses `from`/`to`/`group_by` params; passes chart JSON + table rows to views
- [x] T018 [P] [US2] Create report views in `resources/views/admin/reports/` — `revenue.blade.php`, `orders.blade.php`, `customers.blade.php`, `products.blade.php`; each includes date filter form, Chart.js bar/line chart via CDN, sortable data table, shared report layout partial
- [x] T019 [US2] Register admin report routes in `routes/web.php` inside existing `role:admin` group — prefix `admin/reports`; names `admin.reports.revenue`, `.orders`, `.customers`, `.products` per `specs/006-polish-optimization/contracts/web-routes.md`
- [x] T020 [US2] Update `resources/views/layouts/navigation.blade.php` — add admin **Reports** nav link pointing to `route('admin.reports.revenue')`

**Checkpoint**: All four report pages load with chart + table. Date filter changes displayed data.

---

## Phase 5: User Story 3 — Admin Manages Coupons (Priority: P3)

**Goal**: Admin can create, edit, deactivate, and delete coupons; checkout validation uses admin-managed rules.

**Independent Test**: Log in as admin, create coupon `SAVE10`, apply at checkout as customer. Deactivate coupon and verify rejection at checkout.

### Implementation

- [x] T021 [P] [US3] Create `app/Policies/CouponPolicy.php` via `php artisan make:policy CouponPolicy --model=Coupon` — admin-only `viewAny`, `create`, `update`, `delete`
- [x] T022 [P] [US3] Create `app/Http/Requests/Admin/StoreCouponRequest.php` — rules per `specs/006-polish-optimization/data-model.md`: code unique, discount_type in percentage/fixed, value min 0.01 max 100 when percentage, optional expires_at/usage_limit/is_active
- [x] T023 [P] [US3] Create `app/Http/Requests/Admin/UpdateCouponRequest.php` — same as store with unique code ignoring current coupon
- [x] T024 [US3] Extend `app/Services/CouponService.php` — add `create(array $data): Coupon`, `update(Coupon $coupon, array $data): Coupon`, `deactivate(Coupon $coupon): void`; normalise code to uppercase trimmed on save
- [x] T025 [US3] Create `app/Http/Controllers/Admin/CouponController.php` via `php artisan make:controller Admin/CouponController --resource` — inject `CouponService`; standard resource CRUD with `$this->authorize()` calls; flash keys `coupon.created`, `coupon.updated`, `coupon.deleted`
- [x] T026 [P] [US3] Create coupon views in `resources/views/admin/coupons/` — `index.blade.php` (table: code, type, value, expiry, times_used, is_active, actions), `create.blade.php`, `edit.blade.php` with shared form partial
- [x] T027 [US3] Register `Route::resource('coupons', CouponController::class)->except(['show'])` in `routes/web.php` inside admin group; names `admin.coupons.*`
- [x] T028 [US3] Update `resources/views/layouts/navigation.blade.php` — add admin **Coupons** nav link to `route('admin.coupons.index')`

**Checkpoint**: Full coupon CRUD works. New coupon accepted at checkout; deactivated coupon rejected.

---

## Phase 6: User Story 4 — Admin Manages Users (Priority: P4)

**Goal**: Admin can list/filter users by role and change user roles with last-admin protection.

**Independent Test**: Log in as admin, visit `/admin/users`, filter by role, change a customer's role to delivery. Attempt to demote the only admin — system rejects.

### Implementation

- [x] T029 [P] [US4] Create `app/Policies/UserPolicy.php` via `php artisan make:policy UserPolicy --model=User` — admin-only `viewAny`, `view`, `updateRole`
- [x] T030 [US4] Create `app/Services/UserService.php` — implement `updateRole(User $user, string $role): User` using `$user->syncRoles([$role])`; throw validation exception if demoting last admin (`User::role('admin')->count() <= 1`) per FR-015
- [x] T031 [P] [US4] Create `app/Http/Requests/Admin/UpdateUserRoleRequest.php` — rule: `role` required in:customer,admin,kitchen,delivery
- [x] T032 [US4] Create `app/Http/Controllers/Admin/UserController.php` via `php artisan make:controller Admin/UserController` — inject `UserService`; `index`: paginate(15) with optional role filter via Spatie; `show`: user profile + order count; `updateRole`: authorize, validate, call service; flash `user.role_updated` or `user.last_admin`
- [x] T033 [P] [US4] Create user views in `resources/views/admin/users/` — `index.blade.php` (role filter dropdown, paginated table: name, email, role, registered date), `show.blade.php` (profile info, role change form)
- [x] T034 [US4] Register admin user routes in `routes/web.php` — `GET admin/users`, `GET admin/users/{user}`, `PATCH admin/users/{user}/role` per contracts
- [x] T035 [US4] Update `resources/views/layouts/navigation.blade.php` — change admin **Users** link from `#` to `route('admin.users.index')`

**Checkpoint**: User list with role filter works. Role change takes effect on next login. Last admin protected.

---

## Phase 7: User Story 5 — Customers and Staff Receive Order Notifications (Priority: P5)

**Goal**: Email and in-app notifications sent asynchronously on key order status changes and delivery assignment.

**Independent Test**: Start `php artisan queue:work`, confirm an order as admin, verify customer receives in-app notification and email (log driver). Kitchen staff receive new-order notification.

### Implementation

- [x] T036 [P] [US5] Create `app/Events/OrderStatusChanged.php` — carries `Order $order`, `OrderStatus $from`, `OrderStatus $to`, `User $actor`
- [x] T037 [P] [US5] Create `app/Events/OrderAssigned.php` — carries `Order $order`, `User $deliveryStaff`
- [x] T038 [P] [US5] Create notification classes in `app/Notifications/` — `OrderConfirmedNotification`, `OrderOutForDeliveryNotification`, `OrderDeliveredNotification` (channels: mail + database); `OrderAssignedNotification`, `NewKitchenOrderNotification` (channel: database); all implement `ShouldQueue`; `toArray()` returns title, message, order_id, url per `specs/006-polish-optimization/data-model.md`
- [x] T039 [US5] Create `app/Listeners/SendOrderStatusNotifications.php` — implements `ShouldQueue`; maps `to` status to notification classes: confirmed → customer + all kitchen staff; out_for_delivery → customer; delivered → customer; clears analytics cache keys on delivered
- [x] T040 [P] [US5] Create `app/Listeners/SendOrderAssignedNotification.php` — implements `ShouldQueue`; sends `OrderAssignedNotification` to delivery staff
- [x] T041 [US5] Register events and listeners in `app/Providers/AppServiceProvider.php` — `OrderStatusChanged` → `SendOrderStatusNotifications`; `OrderAssigned` → `SendOrderAssignedNotification`
- [x] T042 [US5] Extend `app/Services/OrderService.php` — dispatch `OrderStatusChanged` after `transitionTo()` transaction commits; dispatch `OrderAssigned` after `assignDelivery()` update
- [x] T043 [US5] Create `app/Http/Controllers/NotificationController.php` — `index`: paginate `$request->user()->notifications()`; `markAsRead($id)`: mark single notification; `markAllAsRead`: mark all unread
- [x] T044 [P] [US5] Create `resources/views/notifications/index.blade.php` — paginated notification list with title, message, timestamp, read/unread state, mark-read action, mark-all-read button
- [x] T045 [P] [US5] Create `resources/views/components/notification-bell.blade.php` — show unread count badge linking to `route('notifications.index')`; visible for all authenticated roles
- [x] T046 [US5] Register notification routes in `routes/web.php` inside `auth` + `verified` middleware (no role restriction) — `GET /notifications`, `PATCH /notifications/{id}/read`, `POST /notifications/read-all` per contracts
- [x] T047 [US5] Update `resources/views/layouts/navigation.blade.php` — include `<x-notification-bell />` in header for all authenticated users

**Checkpoint**: Order confirm triggers queued customer email + in-app notification. Kitchen receives in-app alert. Status change completes before notification sends. Failed notifications logged in `failed_jobs` without blocking workflow.

---

## Phase 8: User Story 6 — Customers Leave Product Reviews (Priority: P6)

**Goal**: Customers review products from delivered orders; product pages show ratings; admins moderate reviews.

**Independent Test**: Log in as customer with a delivered order, submit a 4-star review, verify it appears on product page. Admin hides review — it disappears from public view.

### Implementation

- [x] T048 [P] [US6] Create `app/Policies/ReviewPolicy.php` via `php artisan make:policy ReviewPolicy --model=Review` — `viewAny`/`moderate` admin-only; `create` customer-only
- [x] T049 [US6] Create `app/Services/ReviewService.php` — `createOrUpdate(User, array)`: verify delivered-order eligibility, upsert on unique (user_id, product_id); `hide`/`unhide`; `getAverageRating(int $productId)` with `Cache::remember("product.{$id}.rating", 300, ...)`; `invalidateRatingCache(int $productId)`
- [x] T050 [P] [US6] Create `app/Http/Requests/Customer/StoreReviewRequest.php` — rules: product_id required exists, rating required integer 1–5, comment nullable max:1000
- [x] T051 [US6] Create `app/Http/Controllers/Customer/ReviewController.php` — `store`: authorize, validate, call `ReviewService::createOrUpdate`; flash `review.submitted` or `review.ineligible`
- [x] T052 [US6] Create `app/Http/Controllers/Admin/ReviewController.php` — `index`: paginated all reviews with user + product; `hide`/`unhide`: authorize moderate, call service; flash `review.hidden`/`review.restored`
- [x] T053 [P] [US6] Create `resources/views/admin/reviews/index.blade.php` — moderation table (user, product, rating, comment snippet, visibility, hide/unhide actions)
- [x] T054 [US6] Modify `resources/views/customer/orders/show.blade.php` — for delivered orders, show review form per order item (product select, `<x-star-rating interactive>`, comment textarea, POST to `customer.reviews.store`)
- [x] T055 [US6] Modify `app/Http/Controllers/MenuController.php` — in `show()`, load cached average rating via `ReviewService` and paginated visible reviews with user names
- [x] T056 [US6] Modify `resources/views/menu/show.blade.php` — display average `<x-star-rating>` and paginated review list (rating, comment, date, reviewer first name)
- [x] T057 [US6] Register review routes in `routes/web.php` — customer `POST customer/reviews`; admin `GET admin/reviews`, `PATCH admin/reviews/{review}/hide`, `PATCH admin/reviews/{review}/unhide` per contracts
- [x] T058 [US6] Update `resources/views/layouts/navigation.blade.php` — add admin **Reviews** nav link to `route('admin.reviews.index')`

**Checkpoint**: Eligible customers can submit reviews. Ineligible submissions rejected. Product page shows rating. Admin hide removes from public view.

---

## Phase 9: User Story 7 — System Performs Reliably Under Load (Priority: P7)

**Goal**: Background notification processing and expanded caching keep user-facing actions fast.

**Independent Test**: Confirm order — status updates immediately. Menu loads from cache; product edit invalidates cache. Dashboard uses cached aggregates.

### Implementation

- [x] T059 [US7] Modify `app/Http/Controllers/MenuController.php` — increase menu cache TTL from 60 to 300 seconds in `index()`; confirm `ProductObserver`/`CategoryObserver` invalidate `menu.index` on admin product/category changes
- [x] T060 [US7] Add analytics cache invalidation in `app/Listeners/SendOrderStatusNotifications.php` — on `delivered` status call `Cache::forget` for dashboard/report cache key patterns (or flush keys matching `analytics.*` prefix)
- [x] T061 [P] [US7] Verify `QUEUE_CONNECTION=database` and `CACHE_STORE=database` documented in `.env.example`; confirm `jobs` table migration present
- [x] T062 [US7] Verify all five notification classes in `app/Notifications/` implement `ShouldQueue` and that `php artisan queue:work` processes queued notifications without blocking HTTP responses

**Checkpoint**: Order status change returns in under 3 seconds. Menu cache invalidates on product update. Analytics cache refreshes after order delivered.

---

## Phase 10: Polish & Cross-Cutting Concerns

**Purpose**: Demo seed data, full navigation wiring, and end-to-end validation.

- [x] T063 [P] Implement `database/seeders/ReviewSeeder.php` — seed 5–10 reviews from demo customer on products from delivered orders; include 1–2 hidden reviews (`is_visible = false`) for moderation demo
- [x] T064 Wire `ReviewSeeder` in `database/seeders/DatabaseSeeder.php` after `OrderSeeder` (respect FK order)
- [x] T065 Run `php artisan migrate:fresh --seed` and verify all Phase 6 migrations + seeders complete without errors
- [x] T066 Execute all verification steps in `specs/006-polish-optimization/quickstart.md` (with `php artisan queue:work` running) and confirm all checklist items pass

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: No dependencies — start immediately
- **Foundational (Phase 2)**: Depends on Phase 1 — **BLOCKS all user stories**
- **US1 Dashboard (Phase 3)**: Depends on Phase 2 — **MVP**
- **US2 Reports (Phase 4)**: Depends on Phase 2; extends `AnalyticsService` from US1 (sequential after US1 or extend service in US1 with all methods upfront)
- **US3 Coupons (Phase 5)**: Depends on Phase 2 only — parallel with US1/US2
- **US4 Users (Phase 6)**: Depends on Phase 2 only — parallel with US1–US3
- **US5 Notifications (Phase 7)**: Depends on Phase 2; modifies `OrderService` from Phase 5 — parallel with US3/US4/US6
- **US6 Reviews (Phase 8)**: Depends on Phase 2 (Review model); benefits from delivered orders in seeder — parallel with US3–US5
- **US7 Performance (Phase 9)**: Depends on US1 (analytics cache), US5 (queue), US6 (menu/rating cache) — run after or alongside final stories
- **Polish (Phase 10)**: Depends on all user stories complete

### User Story Dependencies

| Story | Depends On | Can Start After |
|-------|-----------|----------------|
| US1 — Dashboard Analytics | Phase 2 | Foundational checkpoint |
| US2 — Reports | Phase 2, US1 AnalyticsService | US1 T013 or parallel if service built with all methods in one task |
| US3 — Coupons | Phase 2 | Foundational checkpoint (parallel) |
| US4 — Users | Phase 2 | Foundational checkpoint (parallel) |
| US5 — Notifications | Phase 2, existing OrderService | Foundational checkpoint (parallel) |
| US6 — Reviews | Phase 2 | Foundational checkpoint (parallel) |
| US7 — Performance | US1, US5, US6 | After cache/queue touchpoints exist |

### Within Each User Story

- Policies and Form Requests (marked [P]) before controllers
- Services before controllers that inject them
- Controllers before views
- Route registration after controllers exist

### Parallel Opportunities

- T003 parallel with T002
- T005, T006 parallel after T004
- T007, T008 parallel; T010, T011 parallel anytime in Phase 2
- **US3, US4, US5, US6 can proceed in parallel after Phase 2** (different domains/files)
- T038 (5 notification classes) all parallel within US5
- T053, T044, T045 parallel within their stories after controllers exist

---

## Parallel Example: User Story 3 (Coupons)

```bash
# After Phase 2 completes, launch in parallel:
Task: "T021 Create CouponPolicy in app/Policies/CouponPolicy.php"
Task: "T022 Create StoreCouponRequest in app/Http/Requests/Admin/"
Task: "T023 Create UpdateCouponRequest in app/Http/Requests/Admin/"
Task: "T026 Create coupon views in resources/views/admin/coupons/"

# Then T024 extend CouponService — depends on model only
# Then T025 CouponController — depends on service + requests + policy
# Then T027 route registration
```

## Parallel Example: Cross-Story After Foundational

```bash
# After Phase 2 checkpoint, different developers can work simultaneously:
Developer A: Phase 3–4 (US1 + US2 Analytics)  — T013–T020
Developer B: Phase 5 (US3 Coupons)             — T021–T028
Developer C: Phase 6 (US4 Users)               — T029–T035
Developer D: Phase 7 (US5 Notifications)     — T036–T047
Developer E: Phase 8 (US6 Reviews)             — T048–T058
```

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Complete Phase 1: Setup (T001)
2. Complete Phase 2: Foundational (T002–T012) — run `php artisan migrate`
3. Complete Phase 3: US1 Dashboard (T013–T015)
4. **STOP and VALIDATE**: Admin dashboard shows all five widgets with seeded order data
5. Demo-ready: admin business overview operational

### Incremental Delivery

1. Phase 1 + Phase 2 → Review entity and shared infrastructure ready
2. Phase 3 (US1) → admin dashboard → operational visibility
3. Phase 4 (US2) → detailed reports → business insights
4. Phase 5 (US3) → coupon CRUD → marketing control
5. Phase 6 (US4) → user management → staff onboarding
6. Phase 7 (US5) → notifications → proactive order updates
7. Phase 8 (US6) → reviews → customer trust and product feedback
8. Phase 9 (US7) → caching + queue hardening → performance reliability
9. Phase 10 → seeder, quickstart validation

### Total Task Count: 66 tasks

| Phase | Tasks | Count |
|-------|-------|-------|
| Phase 1: Setup | T001 | 1 |
| Phase 2: Foundational | T002–T012 | 11 |
| Phase 3: US1 Dashboard | T013–T015 | 3 |
| Phase 4: US2 Reports | T016–T020 | 5 |
| Phase 5: US3 Coupons | T021–T028 | 8 |
| Phase 6: US4 Users | T029–T035 | 7 |
| Phase 7: US5 Notifications | T036–T047 | 12 |
| Phase 8: US6 Reviews | T048–T058 | 11 |
| Phase 9: US7 Performance | T059–T062 | 4 |
| Phase 10: Polish | T063–T066 | 4 |

---

## Notes

- [P] tasks = different files, no incomplete task dependencies — safe to parallelise
- [Story] label maps every user story task for traceability
- No automated tests — manual verification via `specs/006-polish-optimization/quickstart.md`
- All notification delivery MUST be queued (`ShouldQueue`) — never send mail synchronously in controllers
- All analytics aggregations MUST use `Cache::remember()` — never unbounded aggregation on every request
- Review eligibility MUST be verified in `ReviewService` — never trust client-side product selection alone
- Keep `php artisan queue:work` running during notification testing
- Commit after each phase checkpoint before proceeding to the next
