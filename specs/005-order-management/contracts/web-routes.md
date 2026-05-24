# Web Route Contracts: Order Management

**Feature**: `005-order-management` | **Phase**: 1 | **Date**: 2026-05-25

Routes extend `routes/web.php`. All state-changing routes use POST/PATCH with CSRF protection.

---

## Admin Order Routes

**Middleware**: `['auth', 'verified', 'role:admin']`
**Prefix**: `/admin`
**Name prefix**: `admin.`

### GET `/admin/orders`

**Name**: `admin.orders.index`
**Controller**: `App\Http\Controllers\Admin\OrderController@index`
**Auth**: Admin role required; `OrderPolicy::viewAny`

**Query Parameters** (all optional):

| Param | Type | Description |
|-------|------|-------------|
| `status` | string | Filter by `OrderStatus` value (e.g. `pending`) |
| `from` | date | Orders on or after this date (`Y-m-d`) |
| `to` | date | Orders on or before this date (`Y-m-d`) |

**Response**: Blade view `admin/orders/index.blade.php` (paginated, 15 per page)

**View Data**:
```php
[
    'orders' => LengthAwarePaginator of Order (with user, address),
    'filters' => ['status' => ?, 'from' => ?, 'to' => ?],
    'statuses' => OrderStatus::cases(),
]
```

---

### GET `/admin/orders/{order}`

**Name**: `admin.orders.show`
**Controller**: `App\Http\Controllers\Admin\OrderController@show`
**Auth**: Admin; `OrderPolicy::view`

**Response**: Blade view `admin/orders/show.blade.php`

**View Data**:
```php
[
    'order' => Order with user, address, orderItems.product, coupon, statusHistories.changedBy,
    'deliveryStaff' => User[] with role delivery (for assign dropdown),
]
```

---

### POST `/admin/orders/{order}/confirm`

**Name**: `admin.orders.confirm`
**Controller**: `App\Http\Controllers\Admin\OrderController@confirm`
**Auth**: Admin; `OrderPolicy::confirm`

**Precondition**: Order status must be `pending`.

**Success Response**: Redirect to `admin.orders.show` with flash `order.confirmed`

**Error Response**: Redirect back with flash `order.invalid_transition`

**Side Effect**: `OrderService::confirm($order, $admin)`

---

### POST `/admin/orders/{order}/cancel`

**Name**: `admin.orders.cancel`
**Controller**: `App\Http\Controllers\Admin\OrderController@cancel`
**Request**: `App\Http\Requests\Admin\CancelOrderRequest`
**Auth**: Admin; `OrderPolicy::cancel`

**Request Body**:
```
reason   string   required, min:3, max:500
```

**Precondition**: Status must not be `out_for_delivery` or `delivered`.

**Success Response**: Redirect to `admin.orders.show` with flash `order.cancelled`

**Side Effect**: `OrderService::cancel($order, $admin, $reason)`

---

### POST `/admin/orders/{order}/assign-delivery`

**Name**: `admin.orders.assignDelivery`
**Controller**: `App\Http\Controllers\Admin\OrderController@assignDelivery`
**Request**: `App\Http\Requests\Admin\AssignDeliveryRequest`
**Auth**: Admin; `OrderPolicy::assignDelivery`

**Request Body**:
```
delivery_user_id   integer   required, exists:users,id (must have role delivery)
```

**Precondition**: Order status must be `ready_for_delivery`.

**Success Response**: Redirect to `admin.orders.show` with flash `order.delivery_assigned`

**Side Effect**: `OrderService::assignDelivery($order, $admin, $deliveryStaff)`

---

## Kitchen Order Routes

**Middleware**: `['auth', 'verified', 'role:kitchen']`

### GET `/kitchen`

**Name**: `kitchen.dashboard`
**Controller**: `App\Http\Controllers\Kitchen\DashboardController@index`
**Auth**: Kitchen role required

**Response**: Blade view `kitchen/dashboard.blade.php`

**View Data**:
```php
['orders' => Order[] kitchen queue (confirmed + preparing), with user, orderItems.product]
```

---

### GET `/kitchen/orders/{order}`

**Name**: `kitchen.orders.show`
**Controller**: `App\Http\Controllers\Kitchen\OrderController@show`
**Auth**: Kitchen; `OrderPolicy::view`

**Response**: Blade view `kitchen/orders/show.blade.php`

---

### POST `/kitchen/orders/{order}/preparing`

**Name**: `kitchen.orders.preparing`
**Controller**: `App\Http\Controllers\Kitchen\OrderController@markPreparing`
**Auth**: Kitchen; `OrderPolicy::advanceStatus`

**Precondition**: Status must be `confirmed`.

**Success Response**: Redirect to `kitchen.dashboard` with flash `order.status_updated`

**Side Effect**: `OrderService::markPreparing($order, $user)`

---

### POST `/kitchen/orders/{order}/ready`

**Name**: `kitchen.orders.ready`
**Controller**: `App\Http\Controllers\Kitchen\OrderController@markReady`
**Auth**: Kitchen; `OrderPolicy::advanceStatus`

**Precondition**: Status must be `preparing`.

**Success Response**: Redirect to `kitchen.dashboard` with flash `order.status_updated`

**Side Effect**: `OrderService::markReadyForDelivery($order, $user)`

---

## Delivery Order Routes

**Middleware**: `['auth', 'verified', 'role:delivery']`

### GET `/delivery`

**Name**: `delivery.dashboard`
**Controller**: `App\Http\Controllers\Delivery\DashboardController@index`
**Auth**: Delivery role required

**Response**: Blade view `delivery/dashboard.blade.php`

**View Data**:
```php
['orders' => Order[] active (ready_for_delivery + out_for_delivery, assigned to auth user), with address, user]
```

---

### GET `/delivery/history`

**Name**: `delivery.history`
**Controller**: `App\Http\Controllers\Delivery\OrderController@history`
**Auth**: Delivery role required

**Response**: Blade view `delivery/history.blade.php` (paginated, 15 per page)

**View Data**:
```php
['orders' => LengthAwarePaginator of delivered orders for auth user]
```

---

### GET `/delivery/orders/{order}`

**Name**: `delivery.orders.show`
**Controller**: `App\Http\Controllers\Delivery\OrderController@show`
**Auth**: Delivery; `OrderPolicy::view` (must be assigned staff)

**Response**: Blade view `delivery/orders/show.blade.php`

---

### POST `/delivery/orders/{order}/out-for-delivery`

**Name**: `delivery.orders.outForDelivery`
**Controller**: `App\Http\Controllers\Delivery\OrderController@markOutForDelivery`
**Auth**: Delivery; `OrderPolicy::advanceStatus`

**Precondition**: Status `ready_for_delivery`, assigned to auth user.

**Side Effect**: `OrderService::markOutForDelivery($order, $user)`

---

### POST `/delivery/orders/{order}/delivered`

**Name**: `delivery.orders.delivered`
**Controller**: `App\Http\Controllers\Delivery\OrderController@markDelivered`
**Auth**: Delivery; `OrderPolicy::advanceStatus`

**Precondition**: Status `out_for_delivery`, assigned to auth user.

**Side Effect**: `OrderService::markDelivered($order, $user)`

---

## Customer Order Routes (Extended)

Existing routes from Phase 4 — **view data extended only**.

### GET `/customer/orders/{order}` (extended)

**View Data** (addition):
```php
'order' => Order with address, orderItems.product, coupon, statusHistories.changedBy
```

**View change**: Render `<x-order-status-timeline :histories="$order->statusHistories" />` component.

---

## Route Registration Summary

```php
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Kitchen\OrderController as KitchenOrderController;
use App\Http\Controllers\Delivery\OrderController as DeliveryOrderController;

// Admin orders (inside existing admin group)
Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
Route::get('orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
Route::post('orders/{order}/confirm', [AdminOrderController::class, 'confirm'])->name('orders.confirm');
Route::post('orders/{order}/cancel', [AdminOrderController::class, 'cancel'])->name('orders.cancel');
Route::post('orders/{order}/assign-delivery', [AdminOrderController::class, 'assignDelivery'])->name('orders.assignDelivery');

// Kitchen (extend existing kitchen group)
Route::get('orders/{order}', [KitchenOrderController::class, 'show'])->name('orders.show');
Route::post('orders/{order}/preparing', [KitchenOrderController::class, 'markPreparing'])->name('orders.preparing');
Route::post('orders/{order}/ready', [KitchenOrderController::class, 'markReady'])->name('orders.ready');

// Delivery (extend existing delivery group)
Route::get('history', [DeliveryOrderController::class, 'history'])->name('history');
Route::get('orders/{order}', [DeliveryOrderController::class, 'show'])->name('orders.show');
Route::post('orders/{order}/out-for-delivery', [DeliveryOrderController::class, 'markOutForDelivery'])->name('orders.outForDelivery');
Route::post('orders/{order}/delivered', [DeliveryOrderController::class, 'markDelivered'])->name('orders.delivered');
```

---

## Flash Message Keys

| Key | Usage |
|-----|-------|
| `order.confirmed` | Admin confirmed a pending order |
| `order.cancelled` | Admin cancelled an order |
| `order.delivery_assigned` | Delivery staff assigned to order |
| `order.status_updated` | Kitchen or delivery advanced status |
| `order.invalid_transition` | Invalid status change attempted (value: reason) |

---

## Authorization Policy Summary

| Policy Method | Admin | Kitchen | Delivery | Customer |
|---------------|-------|---------|----------|----------|
| `viewAny` | ✅ | ❌ | ❌ | ❌ |
| `view` | ✅ all | ✅ queue orders | ✅ assigned only | ✅ own only |
| `confirm` | ✅ | ❌ | ❌ | ❌ |
| `cancel` | ✅ | ❌ | ❌ | ❌ |
| `assignDelivery` | ✅ | ❌ | ❌ | ❌ |
| `advanceStatus` | ❌ | ✅ kitchen transitions | ✅ delivery transitions (assigned) | ❌ |

---

## Blade Component Contract

### `<x-order-status-timeline>`

**Props**:
```php
@props(['histories' => collect()])
```

**Renders**: Vertical timeline of status changes with label, timestamp, and actor name. Used on customer, admin, and kitchen order detail views.

**Status badge colours** (consistent across all views):

| Status | Tailwind classes |
|--------|-----------------|
| pending | `bg-yellow-100 text-yellow-800` |
| confirmed | `bg-blue-100 text-blue-800` |
| preparing | `bg-orange-100 text-orange-800` |
| ready_for_delivery | `bg-purple-100 text-purple-800` |
| out_for_delivery | `bg-indigo-100 text-indigo-800` |
| delivered | `bg-green-100 text-green-800` |
| cancelled | `bg-red-100 text-red-800` |
