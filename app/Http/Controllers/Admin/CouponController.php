<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCouponRequest;
use App\Http\Requests\Admin\UpdateCouponRequest;
use App\Models\Coupon;
use App\Services\CouponService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function __construct(private CouponService $couponService) {}

    public function index(): View
    {
        $this->authorize('viewAny', Coupon::class);

        $coupons = Coupon::query()->orderByDesc('created_at')->paginate(15);

        return view('admin.coupons.index', compact('coupons'));
    }

    public function create(): View
    {
        $this->authorize('create', Coupon::class);

        return view('admin.coupons.create');
    }

    public function store(StoreCouponRequest $request): RedirectResponse
    {
        $this->authorize('create', Coupon::class);

        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $this->couponService->create($data);

        return redirect()
            ->route('admin.coupons.index')
            ->with('coupon.created', __('Coupon created successfully.'));
    }

    public function edit(Coupon $coupon): View
    {
        $this->authorize('update', $coupon);

        return view('admin.coupons.edit', compact('coupon'));
    }

    public function update(UpdateCouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $this->authorize('update', $coupon);

        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $this->couponService->update($coupon, $data);

        return redirect()
            ->route('admin.coupons.index')
            ->with('coupon.updated', __('Coupon updated successfully.'));
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $this->authorize('delete', $coupon);

        $coupon->delete();

        return redirect()
            ->route('admin.coupons.index')
            ->with('coupon.deleted', __('Coupon deleted successfully.'));
    }
}
