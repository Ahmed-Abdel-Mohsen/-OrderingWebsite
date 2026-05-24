# Research: Polish & Optimization

**Feature**: `006-polish-optimization` | **Phase**: 0 | **Date**: 2026-05-25

---

## Research Questions

Phase 6 adds six workstreams on top of Phases 1–5: admin analytics, reporting, coupon CRUD, user role management, order notifications, product reviews, and performance infrastructure (queues + caching). The items below were validated against the spec, constitution, and existing codebase.

---

### Decision 1 — Notification Architecture

**Question**: How should email and in-app notifications be triggered and delivered without blocking order status changes?

**Decision**: Dispatch a domain event `OrderStatusChanged` from `OrderService::transitionTo()` and `OrderService::assignDelivery()` after the DB transaction commits. Register a queued listener `SendOrderStatusNotifications` that sends role-appropriate Laravel Notification classes via `mail` and `database` channels. All notification classes implement `ShouldQueue`.

**Notification classes** (new under `app/Notifications/`):

| Class | Recipient | Channels | Trigger |
|-------|-----------|----------|---------|
| `OrderConfirmedNotification` | Customer | mail, database | status → confirmed |
| `OrderOutForDeliveryNotification` | Customer | mail, database | status → out_for_delivery |
| `OrderDeliveredNotification` | Customer | mail, database | status → delivered |
| `OrderAssignedNotification` | Delivery staff | database | assignDelivery() |
| `NewKitchenOrderNotification` | All kitchen staff | database | status → confirmed |

**Rationale**:
- Constitution Principle V requires queued jobs for email dispatch.
- FR-019/FR-020: status change succeeds even if notification fails — queued notifications retry independently; failures logged via Laravel's failed_jobs table.
- Event/listener pattern keeps `OrderService` focused on transitions; notification rules live in one listener.
- User model already uses `Notifiable` trait.

**Alternatives considered**:
- Direct `$user->notify()` calls inside `OrderService`: couples fulfilment logic to notification delivery.
- Custom `notifications` table with manual inserts: duplicates Laravel's built-in database notification channel.
- Real-time WebSocket push: out of scope (Phase 7).

---

### Decision 2 — In-App Notification Storage

**Question**: Where should in-app notifications be stored and how should users browse them?

**Decision**: Use Laravel's database notification channel with the standard `notifications` table migration (`php artisan notifications:table`). Add a shared `NotificationController` (auth-only, all roles) exposing index + mark-as-read actions. Add a `<x-notification-bell>` Blade component in the navigation dropdown showing unread count.

**Rationale**:
- Built-in `DatabaseNotification` model provides `read_at`, polymorphic notifiable, and `markAsRead()` out of the box.
- FR-018 satisfied with paginated list at `/notifications`.
- No custom schema needed beyond the Laravel migration.

**Alternatives considered**:
- Dedicated `user_notifications` table: unnecessary duplication of Laravel conventions.
- Session-only flash toasts: not persistent; fails FR-018.

---

### Decision 3 — Analytics Aggregation & Caching

**Question**: How should dashboard widgets and report pages compute metrics without N+1 queries or slow page loads?

**Decision**: Create `AnalyticsService` with methods for each metric group. Wrap expensive aggregations in `Cache::remember()` with TTL of 5 minutes for dashboard widgets and 10 minutes for report pages. Cache keys include date-range parameters (e.g., `analytics.dashboard.{from}.{to}`). Invalidate analytics cache keys when an order reaches `delivered` status via an `OrderObserver` or event listener.

**Key queries** (via Eloquent/DB with bound parameters):

| Metric | Query approach |
|--------|----------------|
| Daily sales | `SUM(total)` on orders where `DATE(created_at) = today` and status not cancelled |
| Monthly revenue | `SUM(total)` where month/year match current and status not cancelled |
| Active orders | `COUNT(*)` where status NOT IN (delivered, cancelled) |
| Top products | `order_items` JOIN `orders` GROUP BY product_id ORDER BY SUM(quantity) DESC LIMIT 5 |
| Customer count | `COUNT(*)` users with role customer via Spatie |
| Revenue trends | `SUM(total)` GROUP BY DATE(created_at) over date range |

**Rationale**:
- Constitution Principle V mandates `Cache::remember()` for expensive aggregations.
- Service layer keeps controllers thin (Principle II).
- 5-minute TTL balances SC-001 (fast dashboard) with SC-010 (accurate reports on refresh).

**Alternatives considered**:
- Materialized summary table updated on each order: over-engineered for demo scale.
- Live aggregation on every request: violates performance principle at scale.

---

### Decision 4 — Report Page Presentation

**Question**: How should trend data be visualised in admin reports without migrating to React/Inertia?

**Decision**: Use stat cards + sortable HTML tables for all reports. Add a simple bar chart for revenue and order trends using Chart.js loaded via CDN on report pages only. Chart data passed as JSON from controller. Alpine.js handles date-range filter form interactions.

**Rationale**:
- Constitution allows Blade + Alpine for Phase 6; Chart.js via CDN is a presentation helper, not a frontend framework migration.
- FR-005/FR-006 satisfied with filterable report pages.
- CSV export explicitly out of scope per spec.

**Alternatives considered**:
- Livewire charts package: adds dependency for four report pages.
- Pure CSS bar charts: harder to maintain for time-series data.

---

### Decision 5 — Review Entity & Eligibility

**Question**: How should reviews be stored and how is eligibility enforced?

**Decision**: New `reviews` table with `user_id`, `product_id`, `rating` (tinyint 1–5), `comment` (nullable text), `is_visible` (boolean, default true), timestamps. Unique constraint on `(user_id, product_id)` for one-review-per-product. `ReviewService::createOrUpdate()` validates eligibility via a query: user must have at least one `delivered` order containing the product in `order_items`.

**Rationale**:
- Matches PLAN.md schema and FR-021/FR-022/FR-025.
- `is_visible = false` for admin moderation (FR-024) without deleting data.
- Unique constraint prevents duplicates at DB level; service handles update-on-resubmit.

**Alternatives considered**:
- Review tied to specific order_id: allows multiple reviews per product from repeat orders; spec says one per customer per product.
- Soft deletes only: `is_visible` is simpler for moderation UI.

---

### Decision 6 — Coupon Admin CRUD

**Question**: What admin coupon management is needed beyond Phase 4 checkout validation?

**Decision**: Add `Admin\CouponController` as a resource controller (index, create, store, edit, update, destroy). Extend `CouponService` with `create()`, `update()`, `deactivate()` methods. Codes normalised to uppercase on save. Duplicate active codes rejected via unique index + validation. Existing `validate()` and `calculateDiscount()` unchanged for checkout.

**Rationale**:
- `coupons` table and `CouponService::validate()` already exist from Phase 4.
- FR-007–FR-011 require admin lifecycle management only.
- Resource controller follows Constitution Principle I.

**Alternatives considered**:
- Separate `AdminCouponService`: unnecessary; extend existing `CouponService`.

---

### Decision 7 — User Role Management

**Question**: How should admins change user roles safely?

**Decision**: Create `UserService::updateRole(User $user, string $role)` using Spatie's `syncRoles([$role])`. Before demoting an admin, check `User::role('admin')->count() > 1`. Add `Admin\UserController` with index (filterable, paginated), show, and updateRole action. Authorize via new `UserPolicy`.

**Rationale**:
- FR-014/FR-015: role changes via Spatie; last-admin guard in service layer.
- Spec excludes admin-created accounts and self-deletion — only role changes on existing users.
- Single-role model matches existing seeder setup (one role per demo user).

**Alternatives considered**:
- Multi-role users: not in spec; adds UI complexity.
- Direct `$user->assignRole()` in controller: violates service layer principle.

---

### Decision 8 — Queue & Cache Infrastructure

**Question**: What queue and cache configuration is required for development?

**Decision**:
- **Queue**: Use `database` driver (already in `.env.example`). Run `php artisan queue:work` during development for notification delivery. Notifications implement `ShouldQueue`.
- **Cache**: Use `database` or `file` driver (already configured). Extend existing `MenuController` cache pattern:
  - Menu: `Cache::remember('menu.index', 300, ...)` — increase TTL to 5 min; invalidate on product/category save via `ProductObserver`/`CategoryObserver` calling `Cache::forget('menu.index')`.
  - Dashboard: keys under `analytics.*` prefix; invalidated on order delivered.
- Document queue worker requirement in `quickstart.md`.

**Rationale**:
- Constitution specifies database queue for development; no Redis required.
- MenuController already caches menu — Phase 6 formalises invalidation and extends to analytics.
- FR-026–FR-028 satisfied.

**Alternatives considered**:
- Sync queue driver: blocks HTTP response on email send; violates FR-019.
- Redis cache: optional per spec assumption; not required for XAMPP dev.

---

### Decision 9 — Product Rating Display

**Question**: How should average ratings appear on product pages?

**Decision**: Add `reviews()` HasMany and `averageRating()` accessor on `Product` model (computed from visible reviews). Cache product average on product detail page with key `product.{id}.rating`, invalidated when a review is created/updated/hidden. Display stars + review list on `menu/show.blade.php`.

**Rationale**:
- FR-023/FR-006: visible reviews only (`where is_visible = true`).
- Caching prevents aggregate query on every product page view.

**Alternatives considered**:
- Denormalised `average_rating` column on products: requires sync logic; computed + cache is sufficient at this scale.

---

## Resolved Unknowns

All Technical Context items resolved. No NEEDS CLARIFICATION markers remain.
