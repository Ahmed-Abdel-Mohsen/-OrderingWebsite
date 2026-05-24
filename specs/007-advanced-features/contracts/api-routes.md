# API Route Contracts: Advanced Features (v1)

**Feature**: `007-advanced-features` | **Phase**: 1 | **Date**: 2026-05-25

All routes in `routes/api.php`. Prefix: `/api/v1`. Name prefix: `api.v1.`

**Global middleware**: `api` group (stateless, throttle). Protected routes add `auth:sanctum`.

**Response format**: JSON only. Validation errors: HTTP 422 with `{ "message": "...", "errors": { "field": ["..."] } }`.

---

## Authentication Routes

**Middleware**: `throttle:10,1` (10 requests/minute per IP)

### POST `/api/v1/auth/register`

**Name**: `api.v1.auth.register`
**Controller**: `App\Http\Controllers\API\V1\AuthController@register`
**Request**: `App\Http\Requests\API\V1\RegisterRequest`

**Body**:
```json
{
  "name": "string, required",
  "email": "string, required, unique:users",
  "password": "string, required, min:8, confirmed"
}
```

**Success**: HTTP 201
```json
{
  "data": {
    "token": "plain-text-token",
    "user": { "id": 1, "name": "...", "email": "..." }
  }
}
```

---

### POST `/api/v1/auth/login`

**Name**: `api.v1.auth.login`
**Controller**: `App\Http\Controllers\API\V1\AuthController@login`
**Request**: `App\Http\Requests\API\V1\LoginRequest`

**Body**:
```json
{
  "email": "string, required",
  "password": "string, required"
}
```

**Success**: HTTP 200 — same shape as register.

**Error**: HTTP 401 `{ "message": "Invalid credentials." }`

---

### POST `/api/v1/auth/logout`

**Name**: `api.v1.auth.logout`
**Middleware**: `auth:sanctum`
**Controller**: `App\Http\Controllers\API\V1\AuthController@logout`

**Success**: HTTP 200 `{ "message": "Logged out." }`

---

## Menu / Products

**Middleware**: `auth:sanctum`, `role:customer`

### GET `/api/v1/categories`

**Name**: `api.v1.categories.index`
**Controller**: `App\Http\Controllers\API\V1\CategoryController@index`

**Query**: `page` (default 1), `per_page` (default 20, max 50)

**Success**: HTTP 200
```json
{
  "data": [
    {
      "id": 1,
      "name": "Appetizers",
      "slug": "appetizers",
      "image_url": "https://...",
      "is_active": true
    }
  ],
  "meta": { "current_page": 1, "last_page": 1, "per_page": 20, "total": 6 }
}
```

---

### GET `/api/v1/products`

**Name**: `api.v1.products.index`
**Controller**: `App\Http\Controllers\API\V1\ProductController@index`

**Query**: `page`, `per_page`, `category_id` (optional), `search` (optional)

**Success**: HTTP 200 — paginated `ProductResource` collection.

---

### GET `/api/v1/products/{product}`

**Name**: `api.v1.products.show`
**Controller**: `App\Http\Controllers\API\V1\ProductController@show`

**Success**: HTTP 200 `{ "data": { ProductResource } }`

**Error**: HTTP 404 if unavailable/inactive product.

---

## Cart

**Middleware**: `auth:sanctum`, `role:customer`

### GET `/api/v1/cart`

**Name**: `api.v1.cart.show`
**Controller**: `App\Http\Controllers\API\V1\CartController@show`

**Success**: HTTP 200
```json
{
  "data": {
    "items": [
      {
        "id": 1,
        "product_id": 5,
        "product_name": "Bruschetta",
        "quantity": 2,
        "unit_price": "8.50",
        "line_total": "17.00"
      }
    ],
    "subtotal": "17.00",
    "delivery_fee": "5.00",
    "total": "22.00"
  }
}
```

---

### POST `/api/v1/cart/items`

**Name**: `api.v1.cart.store`
**Controller**: `App\Http\Controllers\API\V1\CartController@store`
**Request**: `StoreCartItemRequest` (shared with web)

**Body**: `{ "product_id": int, "quantity": int }`

**Success**: HTTP 201 — returns updated cart (`CartResource`).

---

### PATCH `/api/v1/cart/items/{cartItem}`

**Name**: `api.v1.cart.update`
**Controller**: `App\Http\Controllers\API\V1\CartController@update`

**Body**: `{ "quantity": int }`

**Success**: HTTP 200 — updated cart.

---

### DELETE `/api/v1/cart/items/{cartItem}`

**Name**: `api.v1.cart.destroy`
**Controller**: `App\Http\Controllers\API\V1\CartController@destroy`

**Success**: HTTP 200 — updated cart.

---

## Checkout / Orders

**Middleware**: `auth:sanctum`, `role:customer`

### POST `/api/v1/checkout`

**Name**: `api.v1.checkout.store`
**Controller**: `App\Http\Controllers\API\V1\CheckoutController@store`
**Request**: `App\Http\Requests\API\V1\PlaceOrderRequest`

**Body**:
```json
{
  "address_id": 1,
  "payment_method": "cash_on_delivery | stripe",
  "coupon_code": "optional string",
  "notes": "optional string"
}
```

**Success (COD)**: HTTP 201 — `OrderResource` with `payment_status: not_required`.

**Success (stripe)**: HTTP 201
```json
{
  "data": {
    "order": { OrderResource },
    "payment": {
      "checkout_url": "https://checkout.stripe.com/...",
      "transaction_id": 1
    }
  }
}
```

Mobile client opens `checkout_url` in browser/webview; polls `GET /api/v1/orders/{id}` or listens for status until `payment_status=paid`.

---

### GET `/api/v1/orders`

**Name**: `api.v1.orders.index`
**Controller**: `App\Http\Controllers\API\V1\OrderController@index`

**Query**: `page`, `per_page`, `status` (optional)

**Success**: HTTP 200 — paginated `OrderResource` (summary).

---

### GET `/api/v1/orders/{order}`

**Name**: `api.v1.orders.show`
**Controller**: `App\Http\Controllers\API\V1\OrderController@show`
**Policy**: `OrderPolicy::view` — owner only

**Success**: HTTP 200 — full `OrderResource` with items, address, timeline, payment_status.

---

## Profile & Addresses

**Middleware**: `auth:sanctum`, `role:customer`

### GET `/api/v1/profile`

**Name**: `api.v1.profile.show`
**Controller**: `App\Http\Controllers\API\V1\ProfileController@show`

**Success**: HTTP 200 `{ "data": { "id", "name", "email", "email_verified_at" } }`

---

### GET `/api/v1/addresses`

**Name**: `api.v1.addresses.index`

### POST `/api/v1/addresses`

**Name**: `api.v1.addresses.store`

### PUT `/api/v1/addresses/{address}`

**Name**: `api.v1.addresses.update`

### DELETE `/api/v1/addresses/{address}`

**Name**: `api.v1.addresses.destroy`

**Controllers**: `App\Http\Controllers\API\V1\AddressController`
**Requests**: Reuse or mirror web `StoreAddressRequest` / `UpdateAddressRequest`
**Policy**: Address ownership via existing policy

---

## Payment Webhook (non-versioned)

### POST `/webhooks/stripe`

**Name**: `webhooks.stripe`
**Controller**: `App\Http\Controllers\Webhooks\StripeWebhookController`
**Middleware**: None (CSRF excluded, signature verified in controller)

**Success**: HTTP 200 `{ "received": true }`

**Error**: HTTP 400 on invalid signature

---

## Rate Limits

| Route group | Limit |
|-------------|-------|
| `auth/*` | 10/min per IP |
| All other v1 routes | 60/min per authenticated user |

---

## HTTP Status Summary

| Code | Usage |
|------|-------|
| 200 | Success (GET, PATCH, DELETE) |
| 201 | Created (register, cart add, order) |
| 401 | Unauthenticated / bad credentials |
| 403 | Forbidden (wrong role, not order owner) |
| 404 | Resource not found |
| 422 | Validation error |
| 429 | Rate limit exceeded |
