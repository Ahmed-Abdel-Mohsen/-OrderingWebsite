<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    private const DASHBOARD_TTL = 300;

    private const REPORT_TTL = 600;

    public static function invalidateCache(): void
    {
        $version = (int) Cache::get('analytics.cache_version', 0) + 1;
        Cache::put('analytics.cache_version', $version, now()->addYear());
    }

    /**
     * @return array<string, mixed>
     */
    public function getDashboardMetrics(?Carbon $from = null, ?Carbon $to = null): array
    {
        $key = $this->cacheKey('dashboard', $from?->toDateString(), $to?->toDateString());

        return Cache::remember($key, self::DASHBOARD_TTL, function () use ($from, $to) {
            $today = now()->toDateString();
            $monthStart = now()->startOfMonth();
            $monthEnd = now()->endOfMonth();

            return [
                'dailySales' => $this->sumRevenue(
                    Carbon::parse($today)->startOfDay(),
                    Carbon::parse($today)->endOfDay()
                ),
                'monthlyRevenue' => $this->sumRevenue($monthStart, $monthEnd),
                'activeOrders' => Order::query()
                    ->whereNotIn('status', [OrderStatus::Delivered, OrderStatus::Cancelled])
                    ->count(),
                'customerCount' => User::role('customer')->count(),
                'topProducts' => $this->topProducts($from, $to, 5),
            ];
        });
    }

    /**
     * @return array{labels: list<string>, values: list<float>}
     */
    public function getRevenueTrend(?Carbon $from, ?Carbon $to, string $groupBy = 'day'): array
    {
        [$from, $to] = $this->resolveRange($from, $to);
        $key = $this->cacheKey('revenue', $from->toDateString(), $to->toDateString(), $groupBy);

        return Cache::remember($key, self::REPORT_TTL, function () use ($from, $to, $groupBy) {
            $format = match ($groupBy) {
                'week' => '%Y-%u',
                'month' => '%Y-%m',
                default => '%Y-%m-%d',
            };

            $rows = DB::table('orders')
                ->selectRaw("DATE_FORMAT(created_at, '{$format}') as period, SUM(total) as revenue")
                ->where('status', '!=', OrderStatus::Cancelled->value)
                ->whereBetween('created_at', [$from, $to])
                ->groupBy('period')
                ->orderBy('period')
                ->get();

            return [
                'labels' => $rows->pluck('period')->all(),
                'values' => $rows->pluck('revenue')->map(fn ($v) => (float) $v)->all(),
                'tableRows' => $rows->map(fn ($row) => [
                    'period' => $row->period,
                    'revenue' => (float) $row->revenue,
                ])->all(),
            ];
        });
    }

    /**
     * @return array{labels: list<string>, values: list<int>, tableRows: list<array<string, mixed>>}
     */
    public function getOrderTrend(?Carbon $from, ?Carbon $to, string $groupBy = 'day'): array
    {
        [$from, $to] = $this->resolveRange($from, $to);
        $key = $this->cacheKey('orders', $from->toDateString(), $to->toDateString(), $groupBy);

        return Cache::remember($key, self::REPORT_TTL, function () use ($from, $to, $groupBy) {
            $format = match ($groupBy) {
                'week' => '%Y-%u',
                'month' => '%Y-%m',
                default => '%Y-%m-%d',
            };

            $rows = DB::table('orders')
                ->selectRaw("DATE_FORMAT(created_at, '{$format}') as period, COUNT(*) as order_count")
                ->whereBetween('created_at', [$from, $to])
                ->groupBy('period')
                ->orderBy('period')
                ->get();

            return [
                'labels' => $rows->pluck('period')->all(),
                'values' => $rows->pluck('order_count')->map(fn ($v) => (int) $v)->all(),
                'tableRows' => $rows->map(fn ($row) => [
                    'period' => $row->period,
                    'order_count' => (int) $row->order_count,
                ])->all(),
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function getCustomerInsights(?Carbon $from, ?Carbon $to): array
    {
        [$from, $to] = $this->resolveRange($from, $to);
        $key = $this->cacheKey('customers', $from->toDateString(), $to->toDateString());

        return Cache::remember($key, self::REPORT_TTL, function () use ($from, $to) {
            $totalCustomers = User::role('customer')->count();
            $newCustomers = User::role('customer')
                ->whereBetween('created_at', [$from, $to])
                ->count();

            $customersWithOrders = DB::table('orders')
                ->where('status', '!=', OrderStatus::Cancelled->value)
                ->whereBetween('created_at', [$from, $to])
                ->distinct('user_id')
                ->count('user_id');

            $repeatCustomers = DB::table('orders')
                ->select('user_id')
                ->where('status', '!=', OrderStatus::Cancelled->value)
                ->whereBetween('created_at', [$from, $to])
                ->groupBy('user_id')
                ->havingRaw('COUNT(*) > 1')
                ->get()
                ->count();

            $repeatRate = $customersWithOrders > 0
                ? round(($repeatCustomers / $customersWithOrders) * 100, 1)
                : 0.0;

            return [
                'totalCustomers' => $totalCustomers,
                'newCustomers' => $newCustomers,
                'repeatOrderRate' => $repeatRate,
            ];
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getProductPerformance(?Carbon $from, ?Carbon $to): array
    {
        [$from, $to] = $this->resolveRange($from, $to);
        $key = $this->cacheKey('products', $from->toDateString(), $to->toDateString());

        return Cache::remember($key, self::REPORT_TTL, function () use ($from, $to) {
            return DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->join('products', 'products.id', '=', 'order_items.product_id')
                ->leftJoin('reviews', function ($join) {
                    $join->on('reviews.product_id', '=', 'products.id')
                        ->where('reviews.is_visible', true);
                })
                ->where('orders.status', '!=', OrderStatus::Cancelled->value)
                ->whereBetween('orders.created_at', [$from, $to])
                ->groupBy('products.id', 'products.name')
                ->selectRaw('products.name, SUM(order_items.quantity) as total_quantity, SUM(order_items.quantity * order_items.unit_price) as revenue, AVG(reviews.rating) as average_rating')
                ->orderByDesc('total_quantity')
                ->get()
                ->map(fn ($row) => [
                    'name' => $row->name,
                    'total_quantity' => (int) $row->total_quantity,
                    'revenue' => (float) $row->revenue,
                    'average_rating' => $row->average_rating ? round((float) $row->average_rating, 1) : null,
                ])
                ->all();
        });
    }

    /**
     * @return Collection<int, object>
     */
    private function topProducts(?Carbon $from, ?Carbon $to, int $limit): Collection
    {
        [$from, $to] = $this->resolveRange($from, $to);

        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->whereBetween('orders.created_at', [$from, $to])
            ->groupBy('products.id', 'products.name')
            ->selectRaw('products.name, SUM(order_items.quantity) as quantity_sold')
            ->orderByDesc('quantity_sold')
            ->limit($limit)
            ->get();
    }

    private function sumRevenue(Carbon $from, Carbon $to): float
    {
        return (float) Order::query()
            ->where('status', '!=', OrderStatus::Cancelled)
            ->whereBetween('created_at', [$from, $to])
            ->sum('total');
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolveRange(?Carbon $from, ?Carbon $to): array
    {
        $to = $to ?? now()->endOfDay();
        $from = $from ?? now()->subDays(30)->startOfDay();

        return [$from, $to];
    }

    private function cacheKey(string $name, ?string ...$parts): string
    {
        $version = Cache::get('analytics.cache_version', 0);

        return 'analytics.v'.$version.'.'.$name.'.'.implode('.', array_filter($parts));
    }
}
