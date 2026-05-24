<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\PlaceOrderRequest;
use App\Models\Coupon;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\CouponService;
use App\Services\OrderService;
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

        $coupon = null;

        if ($request->filled('coupon_code')) {
            try {
                $coupon = $this->couponService->validate($request->input('coupon_code'));
            } catch (ValidationException) {
                return back()->with('coupon.invalid', __('Invalid coupon code.'));
            }
        } elseif ($couponId = session('checkout.coupon_id')) {
            $coupon = Coupon::find($couponId);
        }

        $order = $this->orderService->createFromCart(
            $user,
            (int) $request->validated('address_id'),
            $coupon,
            $request->validated('payment_method'),
            $request->validated('notes'),
        );

        session()->forget('checkout.coupon_id');

        return redirect()
            ->route('customer.orders.show', $order)
            ->with('order.placed', true);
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
}
