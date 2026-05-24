# Web Route Contracts: Cart & Checkout

**Feature**: `004-cart-checkout` | **Phase**: 1 | **Date**: 2026-05-25

All routes are in `routes/web.php` under the `customer.` named group, prefixed `/customer`, protected by `['auth', 'verified', 'role:customer']` middleware.

---

## Cart Routes

### GET `/customer/cart`

**Name**: `customer.cart.index`
**Controller**: `App\Http\Controllers\Customer\CartController@index`
**Auth**: Customer role required

**Response**: Blade view `customer/cart/index.blade.php`

**View Data**:
```php
[
    'cartItems' => CartItem[] with product eager-loaded,
    'subtotal'  => float,
    'total'     => float,
    'deliveryFee' => float,   // config('ordering.delivery_fee')
]
```

---

### POST `/customer/cart`

**Name**: `customer.cart.store`
**Controller**: `App\Http\Controllers\Customer\CartController@store`
**Request**: `App\Http\Requests\Customer\StoreCartItemRequest`
**Auth**: Customer role required

**Request Body**:
```
product_id  integer   required
quantity    integer   required, min:1, max:99
```

**Success Response**: Redirect back with flash `cart.added` (product name)

**Error Response**: Redirect back with validation errors

**Side Effect**: If the product is already in the cart, quantity is incremented. Otherwise a new `CartItem` is created with `unit_price` snapshot from `product.price`.

---

### PATCH `/customer/cart/{cartItem}`

**Name**: `customer.cart.update`
**Controller**: `App\Http\Controllers\Customer\CartController@update`
**Request**: `App\Http\Requests\Customer\UpdateCartItemRequest`
**Auth**: Customer role required; `CartItemPolicy::update` checked

**Route Binding**: `CartItem` model (scoped to authenticated user's cart)

**Request Body**:
```
quantity    integer   required, min:1, max:99
```

**Success Response**: Redirect to `customer.cart.index` with flash `cart.updated`

---

### DELETE `/customer/cart/{cartItem}`

**Name**: `customer.cart.destroy`
**Controller**: `App\Http\Controllers\Customer\CartController@destroy`
**Auth**: Customer role required; `CartItemPolicy::delete` checked

**Success Response**: Redirect to `customer.cart.index` with flash `cart.removed`

---

## Address Routes

### GET `/customer/addresses`

**Name**: `customer.addresses.index`
**Controller**: `App\Http\Controllers\Customer\AddressController@index`
**Auth**: Customer role required

**Response**: Blade view `customer/addresses/index.blade.php`

**View Data**:
```php
['addresses' => Address[] for authenticated user]
```

---

### GET `/customer/addresses/create`

**Name**: `customer.addresses.create`
**Controller**: `App\Http\Controllers\Customer\AddressController@create`
**Auth**: Customer role required

**Response**: Blade view `customer/addresses/create.blade.php`

---

### POST `/customer/addresses`

**Name**: `customer.addresses.store`
**Controller**: `App\Http\Controllers\Customer\AddressController@store`
**Request**: `App\Http\Requests\Customer\StoreAddressRequest`
**Auth**: Customer role required

**Request Body**:
```
label       string   required, max:100
address     string   required, max:255
city        string   required, max:100
phone       string   required, max:30
latitude    numeric  nullable, between:-90,90
longitude   numeric  nullable, between:-180,180
```

**Success Response**: Redirect to `customer.addresses.index` with flash `address.created`

---

### GET `/customer/addresses/{address}/edit`

**Name**: `customer.addresses.edit`
**Controller**: `App\Http\Controllers\Customer\AddressController@edit`
**Auth**: Customer role required; `AddressPolicy::update` checked

**Response**: Blade view `customer/addresses/edit.blade.php`

---

### PUT `/customer/addresses/{address}`

**Name**: `customer.addresses.update`
**Controller**: `App\Http\Controllers\Customer\AddressController@update`
**Request**: `App\Http\Requests\Customer\UpdateAddressRequest`
**Auth**: Customer role required; `AddressPolicy::update` checked

**Request Body**: Same fields as `store`.

**Success Response**: Redirect to `customer.addresses.index` with flash `address.updated`

---

### DELETE `/customer/addresses/{address}`

**Name**: `customer.addresses.destroy`
**Controller**: `App\Http\Controllers\Customer\AddressController@destroy`
**Auth**: Customer role required; `AddressPolicy::delete` checked

**Constraint**: Cannot delete an address that has associated orders (DB restrict constraint).

**Success Response**: Redirect to `customer.addresses.index` with flash `address.deleted`

**Error Response**: Redirect back with flash `address.has_orders` if address has orders.

---

## Checkout Routes

### GET `/customer/checkout`

**Name**: `customer.checkout.index`
**Controller**: `App\Http\Controllers\Customer\CheckoutController@index`
**Auth**: Customer role required

**Guard**: Redirects to `menu.index` with flash `checkout.empty_cart` if cart is empty (FR-015).

**Response**: Blade view `customer/checkout/index.blade.php`

**View Data**:
```php
[
    'cartItems'   => CartItem[] with product,
    'addresses'   => Address[] for user,
    'subtotal'    => float,
    'deliveryFee' => float,
    'discount'    => float,   // 0.00 if no coupon in session
    'total'       => float,
    'coupon'      => Coupon|null,   // from session('checkout.coupon_id')
]
```

---

### POST `/customer/checkout`

**Name**: `customer.checkout.store`
**Controller**: `App\Http\Controllers\Customer\CheckoutController@store`
**Request**: `App\Http\Requests\Customer\PlaceOrderRequest`
**Auth**: Customer role required

**Guard**: Redirect to `menu.index` if cart is empty.

**Request Body**:
```
address_id      integer   required, exists:addresses,id (owned by user)
coupon_code     string    nullable, max:50
payment_method  string    required, in:cash_on_delivery
notes           string    nullable, max:1000
```

**Success Response**: Redirect to `customer.orders.show` with `$order->id`, with flash `order.placed`

**Error Responses**:
- Validation error → redirect back with errors
- Invalid coupon → redirect back with flash `coupon.invalid`
- Empty cart → redirect to `menu.index` with flash `checkout.empty_cart`

**Side Effects**:
1. `CouponService::validate($coupon_code)` if coupon provided
2. `OrderService::createFromCart($user, $addressId, $coupon, $paymentMethod, $notes)`
   - Creates `Order` record with financial snapshot
   - Creates `OrderItem` records with `unit_price` snapshot from `CartItem.unit_price`
   - Increments `coupon.times_used` atomically in same transaction
   - Clears the user's `Cart` (cascade deletes `CartItems`)
3. Flush `session('checkout.coupon_id')`

---

### POST `/customer/checkout/coupon`

**Name**: `customer.checkout.coupon`
**Controller**: `App\Http\Controllers\Customer\CheckoutController@applyCoupon`
**Auth**: Customer role required

**Request Body**:
```
coupon_code   string   required, max:50
```

**Success Response**: Redirect back with updated checkout totals (coupon stored in `session('checkout.coupon_id')`)

**Error Response**: Redirect back with flash `coupon.invalid` (code, reason: expired / exhausted / not found)

---

### DELETE `/customer/checkout/coupon`

**Name**: `customer.checkout.removeCoupon`
**Controller**: `App\Http\Controllers\Customer\CheckoutController@removeCoupon`
**Auth**: Customer role required

**Success Response**: Redirect back to checkout with coupon removed from session

---

## Order Routes

### GET `/customer/orders`

**Name**: `customer.orders.index`
**Controller**: `App\Http\Controllers\Customer\OrderController@index`
**Auth**: Customer role required

**Response**: Blade view `customer/orders/index.blade.php` (paginated, 10 per page)

**View Data**:
```php
['orders' => LengthAwarePaginator of Order (with address, orderItems.product)]
```

---

### GET `/customer/orders/{order}`

**Name**: `customer.orders.show`
**Controller**: `App\Http\Controllers\Customer\OrderController@show`
**Auth**: Customer role required; `OrderPolicy::view` checked

**Response**: Blade view `customer/orders/show.blade.php`

**View Data**:
```php
['order' => Order with address, orderItems.product, coupon]
```

---

## Route Registration Summary (`routes/web.php` additions)

```php
use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\AddressController;
use App\Http\Controllers\Customer\CheckoutController;
use App\Http\Controllers\Customer\OrderController;

Route::middleware(['auth', 'verified', 'role:customer'])
    ->prefix('customer')
    ->name('customer.')
    ->group(function () {

        // Cart
        Route::resource('cart', CartController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        // Addresses
        Route::resource('addresses', AddressController::class)
            ->except(['show']);

        // Checkout
        Route::get('checkout', [CheckoutController::class, 'index'])
            ->name('checkout.index');
        Route::post('checkout', [CheckoutController::class, 'store'])
            ->name('checkout.store');
        Route::post('checkout/coupon', [CheckoutController::class, 'applyCoupon'])
            ->name('checkout.coupon');
        Route::delete('checkout/coupon', [CheckoutController::class, 'removeCoupon'])
            ->name('checkout.removeCoupon');

        // Orders
        Route::resource('orders', OrderController::class)
            ->only(['index', 'show']);
    });
```

---

## Flash Message Keys

| Key | Usage |
|-----|-------|
| `cart.added` | Product added to cart (value: product name) |
| `cart.updated` | Cart item quantity updated |
| `cart.removed` | Cart item removed |
| `address.created` | New address saved |
| `address.updated` | Address updated |
| `address.deleted` | Address deleted |
| `address.has_orders` | Cannot delete; address has existing orders |
| `order.placed` | Order successfully placed |
| `checkout.empty_cart` | Attempted checkout with empty cart |
| `coupon.invalid` | Coupon rejected (value: reason string) |
| `coupon.applied` | Coupon applied successfully |
| `coupon.removed` | Coupon removed from checkout |

---

## Authorization Policies

| Policy | Covers |
|--------|--------|
| `App\Policies\CartItemPolicy` | `update`, `delete` — user owns the cart that owns the item |
| `App\Policies\AddressPolicy` | `update`, `delete` — user owns the address |
| `App\Policies\OrderPolicy` | `view` — user owns the order |
