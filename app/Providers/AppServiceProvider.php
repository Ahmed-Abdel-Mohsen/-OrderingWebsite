<?php

namespace App\Providers;

use App\Contracts\PaymentGateway;
use App\Events\OrderAssigned;
use App\Events\OrderStatusChanged;
use App\Listeners\BroadcastDeliveryQueueUpdate;
use App\Listeners\BroadcastKitchenQueueUpdate;
use App\Listeners\BroadcastNotificationReceived;
use App\Listeners\BroadcastOrderStatusUpdate;
use App\Listeners\MergeGuestCart;
use App\Listeners\SendOrderAssignedNotification;
use App\Listeners\SendOrderStatusNotifications;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Observers\CategoryObserver;
use App\Observers\ProductObserver;
use App\Policies\AddressPolicy;
use App\Policies\CartItemPolicy;
use App\Policies\CategoryPolicy;
use App\Policies\CouponPolicy;
use App\Policies\OrderPolicy;
use App\Policies\ProductPolicy;
use App\Policies\ReviewPolicy;
use App\Services\Gateways\StripeGateway;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, function () {
            return match (config('payments.default_provider')) {
                'stripe' => new StripeGateway,
                default => throw new \RuntimeException('Unsupported payment provider.'),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(CartItem::class, CartItemPolicy::class);
        Gate::policy(Address::class, AddressPolicy::class);
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(Coupon::class, CouponPolicy::class);
        Gate::policy(Review::class, ReviewPolicy::class);

        Product::observe(ProductObserver::class);
        Category::observe(CategoryObserver::class);

        Broadcast::routes(['middleware' => ['web', 'auth']]);

        Route::bind('cartItem', function (string $value) {
            return CartItem::query()
                ->whereHas('cart', fn ($query) => $query->where('user_id', auth()->id()))
                ->findOrFail($value);
        });

        Event::listen(Login::class, MergeGuestCart::class);
        Event::listen(OrderStatusChanged::class, SendOrderStatusNotifications::class);
        Event::listen(OrderStatusChanged::class, BroadcastOrderStatusUpdate::class);
        Event::listen(OrderStatusChanged::class, BroadcastKitchenQueueUpdate::class);
        Event::listen(OrderStatusChanged::class, BroadcastDeliveryQueueUpdate::class);
        Event::listen(OrderAssigned::class, SendOrderAssignedNotification::class);
        Event::listen(OrderAssigned::class, BroadcastDeliveryQueueUpdate::class);
        Event::listen(NotificationSent::class, BroadcastNotificationReceived::class);

        RateLimiter::for('login', function (Request $request) {
            $key = Str::transliterate(Str::lower($request->input('email')).'|'.$request->ip());

            return Limit::perMinute(5)->by($key);
        });

        RateLimiter::for('api-auth', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }
}
