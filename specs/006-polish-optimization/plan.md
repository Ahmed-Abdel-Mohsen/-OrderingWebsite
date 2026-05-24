# Implementation Plan: Polish & Optimization

**Branch**: `006-polish-optimization` | **Date**: 2026-05-25 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `specs/006-polish-optimization/spec.md`

---

## Summary

Implement Phase 6 of the restaurant ordering system: admin analytics dashboard and reporting, coupon lifecycle management, user role administration, order notifications (email + in-app), product reviews with moderation, and performance infrastructure (queued notifications + expanded caching).

Phases 1–5 established auth, menu, cart/checkout, order fulfilment, and basic coupon validation at checkout. Phase 6 extends this with:

- New `reviews` and `notifications` tables
- Five new services (`AnalyticsService`, `ReviewService`, `UserService`; extended `CouponService`; notification dispatch via events)
- Eight new controllers (Dashboard enhanced, Report, Coupon, User, Review admin/customer, Notification)
- Five queued notification classes + two domain events/listeners
- Cache invalidation observers for products, categories, and analytics
- ~20 Blade views/components including dashboard widgets, report pages, and notification bell

No automated tests (per spec assumption and Constitution v1.1.0). Manual verification via `quickstart.md`.

---

## Technical Context

**Language/Version**: PHP 8.3+ / Laravel 12

**Primary Dependencies**: Spatie Laravel Permission 6.x, Laravel Breeze, Eloquent ORM, Alpine.js 3.x, Tailwind CSS 3.x, Chart.js (CDN, report pages only)

**Storage**: MySQL — 2 new tables (`reviews`, `notifications`); no schema changes to existing entities

**Testing**: None (Constitution v1.1.0 — manual verification via `quickstart.md`)

**Target Platform**: XAMPP (local development), Linux/Apache (production)

**Project Type**: Web application — multi-role restaurant ordering system

**Performance Goals**:
- Admin dashboard loads in under 3 seconds with cached aggregates (SC-008)
- Order status changes complete in under 3 seconds regardless of queue state (SC-007)
- Menu pages served from cache with invalidation on admin menu changes
- Notification delivery queued — zero blocking on HTTP response (FR-019)

**Constraints**:
- Service layer mandatory — analytics, reviews, coupons, user roles in dedicated services (Principle II)
- All inputs validated via Form Request classes (Principle IV)
- Blade + Alpine.js only — Chart.js via CDN acceptable for report charts; no Inertia/React
- Notifications via Laravel Notification classes with `ShouldQueue` (Principle V)
- `Cache::remember()` for dashboard metrics and menu listings (Principle V)
- Database queue driver for development (Constitution Technology Stack)
- Real-time WebSocket push out of scope (Phase 7)
- CSV export out of scope
- No automated tests (user instruction)

**Scale/Scope**: 1 new entity, 1 Laravel notifications table, 3 new services, 2 extended services, 8 new controllers, 1 extended controller, 6 form requests, 3 new policies, 5 notification classes, 2 events, 2 listeners, 2 observers, ~20 Blade views/components, 2 seeder updates

---

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-checked post-design below.*

### Pre-Design Check

| Principle | Status | Notes |
|-----------|--------|-------|
| I. Laravel Conventions First | ✅ PASS | Resource controllers, Form Requests, Artisan-generated migrations/models |
| II. Service Layer Architecture | ✅ PASS | Analytics, Review, User, Coupon logic in services; controllers delegate |
| III. Role-Based Authorization | ✅ PASS | New policies for User, Coupon, Review; admin middleware on all admin routes |
| IV. Security & Validation First | ✅ PASS | Form Requests for all CRUD; review eligibility in service; last-admin guard |
| V. Performance by Default | ✅ PASS | Queued notifications; Cache::remember for analytics + menu; eager loading on lists |
| VI. Phased Implementation | ✅ PASS | Builds on Phases 1–5; no WebSocket/payment coupling |

**Complexity violations**: None.

### Post-Design Re-Check

| Principle | Status | Notes |
|-----------|--------|-------|
| I. Laravel Conventions First | ✅ PASS | Event/listener pattern for notifications; standard notifications table migration |
| II. Service Layer | ✅ PASS | OrderService dispatches events only; notification rules in listener |
| III. Role-Based Auth | ✅ PASS | UserPolicy guards role changes; review create restricted to customers |
| IV. Security | ✅ PASS | Review eligibility verified server-side; coupon codes normalised; XSS-safe Blade output |
| V. Performance | ✅ PASS | Analytics cached 5 min; menu cache 5 min with observer invalidation; paginated lists |
| VI. Phased Discipline | ✅ PASS | Extends existing Coupon/Order/Menu; no Phase 7 features |

---

## Project Structure

### Documentation (this feature)

```text
specs/006-polish-optimization/
├── plan.md                         ← this file
├── research.md                     ← Phase 0 output (9 decisions resolved)
├── data-model.md                   ← Phase 1 output (entity schemas + cache map)
├── quickstart.md                   ← Phase 1 output (manual verification steps)
├── contracts/
│   └── web-routes.md               ← Phase 1 output (route contracts + events)
└── tasks.md                        ← Phase 2 output (/speckit-tasks — not yet created)
```

### Source Code (repository root)

```text
app/
├── Events/
│   ├── OrderStatusChanged.php              ← NEW
│   └── OrderAssigned.php                   ← NEW
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   │   ├── DashboardController.php     ← MODIFY (inject AnalyticsService)
│   │   │   ├── ReportController.php        ← NEW
│   │   │   ├── CouponController.php        ← NEW
│   │   │   ├── UserController.php          ← NEW
│   │   │   └── ReviewController.php        ← NEW
│   │   ├── Customer/
│   │   │   └── ReviewController.php        ← NEW
│   │   ├── MenuController.php              ← MODIFY (reviews + rating cache)
│   │   └── NotificationController.php      ← NEW
│   └── Requests/
│       ├── Admin/
│       │   ├── StoreCouponRequest.php        ← NEW
│       │   ├── UpdateCouponRequest.php       ← NEW
│       │   └── UpdateUserRoleRequest.php     ← NEW
│       └── Customer/
│           └── StoreReviewRequest.php        ← NEW
├── Listeners/
│   ├── SendOrderStatusNotifications.php    ← NEW (ShouldQueue)
│   └── SendOrderAssignedNotification.php   ← NEW (ShouldQueue)
├── Models/
│   └── Review.php                          ← NEW
├── Notifications/
│   ├── OrderConfirmedNotification.php      ← NEW
│   ├── OrderOutForDeliveryNotification.php ← NEW
│   ├── OrderDeliveredNotification.php      ← NEW
│   ├── OrderAssignedNotification.php       ← NEW
│   └── NewKitchenOrderNotification.php     ← NEW
├── Observers/
│   ├── ProductObserver.php                 ← NEW (cache invalidation)
│   └── CategoryObserver.php                ← NEW (cache invalidation)
├── Policies/
│   ├── CouponPolicy.php                    ← NEW
│   ├── ReviewPolicy.php                    ← NEW
│   └── UserPolicy.php                      ← NEW
└── Services/
    ├── AnalyticsService.php                ← NEW
    ├── ReviewService.php                   ← NEW
    ├── UserService.php                     ← NEW
    ├── CouponService.php                   ← MODIFY (create, update, deactivate)
    └── OrderService.php                    ← MODIFY (dispatch events after transitions)

database/
├── migrations/
│   ├── xxxx_create_reviews_table.php       ← NEW
│   └── xxxx_create_notifications_table.php ← NEW (artisan notifications:table)
└── seeders/
    └── ReviewSeeder.php                    ← MODIFY (sample reviews)

resources/views/
├── admin/
│   ├── dashboard.blade.php                 ← MODIFY (metric widgets + date filter)
│   ├── coupons/                            ← NEW (index, create, edit)
│   ├── users/                              ← NEW (index, show)
│   ├── reviews/                            ← NEW (index)
│   └── reports/                            ← NEW (revenue, orders, customers, products)
├── customer/
│   └── orders/
│       └── show.blade.php                  ← MODIFY (review form for delivered orders)
├── menu/
│   └── show.blade.php                      ← MODIFY (rating + review list)
├── notifications/
│   └── index.blade.php                     ← NEW
├── components/
│   ├── metric-card.blade.php               ← NEW
│   ├── star-rating.blade.php               ← NEW
│   └── notification-bell.blade.php         ← NEW
└── layouts/
    └── navigation.blade.php                ← MODIFY (admin links, notification bell)

routes/
└── web.php                                 ← MODIFY (admin + customer + notification routes)

bootstrap/
└── providers/AppServiceProvider.php        ← MODIFY (register observers, events)
```

**Structure Decision**: Standard Laravel monolith. Follows existing conventions from Phases 1–5.

---

## Implementation Gaps (what must be built)

### Gap 1 — Database Migrations (2 migrations)

**Migration 1**: `create_reviews_table`
- Columns per `data-model.md`: user_id, product_id, rating, comment, is_visible, timestamps
- Unique: `(user_id, product_id)`
- Index: `product_id`, `is_visible`

**Migration 2**: `create_notifications_table`
- Generate via `php artisan notifications:table`
- Standard Laravel UUID primary key schema

Both include `down()` methods.

---

### Gap 2 — Models & Observers

**`Review`** (new):
- `$fillable`, casts, `belongsTo User`, `belongsTo Product`
- Scopes: `visible()`, `forProduct()`

**`Product`** (extend):
- Add `reviews()` HasMany, `visibleReviews()` scope

**`User`** (extend):
- Add `reviews()` HasMany

**Observers**:
- `ProductObserver`: on saved/deleted → `Cache::forget('menu.index')`, `Cache::forget("product.{$id}.rating")`
- `CategoryObserver`: on saved/deleted → `Cache::forget('menu.index')`

Register in `AppServiceProvider`.

---

### Gap 3 — Services

**`AnalyticsService`** (new):
- `getDashboardMetrics(?Carbon $from, ?Carbon $to): array`
- `getRevenueTrend(...)`, `getOrderTrend(...)`, `getCustomerInsights(...)`, `getProductPerformance(...)`
- All wrapped in `Cache::remember()` with 5–10 min TTL

**`ReviewService`** (new):
- `createOrUpdate(User $user, array $data): Review` — eligibility check + upsert
- `hide(Review $review): void`, `unhide(Review $review): void`
- `getAverageRating(int $productId): float`
- `invalidateRatingCache(int $productId): void`

**`UserService`** (new):
- `updateRole(User $user, string $role): User` — last-admin guard + `syncRoles()`

**`CouponService`** (extend):
- `create(array $data): Coupon`, `update(Coupon $coupon, array $data): Coupon`, `deactivate(Coupon $coupon): void`
- Normalise code to uppercase on save

**`OrderService`** (extend):
- After `transitionTo()` commit: `event(new OrderStatusChanged($order, $from, $to, $actor))`
- After `assignDelivery()`: `event(new OrderAssigned($order, $deliveryStaff))`

---

### Gap 4 — Events & Listeners

**Events**: `OrderStatusChanged`, `OrderAssigned`

**Listeners** (both implement `ShouldQueue`):
- `SendOrderStatusNotifications` — maps status to notification classes per `contracts/web-routes.md`
- `SendOrderAssignedNotification` — notifies delivery staff

Register in `AppServiceProvider` or `EventServiceProvider`.

---

### Gap 5 — Notification Classes (5 classes)

All implement `ShouldQueue`. Customer notifications use `['mail', 'database']`; staff notifications use `['database']`.

Each stores structured `data` JSON: title, message, order_id, url.

---

### Gap 6 — Policies (3 classes)

| Policy | Methods |
|--------|---------|
| `CouponPolicy` | viewAny, create, update, delete |
| `UserPolicy` | viewAny, view, updateRole |
| `ReviewPolicy` | viewAny, create, moderate |

Register in `AuthServiceProvider` (or auto-discovery).

---

### Gap 7 — Form Requests (4 classes)

Per `data-model.md` validation tables.

---

### Gap 8 — Controllers (8 new, 2 modified)

**`Admin\DashboardController`**: inject `AnalyticsService`, pass metrics + filters to view.

**`Admin\ReportController`**: four report actions with date range + chart data.

**`Admin\CouponController`**: full resource CRUD delegating to `CouponService`.

**`Admin\UserController`**: index (filtered), show, updateRole.

**`Admin\ReviewController`**: index, hide, unhide.

**`Customer\ReviewController`**: store only.

**`NotificationController`**: index, markAsRead, markAllAsRead (auth, all roles).

**`MenuController`**: extend show() with cached average rating + paginated visible reviews.

---

### Gap 9 — Blade Views (~20 files)

| View / Component | Description |
|------------------|-------------|
| `admin/dashboard` | 5 metric cards, top products table, date range filter form |
| `admin/reports/*` | 4 report pages with Chart.js trend chart + data table |
| `admin/coupons/*` | index, create, edit forms |
| `admin/users/*` | index with role filter, show with role change form |
| `admin/reviews/index` | moderation table with hide/show actions |
| `notifications/index` | paginated notification list with mark-read |
| `components/metric-card` | reusable stat widget |
| `components/star-rating` | display + input stars |
| `components/notification-bell` | unread count badge in nav |
| `menu/show` | average rating, review list |
| `customer/orders/show` | review form for delivered order items |

---

### Gap 10 — Route Registration

Add routes per `contracts/web-routes.md`:
- Admin: reports, coupons resource, users, reviews moderation
- Customer: POST reviews
- Shared: notifications (auth middleware, no role restriction)

---

### Gap 11 — Navigation Updates

- Admin: wire Users link to `admin.users.index`; add Coupons, Reports, Reviews links
- All roles: add `<x-notification-bell />` to navigation header

---

### Gap 12 — Seeders

**`ReviewSeeder`**: 5–10 sample reviews from customer user on demo products; mix of visible/hidden for moderation demo.

Ensure `DatabaseSeeder` calls `ReviewSeeder` after orders seeded.

---

### Gap 13 — Queue & Cache Configuration

- Document `php artisan queue:work` requirement in quickstart (already done)
- Verify `.env.example` has `QUEUE_CONNECTION=database` and `CACHE_STORE=database`
- Optional: add `analytics` cache tag support if using database/redis cache store

---

## Complexity Tracking

No constitution violations. No complexity justification required.
