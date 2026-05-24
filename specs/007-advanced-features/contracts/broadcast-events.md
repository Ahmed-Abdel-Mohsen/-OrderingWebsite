# Broadcast Event Contracts: Advanced Features

**Feature**: `007-advanced-features` | **Phase**: 1 | **Date**: 2026-05-25

Broadcast events implement `Illuminate\Contracts\Broadcasting\ShouldBroadcast`. Dispatched after DB commit. Channel auth defined in `routes/channels.php`.

---

## Channel Authorization

| Channel | Pattern | Authorized when |
|---------|---------|-----------------|
| Order tracking | `private-order.{orderId}` | User owns order OR has role admin/kitchen/delivery |
| Kitchen queue | `private-kitchen` | User has role `kitchen` or `admin` |
| Delivery queue | `private-delivery.{userId}` | Auth user id matches `{userId}` OR role `admin` |
| User notifications | `private-user.{userId}` | Auth user id matches `{userId}` |

---

## Event: OrderStatusUpdated

**Class**: `App\Events\OrderStatusUpdated`
**Broadcast name**: `order.status.updated`
**Channel**: `private-order.{orderId}`

**Dispatched from**: Listener on `OrderStatusChanged` (after transaction commit)

**Payload**:
```json
{
  "order_id": 42,
  "status": "preparing",
  "timeline_entry": {
    "from_status": "confirmed",
    "to_status": "preparing",
    "changed_at": "2026-05-25T14:30:00Z"
  }
}
```

**Frontend subscribers**:
- `resources/views/customer/orders/show.blade.php` — update status badge + append timeline

---

## Event: KitchenQueueUpdated

**Class**: `App\Events\KitchenQueueUpdated`
**Broadcast name**: `kitchen.queue.updated`
**Channel**: `private-kitchen`

**Dispatched when**: Order enters/leaves kitchen queue (confirmed, preparing, ready_for_delivery, cancelled)

**Payload**:
```json
{
  "action": "added",
  "order": {
    "id": 42,
    "status": "confirmed",
    "customer_name": "Jane Doe",
    "total": "45.50",
    "created_at": "2026-05-25T14:00:00Z"
  }
}
```

**Actions**: `added`, `updated`, `removed`

**Frontend subscribers**:
- `resources/views/kitchen/orders/index.blade.php` — insert/remove/update row in queue table

---

## Event: DeliveryQueueUpdated

**Class**: `App\Events\DeliveryQueueUpdated`
**Broadcast name**: `delivery.queue.updated`
**Channel**: `private-delivery.{deliveryUserId}`

**Dispatched when**: Order assigned to delivery user; status changes on assigned orders

**Payload**: Same shape as `KitchenQueueUpdated`

**Frontend subscribers**:
- `resources/views/delivery/orders/index.blade.php`

---

## Event: OrderAssigned (broadcast extension)

**Class**: Existing `App\Events\OrderAssigned` — add `ShouldBroadcast` OR dispatch `DeliveryQueueUpdated` from listener

**Decision**: Dispatch `DeliveryQueueUpdated` with `action=added` from `SendOrderAssignedNotification` listener (keeps domain event unchanged).

---

## Event: NotificationReceived

**Class**: `App\Events\NotificationReceived`
**Broadcast name**: `notification.received`
**Channel**: `private-user.{userId}`

**Dispatched from**: End of queued notification listeners after `$user->notify()` persists database channel

**Payload**:
```json
{
  "id": "uuid",
  "title": "Order Confirmed",
  "message": "Your order #42 has been confirmed.",
  "url": "/customer/orders/42",
  "created_at": "2026-05-25T14:30:00Z"
}
```

**Frontend subscribers**:
- `resources/views/components/notification-bell.blade.php` — increment badge, prepend to dropdown

---

## Web Payment Routes (non-broadcast)

Documented for checkout integration:

| Method | Path | Name | Purpose |
|--------|------|------|---------|
| GET | `/customer/checkout/stripe/success` | `customer.checkout.stripe.success` | Return from Stripe; confirm payment |
| GET | `/customer/checkout/stripe/cancel` | `customer.checkout.stripe.cancel` | Cancelled payment; show retry |

**Middleware**: `auth`, `verified`, `role:customer`

---

## Frontend Echo Setup

**File**: `resources/js/echo.js` (imported from `app.js`)

**Env vars** (Vite): `VITE_PUSHER_APP_KEY`, `VITE_PUSHER_APP_CLUSTER`

**Pattern** (Alpine component):
```javascript
Echo.private(`order.${orderId}`)
    .listen('.order.status.updated', (e) => { /* update DOM */ });
```

Event names use leading dot (Laravel broadcast naming convention).

---

## Graceful Degradation

If `BROADCAST_CONNECTION=null` or Pusher keys missing:
- Log warning at boot
- Blade views render without Echo subscription scripts
- All pages function via manual refresh (FR-014)

Feature-detect in Blade: `@if(config('broadcasting.default') !== 'null')`
