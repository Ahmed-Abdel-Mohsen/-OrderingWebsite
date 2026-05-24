# Web Route Contracts: Polish & Optimization

**Feature**: `006-polish-optimization` | **Phase**: 1 | **Date**: 2026-05-25

Routes extend `routes/web.php`. All state-changing routes use POST/PATCH/DELETE with CSRF protection.

---

## Admin Dashboard (Enhanced)

**Middleware**: `['auth', 'verified', 'role:admin']`
**Prefix**: `/admin`
**Name prefix**: `admin.`

### GET `/admin`

**Name**: `admin.dashboard`
**Controller**: `App\Http\Controllers\Admin\DashboardController@index`
**Auth**: Admin role required

**Query Parameters** (optional):

| Param | Type | Description |
|-------|------|-------------|
| `from` | date | Start of date range filter (`Y-m-d`) |
| `to` | date | End of date range filter (`Y-m-d`) |

**Response**: Blade view `admin/dashboard.blade.php`

**View Data**:
```php
[
    'metrics' => [
        'dailySales' => float,
        'monthlyRevenue' => float,
        'activeOrders' => int,
        'customerCount' => int,
        'topProducts' => Collection, // [{name, quantity_sold}]
    ],
    'filters' => ['from' => ?, 'to' => ?],
]
```

---

## Admin Report Routes

**Middleware**: `['auth', 'verified', 'role:admin']`
**Prefix**: `/admin/reports`
**Name prefix**: `admin.reports.`

### GET `/admin/reports/revenue`

**Name**: `admin.reports.revenue`
**Controller**: `App\Http\Controllers\Admin\ReportController@revenue`

**Query Parameters**: `from`, `to`, `group_by` (day|week|month, default day)

**View Data**: `reportTitle`, `chartData` (labels + values JSON), `tableRows`, `filters`

---

### GET `/admin/reports/orders`

**Name**: `admin.reports.orders`
**Controller**: `App\Http\Controllers\Admin\ReportController@orders`

**Query Parameters**: `from`, `to`, `group_by`

**View Data**: order count trend chart + table

---

### GET `/admin/reports/customers`

**Name**: `admin.reports.customers`
**Controller**: `App\Http\Controllers\Admin\ReportController@customers`

**Query Parameters**: `from`, `to`

**View Data**: total customers, new customers in period, repeat order rate

---

### GET `/admin/reports/products`

**Name**: `admin.reports.products`
**Controller**: `App\Http\Controllers\Admin\ReportController@products`

**Query Parameters**: `from`, `to`

**View Data**: per-product orders, revenue, average rating

---

## Admin Coupon Routes

**Middleware**: `['auth', 'verified', 'role:admin']`
**Prefix**: `/admin`
**Name prefix**: `admin.`

Resource routes for coupons:

| Method | URI | Name | Controller action |
|--------|-----|------|-------------------|
| GET | `/admin/coupons` | `admin.coupons.index` | `CouponController@index` |
| GET | `/admin/coupons/create` | `admin.coupons.create` | `CouponController@create` |
| POST | `/admin/coupons` | `admin.coupons.store` | `CouponController@store` |
| GET | `/admin/coupons/{coupon}/edit` | `admin.coupons.edit` | `CouponController@edit` |
| PUT/PATCH | `/admin/coupons/{coupon}` | `admin.coupons.update` | `CouponController@update` |
| DELETE | `/admin/coupons/{coupon}` | `admin.coupons.destroy` | `CouponController@destroy` |

**Form Requests**: `StoreCouponRequest`, `UpdateCouponRequest`
**Service**: `CouponService::create()`, `update()`, `deactivate()`

**Flash keys**:
- Success: `coupon.created`, `coupon.updated`, `coupon.deleted`
- Error: `coupon.error`

---

## Admin User Routes

**Middleware**: `['auth', 'verified', 'role:admin']`
**Prefix**: `/admin`
**Name prefix**: `admin.`

### GET `/admin/users`

**Name**: `admin.users.index`
**Controller**: `App\Http\Controllers\Admin\UserController@index`
**Auth**: `UserPolicy::viewAny`

**Query Parameters**:

| Param | Type | Description |
|-------|------|-------------|
| `role` | string | Filter by role name |

**View Data**: paginated users with role, `filters`, `roles` list

---

### GET `/admin/users/{user}`

**Name**: `admin.users.show`
**Controller**: `App\Http\Controllers\Admin\UserController@show`
**Auth**: `UserPolicy::view`

**View Data**: user profile, current role, order count (if customer)

---

### PATCH `/admin/users/{user}/role`

**Name**: `admin.users.updateRole`
**Controller**: `App\Http\Controllers\Admin\UserController@updateRole`
**Request**: `UpdateUserRoleRequest`
**Auth**: `UserPolicy::updateRole`

**Body**: `{ role: "kitchen" }`

**Success**: Redirect to `admin.users.show` with flash `user.role_updated`
**Error**: Redirect back with flash `user.last_admin` (cannot demote last admin)

---

## Admin Review Moderation Routes

**Middleware**: `['auth', 'verified', 'role:admin']`
**Prefix**: `/admin`
**Name prefix**: `admin.`

### GET `/admin/reviews`

**Name**: `admin.reviews.index`
**Controller**: `App\Http\Controllers\Admin\ReviewController@index`

**View Data**: paginated reviews with user, product, rating, visibility status

---

### PATCH `/admin/reviews/{review}/hide`

**Name**: `admin.reviews.hide`
**Controller**: `App\Http\Controllers\Admin\ReviewController@hide`

**Side Effect**: `ReviewService::hide($review)` sets `is_visible = false`

**Flash**: `review.hidden`

---

### PATCH `/admin/reviews/{review}/show`

**Name**: `admin.reviews.show` (public visibility restore)

**Note**: Named `admin.reviews.unhide` to avoid conflict with resource show.

**Name**: `admin.reviews.unhide`
**Controller**: `App\Http\Controllers\Admin\ReviewController@unhide`

**Flash**: `review.restored`

---

## Customer Review Routes

**Middleware**: `['auth', 'verified', 'role:customer']`
**Prefix**: `/customer`
**Name prefix**: `customer.`

### POST `/customer/reviews`

**Name**: `customer.reviews.store`
**Controller**: `App\Http\Controllers\Customer\ReviewController@store`
**Request**: `StoreReviewRequest`
**Auth**: Customer must be eligible (service check)

**Body**: `{ product_id, rating, comment? }`

**Success**: Redirect back with flash `review.submitted`
**Error**: Redirect back with flash `review.ineligible`

---

## Shared Notification Routes

**Middleware**: `['auth', 'verified']` (all roles)
**Prefix**: `/notifications`
**Name prefix**: `notifications.`

### GET `/notifications`

**Name**: `notifications.index`
**Controller**: `App\Http\Controllers\NotificationController@index`

**View Data**: paginated `$user->notifications()`, unread count

---

### PATCH `/notifications/{id}/read`

**Name**: `notifications.read`
**Controller**: `App\Http\Controllers\NotificationController@markAsRead`

**Success**: Redirect back or JSON 204

---

### POST `/notifications/read-all`

**Name**: `notifications.readAll`
**Controller**: `App\Http\Controllers\NotificationController@markAllAsRead`

---

## Modified Existing Routes

### GET `/menu/{product:slug}`

**Controller**: `MenuController@show` — **MODIFY**

**Additional View Data**:
```php
[
    'product' => Product with category,
    'averageRating' => float,
    'reviews' => Collection of visible Review with user (paginated, 10 per page),
]
```

Uses `Cache::remember("product.{$id}.rating", ...)` for average.

---

## Event Side Effects (Not Routes)

### `OrderStatusChanged` event

**Dispatched from**: `OrderService::transitionTo()` after transaction commit

**Payload**: `Order $order`, `OrderStatus $from`, `OrderStatus $to`, `User $actor`

**Listener**: `SendOrderStatusNotifications` (queued)

| To status | Notifications sent |
|-----------|-------------------|
| `confirmed` | Customer: OrderConfirmedNotification; Kitchen staff: NewKitchenOrderNotification |
| `out_for_delivery` | Customer: OrderOutForDeliveryNotification |
| `delivered` | Customer: OrderDeliveredNotification |

### `OrderAssigned` event

**Dispatched from**: `OrderService::assignDelivery()` after update

**Listener**: sends `OrderAssignedNotification` to delivery staff (database channel)

---

## Authorization Summary

| Resource | Policy | Key methods |
|----------|--------|-------------|
| User | `UserPolicy` | viewAny, view, updateRole |
| Coupon | `CouponPolicy` | viewAny, create, update, delete |
| Review (admin) | `ReviewPolicy` | viewAny, moderate |
| Review (customer) | `ReviewPolicy` | create (eligibility in service) |
| Notifications | none | scoped to `$request->user()->notifications()` |

---

## Navigation Updates

| Role | Link | Route |
|------|------|-------|
| admin | Reports | `admin.reports.revenue` (dropdown or index) |
| admin | Coupons | `admin.coupons.index` |
| admin | Users | `admin.users.index` (replace `#` placeholder) |
| admin | Reviews | `admin.reviews.index` |
| all auth | Notification bell | `notifications.index` (component in nav) |
| customer | (review form on order show) | POST `customer.reviews.store` |

---

## Flash Message Keys

| Key | Message context |
|-----|-----------------|
| `coupon.created` | Coupon saved |
| `coupon.updated` | Coupon updated |
| `coupon.deleted` | Coupon removed |
| `user.role_updated` | Role changed |
| `user.last_admin` | Cannot remove last admin |
| `review.submitted` | Review saved |
| `review.ineligible` | Not eligible to review |
| `review.hidden` | Review hidden from public |
| `review.restored` | Review visible again |
