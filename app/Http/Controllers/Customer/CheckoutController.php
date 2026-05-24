<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\PlaceOrderRequest;
use App\Models\Coupon;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\CouponService;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private CartService $cartService,
        private CouponService $couponService,
        private CheckoutService $checkoutService,
        private OrderService $orderService,
        private PaymentService $paymentService,
    ) {}

    public function index(): View|RedirectResponse
    {
        $user = auth()->user();

        if ($this->cartService->getItems($user)->isEmpty()) {
            return redirect()
                ->route('menu.index')
                ->with('checkout.empty_cart', true);
        }

        $coupon = $this->resolveSessionCoupon();
        $summary = $this->checkoutService->buildSummary($user, $coupon);
        $cartItems = $this->cartService->getItems($user);
        $addresses = $user->addresses()->latest()->get();

        return view('customer.checkout.index', [
            'cartItems' => $cartItems,
            'addresses' => $addresses,
            'subtotal' => $summary['subtotal'],
            'deliveryFee' => $summary['deliveryFee'],
            'discount' => $summary['discount'],
            'total' => $summary['total'],
            'coupon' => $coupon,
        ]);
    }

    public function store(PlaceOrderRequest $request): RedirectResponse
    {
        $user = auth()->user();

        if ($this->cartService->getItems($user)->isEmpty()) {
            return redirect()
                ->route('menu.index')
                ->with('checkout.empty_cart', true);
        }

        $coupon = $this->resolveCoupon($request);

        $order = $this->orderService->createFromCart(
            $user,
            (int) $request->validated('address_id'),
            $coupon,
            $request->validated('payment_method'),
            $request->validated('notes'),
        );

        session()->forget('checkout.coupon_id');

        if ($request->validated('payment_method') === 'stripe') {
            $redirectUrl = $this->paymentService->initiatePayment($order);

            return redirect()->away($redirectUrl);
        }

        return redirect()
            ->route('customer.orders.show', $order)
            ->with('order.placed', true);
    }

    public function stripeSuccess(Request $request): RedirectResponse
    {
        $request->validate([
            'session_id' => ['required', 'string'],
        ]);

        $order = $this->paymentService->confirmPayment(
            $request->string('session_id')->toString(),
            auth()->id(),
        );

        return redirect()
            ->route('customer.orders.show', $order)
            ->with('order.placed', true)
            ->with('payment.success', true);
    }

    public function stripeCancel(Request $request): RedirectResponse
    {
        if ($request->filled('order_id')) {
            Order::query()
                ->where('user_id', auth()->id())
                ->whereKey($request->integer('order_id'))
                ->where('payment_method', 'stripe')
                ->where('payment_status', PaymentStatus::Pending)
                ->update(['payment_status' => PaymentStatus::Failed]);
        }

        return redirect()
            ->route('customer.checkout.index')
            ->with('payment.cancelled', __('Payment was cancelled. You can retry with card payment or choose cash on delivery.'));
    }

    public function applyCoupon(Request $request): RedirectResponse
    {
        $request->validate([
            'coupon_code' => ['required', 'string', 'max:50'],
        ]);

        try {
            $coupon = $this->couponService->validate($request->input('coupon_code'));
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?? __('Invalid coupon code.');

            return back()->with('coupon.invalid', $message);
        }

        session(['checkout.coupon_id' => $coupon->id]);

        return back()->with('coupon.applied', $coupon->code);
    }

    public function removeCoupon(): RedirectResponse
    {
        session()->forget('checkout.coupon_id');

        return back()->with('coupon.removed', true);
    }

    private function resolveSessionCoupon(): ?Coupon
    {
        $couponId = session('checkout.coupon_id');

        if (! $couponId) {
            return null;
        }

        return Coupon::find($couponId);
    }

    private function resolveCoupon(PlaceOrderRequest $request): ?Coupon
    {
        if ($request->filled('coupon_code')) {
            try {
                return $this->couponService->validate($request->input('coupon_code'));
            } catch (ValidationException) {
                throw ValidationException::withMessages([
                    'coupon_code' => [__('Invalid coupon code.')],
                ]);
            }
        }

        if ($couponId = session('checkout.coupon_id')) {
            return Coupon::find($couponId);
        }

        return null;
    }
}
