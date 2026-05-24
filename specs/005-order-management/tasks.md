# Tasks: Order Management

**Input**: Design documents from `specs/005-order-management/`

**Prerequisites**: plan.md ✅ spec.md ✅ research.md ✅ data-model.md ✅ contracts/web-routes.md ✅ quickstart.md ✅

**Tests**: No automated tests (Constitution v1.1.0 — no test requirement; spec assumption). Manual verification via `quickstart.md`.

**Organization**: Tasks are grouped by user story to enable independent implementation and testing of each story.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies on incomplete tasks)
- **[Story]**: Which user story this task belongs to (US1–US4)

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Verify Phase 4 prerequisites before building the fulfilment workflow.

- [x] T001 Verify Phase 4 prerequisites exist — `app/Enums/OrderStatus.php`, `app/Models/Order.php`, `app/Services/OrderService.php` (`createFromCart`), `app/Policies/OrderPolicy.php`, customer order routes in `routes/web.php`, and stub kitchen/delivery dashboards

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Migrations, status transition engine, extended policy, and shared UI components. Must be complete before any user story begins.

**⚠️ CRITICAL**: No user story work can begin until this phase is complete.

### Migrations

- [x] T002 Create migration `database/migrations/2026_05_25_100007_create_order_status_histories_table.php` — `id`, `order_id` (FK→orders cascade), `from_status` string(30) nullable, `to_status` string(30), `changed_by` (FK→users restrict), `note` text nullable, `created_at` timestamp only (no `updated_at`); index on `(order_id, created_at)`; include `down()`
- [x] T003 [P] Create migration `database/migrations/2026_05_25_100008_add_delivery_user_id_to_orders_table.php` — add nullable `delivery_user_id` FK→users (`nullOnDelete`); composite index on `(delivery_user_id, status)`; include `down()`

### Models & Exception

- [x] T004 Create `app/Models/OrderStatusHistory.php` via `php artisan make:model OrderStatusHistory` — `$fillable = ['order_id','from_status','to_status','changed_by','note']`; disable `updated_at` (`const UPDATED_AT = null`); `belongsTo Order`; `belongsTo User as changedBy()`
- [x] T005 Extend `app/Models/Order.php` — add `delivery_user_id` to `$fillable`; add `deliveryUser()` belongsTo; add `statusHistories()` hasMany ordered by `created_at`; add scopes: `scopeStatus`, `scopeDateRange`, `scopeKitchenQueue`, `scopeDeliveryActive`, `scopeDeliveredBy` per `specs/005-order-management/data-model.md`
- [x] T006 [P] Create `app/Exceptions/InvalidOrderTransitionException.php` — extends `\RuntimeException`; constructor accepts order, from/to status, and reason string for flash display

### Service & Policy

- [x] T007 Extend `app/Services/OrderService.php` — add private `$allowedTransitions` map per `specs/005-order-management/research.md` Decision 1; implement `transitionTo(Order, OrderStatus, User, ?string $note): Order` inside `DB::transaction` (validate transition + role, update status, insert history row); add convenience methods: `confirm`, `cancel`, `assignDelivery`, `markPreparing`, `markReadyForDelivery`, `markOutForDelivery`, `markDelivered`; extend `createFromCart()` to insert initial history row (`from_status=null`, `to_status=pending`, `changed_by=$user`)
- [x] T008 Extend `app/Policies/OrderPolicy.php` — add methods per `specs/005-order-management/contracts/web-routes.md`: `viewAny` (admin), extend `view` (admin all / customer own / kitchen queue statuses / delivery assigned only), `confirm`, `cancel` (reject out_for_delivery and delivered), `assignDelivery`, `advanceStatus` (kitchen and delivery transitions with assignment check)

### Shared Blade Components

- [x] T009 [P] Create `resources/views/components/order-status-badge.blade.php` — accept `$status` prop (OrderStatus enum or string); render coloured pill using colour map from `specs/005-order-management/contracts/web-routes.md`
- [x] T010 [P] Create `resources/views/components/order-status-timeline.blade.php` — accept `$histories` collection; render vertical timeline with status label, formatted timestamp, actor name, and optional note (cancellation reason)

### Migration Run

- [x] T011 Run `php artisan migrate` and verify both Phase 5 migrations apply cleanly against existing Phase 4 schema

**Checkpoint**: `OrderService::transitionTo()` callable from tinker on a seeded pending order; `order_status_histories` table exists; `orders.delivery_user_id` column present.

---

## Phase 3: User Story 1 — Admin Manages Orders (Priority: P1) 🎯 MVP

**Goal**: Restaurant admin can list/filter all orders, view full details with timeline, confirm pending orders, cancel pre-delivery orders with a reason, and assign delivery staff to ready orders.

**Independent Test**: Log in as admin, visit `/admin/orders`, confirm a pending order, verify status changes to confirmed and timeline updates. Cancel a preparing order with a reason.

### Implementation

- [x] T012 [P] [US1] Create `app/Http/Requests/Admin/CancelOrderRequest.php` via `php artisan make:request Admin/CancelOrderRequest` — rules: `reason` required string min:3 max:500
- [x] T013 [P] [US1] Create `app/Http/Requests/Admin/AssignDeliveryRequest.php` via `php artisan make:request Admin/AssignDeliveryRequest` — rules: `delivery_user_id` required exists:users,id; custom validation rule ensuring user has `delivery` role
- [x] T014 [US1] Create `app/Http/Controllers/Admin/OrderController.php` via `php artisan make:controller Admin/OrderController` — inject `OrderService`; `index`: paginate(15) with optional `status`/`from`/`to` filters using Order scopes, eager-load `user` and `address`; `show`: eager-load `user`, `address`, `orderItems.product`, `coupon`, `statusHistories.changedBy`, `deliveryUser`; load delivery staff list (`User::role('delivery')`); `confirm`: authorize `OrderPolicy::confirm`, call `OrderService::confirm`, catch `InvalidOrderTransitionException`; `cancel`: authorize + `CancelOrderRequest`, call `OrderService::cancel`; `assignDelivery`: authorize + `AssignDeliveryRequest`, call `OrderService::assignDelivery`
- [x] T015 [P] [US1] Create `resources/views/admin/orders/index.blade.php` — filter form (status dropdown from `OrderStatus::cases()`, date from/to inputs); paginated table (order ID, customer name, status badge via `<x-order-status-badge>`, total, date); link to detail; empty state
- [x] T016 [US1] Create `resources/views/admin/orders/show.blade.php` — full order detail (items, address, customer contact, payment, notes); `<x-order-status-timeline>`; action forms: Confirm (if pending), Cancel with reason textarea (if cancellable), Assign Delivery dropdown + submit (if ready_for_delivery); flash message display for `order.confirmed`, `order.cancelled`, `order.delivery_assigned`, `order.invalid_transition`
- [x] T017 [US1] Register admin order routes in `routes/web.php` inside existing `role:admin` group — `GET admin/orders`, `GET admin/orders/{order}`, `POST admin/orders/{order}/confirm`, `POST admin/orders/{order}/cancel`, `POST admin/orders/{order}/assign-delivery` per `specs/005-order-management/contracts/web-routes.md`

**Checkpoint**: Admin can list, filter, confirm, cancel, and assign delivery. Unauthorized roles receive 403 on admin routes.

---

## Phase 4: User Story 2 — Kitchen Staff Prepares Orders (Priority: P2)

**Goal**: Kitchen staff see a queue of confirmed and preparing orders (oldest first), view item details, and advance orders through preparation.

**Independent Test**: Log in as kitchen staff, visit `/kitchen`, mark a confirmed order as preparing, then mark it ready for delivery. Cancelled orders must not appear after refresh.

### Implementation

- [x] T018 [US2] Modify `app/Http/Controllers/Kitchen/DashboardController.php` — load `Order::kitchenQueue()->with(['user','orderItems.product'])->get()`; pass `$orders` to view
- [x] T019 [US2] Create `app/Http/Controllers/Kitchen/OrderController.php` via `php artisan make:controller Kitchen/OrderController` — inject `OrderService`; `show`: authorize `OrderPolicy::view`, eager-load items + notes; `markPreparing`: authorize `advanceStatus`, call `OrderService::markPreparing`; `markReady`: authorize `advanceStatus`, call `OrderService::markReadyForDelivery`; catch `InvalidOrderTransitionException` → flash `order.invalid_transition`
- [x] T020 [US2] Replace `resources/views/kitchen/dashboard.blade.php` — order cards sorted oldest-first showing order ID, customer, status badge, item count, placed-at time; inline POST forms for "Start Preparing" (confirmed) and "Mark Ready for Delivery" (preparing); link to detail view; optional Alpine.js 30-second auto-refresh; empty queue state
- [x] T021 [P] [US2] Create `resources/views/kitchen/orders/show.blade.php` — item list (name, qty), customer notes, status badge, action buttons matching dashboard, back link
- [x] T022 [US2] Register kitchen order routes in `routes/web.php` inside existing `role:kitchen` group — prefix `/kitchen`; `GET orders/{order}`, `POST orders/{order}/preparing`, `POST orders/{order}/ready` per contracts

**Checkpoint**: Kitchen queue shows correct orders. Two-action flow from confirmed to ready_for_delivery works. Cancelled orders absent from queue.

---

## Phase 5: User Story 3 — Delivery Staff Completes Deliveries (Priority: P3)

**Goal**: Delivery staff see assigned active orders, view delivery details, mark out for delivery, mark delivered, and browse completed delivery history.

**Independent Test**: Log in as delivery staff, view assigned order on `/delivery`, mark out for delivery then delivered. Verify order appears in `/delivery/history`.

### Implementation

- [x] T023 [US3] Modify `app/Http/Controllers/Delivery/DashboardController.php` — load `Order::deliveryActive(auth()->id())->with(['address','user','orderItems.product'])->get()`; pass `$orders` to view
- [x] T024 [US3] Create `app/Http/Controllers/Delivery/OrderController.php` via `php artisan make:controller Delivery/OrderController` — inject `OrderService`; `show`: authorize `OrderPolicy::view`; `history`: paginate(15) `Order::deliveredBy(auth()->id())`; `markOutForDelivery`: authorize `advanceStatus`, call `OrderService::markOutForDelivery`; `markDelivered`: authorize `advanceStatus`, call `OrderService::markDelivered`
- [x] T025 [US3] Replace `resources/views/delivery/dashboard.blade.php` — assigned active orders with address snippet, customer phone, status badge, action buttons ("Out for Delivery" / "Mark Delivered"); link to detail; optional 30-second auto-refresh; empty state
- [x] T026 [P] [US3] Create `resources/views/delivery/orders/show.blade.php` — full delivery detail (address, phone, items summary, payment method for COD confirmation), action buttons, back link
- [x] T027 [P] [US3] Create `resources/views/delivery/history.blade.php` — paginated table of delivered orders (ID, customer, address city, delivered date, total); empty state
- [x] T028 [US3] Register delivery order routes in `routes/web.php` inside existing `role:delivery` group — `GET /delivery/history`, `GET /delivery/orders/{order}`, `POST /delivery/orders/{order}/out-for-delivery`, `POST /delivery/orders/{order}/delivered` per contracts

**Checkpoint**: Delivery staff see only assigned orders. Full pickup-to-delivered flow works in two actions. History page lists completed deliveries. Unassigned orders return 403.

---

## Phase 6: User Story 4 — Customer Tracks Order Status (Priority: P4)

**Goal**: Customer order detail page shows current status and a chronological status timeline. Order history list uses consistent status badges.

**Independent Test**: Log in as customer, open an order at `/customer/orders/{id}`, verify timeline shows all transitions with timestamps and actor names.

### Implementation

- [x] T029 [US4] Modify `app/Http/Controllers/Customer/OrderController.php` — in `show()`, add `statusHistories.changedBy` to eager load; in `index()`, ensure status badge data available (no N+1)
- [x] T030 [US4] Modify `resources/views/customer/orders/show.blade.php` — replace inline status badge with `<x-order-status-badge :status="$order->status" />`; add `<x-order-status-timeline :histories="$order->statusHistories" />` section below status header; show cancellation note if order is cancelled
- [x] T031 [P] [US4] Modify `resources/views/customer/orders/index.blade.php` — replace inline status display with `<x-order-status-badge>` component for consistent styling

**Checkpoint**: Customer timeline reflects all status changes including initial "pending" entry. Cancelled orders show cancellation in timeline.

---

## Phase 7: Polish & Cross-Cutting Concerns

**Purpose**: Navigation wiring, demo seed data, and end-to-end validation.

- [x] T032 [P] Update `resources/views/layouts/navigation.blade.php` — change admin Orders link from `#` to `route('admin.orders.index')`; add delivery "History" nav link to `route('delivery.history')`
- [x] T033 Update `database/seeders/OrderSeeder.php` — seed 7 demo orders (one per status) with `order_items` and matching `order_status_histories` rows reflecting each order's status path; assign delivery staff on ready/out_for_delivery/delivered orders per `specs/005-order-management/data-model.md`
- [x] T034 Wire `OrderSeeder` in `database/seeders/DatabaseSeeder.php` after address and product seeders (respect FK order)
- [x] T035 Run `php artisan migrate:fresh --seed` and verify Phase 5 migrations + seeder complete without errors
- [x] T036 Execute all verification steps in `specs/005-order-management/quickstart.md` and confirm all expected outcomes pass

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: No dependencies — start immediately
- **Foundational (Phase 2)**: Depends on Phase 1 — **BLOCKS all user stories**
- **US1 Admin (Phase 3)**: Depends on Phase 2
- **US2 Kitchen (Phase 4)**: Depends on Phase 2; full live flow needs US1 confirm action (seeded orders suffice for independent test)
- **US3 Delivery (Phase 5)**: Depends on Phase 2; full live flow needs US1 assign delivery (seeded orders suffice for independent test)
- **US4 Customer (Phase 6)**: Depends on Phase 2; enhanced timeline visible once any transitions exist (seeded or live)
- **Polish (Phase 7)**: Depends on all user stories complete

### User Story Dependencies

| Story | Depends On | Can Start After |
|-------|-----------|----------------|
| US1 — Admin | Phase 2 | Foundational checkpoint passed |
| US2 — Kitchen | Phase 2 | Foundational checkpoint passed (parallel with US1) |
| US3 — Delivery | Phase 2 | Foundational checkpoint passed (parallel with US1/US2) |
| US4 — Customer | Phase 2 | Foundational checkpoint passed (parallel with US1–US3) |

### Within Each User Story

- Form Requests (marked [P]) before controller
- Controller before views that depend on its data shape
- Route registration after controller exists

### Parallel Opportunities

- T003 can run in parallel with T002
- T006, T009, T010 can run in parallel after T004–T005 (or alongside T007)
- T012, T013, T015 can run in parallel before T014 (US1)
- T021, T026, T027 can run in parallel within their story after controller exists
- **US1, US2, US3, US4 can all proceed in parallel after Phase 2** (different controllers/views)

---

## Parallel Example: User Story 1

```bash
# After Phase 2 completes, launch in parallel:
Task: "T012 Create CancelOrderRequest in app/Http/Requests/Admin/"
Task: "T013 Create AssignDeliveryRequest in app/Http/Requests/Admin/"
Task: "T015 Create admin/orders/index.blade.php"

# Then T014 Admin OrderController — depends on Form Requests + OrderService
# Then T016 admin/orders/show — depends on controller data shape
# Then T017 route registration
```

## Parallel Example: Cross-Story After Foundational

```bash
# After Phase 2 checkpoint, different developers can work simultaneously:
Developer A: Phase 3 (US1 Admin)     — T012–T017
Developer B: Phase 4 (US2 Kitchen)   — T018–T022
Developer C: Phase 5 (US3 Delivery)  — T023–T028
Developer D: Phase 6 (US4 Customer)  — T029–T031
```

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Complete Phase 1: Setup (T001)
2. Complete Phase 2: Foundational (T002–T011) — run `php artisan migrate`
3. Complete Phase 3: US1 Admin (T012–T017)
4. **STOP and VALIDATE**: Admin can confirm and cancel orders; timeline records transitions
5. Demo-ready: admin order management operational

### Incremental Delivery

1. Phase 1 + Phase 2 → status engine and history tracking ready
2. Phase 3 (US1) → admin control centre → orders can be confirmed and routed
3. Phase 4 (US2) → kitchen queue → preparation workflow live
4. Phase 5 (US3) → delivery panel → full fulfilment loop complete
5. Phase 6 (US4) → customer timeline → customer-facing tracking polished
6. Phase 7 → navigation, seeder, quickstart validation

### Total Task Count: 36 tasks

| Phase | Tasks | Count |
|-------|-------|-------|
| Phase 1: Setup | T001 | 1 |
| Phase 2: Foundational | T002–T011 | 10 |
| Phase 3: US1 Admin | T012–T017 | 6 |
| Phase 4: US2 Kitchen | T018–T022 | 5 |
| Phase 5: US3 Delivery | T023–T028 | 6 |
| Phase 6: US4 Customer | T029–T031 | 3 |
| Phase 7: Polish | T032–T036 | 5 |

---

## Notes

- [P] tasks = different files, no incomplete task dependencies — safe to parallelise
- [Story] label maps every user story task for traceability
- No automated tests — manual verification via `specs/005-order-management/quickstart.md`
- All status changes MUST go through `OrderService::transitionTo()` — never update `orders.status` directly in controllers
- Cancellation reason stored on `order_status_histories.note` for the cancelled transition row
- `assignDelivery()` sets `delivery_user_id` without changing order status
- Commit after each phase checkpoint before proceeding to the next
