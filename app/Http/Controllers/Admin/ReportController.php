<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AnalyticsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(private AnalyticsService $analyticsService) {}

    public function revenue(Request $request): View
    {
        [$from, $to, $groupBy, $filters] = $this->parseFilters($request);
        $data = $this->analyticsService->getRevenueTrend($from, $to, $groupBy);

        return view('admin.reports.revenue', [
            'reportTitle' => __('Revenue Report'),
            'chartData' => $data,
            'tableRows' => $data['tableRows'] ?? [],
            'filters' => $filters,
        ]);
    }

    public function orders(Request $request): View
    {
        [$from, $to, $groupBy, $filters] = $this->parseFilters($request);
        $data = $this->analyticsService->getOrderTrend($from, $to, $groupBy);

        return view('admin.reports.orders', [
            'reportTitle' => __('Order Trends'),
            'chartData' => $data,
            'tableRows' => $data['tableRows'] ?? [],
            'filters' => $filters,
        ]);
    }

    public function customers(Request $request): View
    {
        [$from, $to, , $filters] = $this->parseFilters($request);
        $insights = $this->analyticsService->getCustomerInsights($from, $to);

        return view('admin.reports.customers', [
            'reportTitle' => __('Customer Insights'),
            'insights' => $insights,
            'filters' => $filters,
        ]);
    }

    public function products(Request $request): View
    {
        [$from, $to, , $filters] = $this->parseFilters($request);
        $rows = $this->analyticsService->getProductPerformance($from, $to);

        return view('admin.reports.products', [
            'reportTitle' => __('Product Performance'),
            'tableRows' => $rows,
            'filters' => $filters,
        ]);
    }

    /**
     * @return array{0: ?Carbon, 1: ?Carbon, 2: string, 3: array<string, mixed>}
     */
    private function parseFilters(Request $request): array
    {
        $from = $request->filled('from') ? Carbon::parse($request->input('from'))->startOfDay() : null;
        $to = $request->filled('to') ? Carbon::parse($request->input('to'))->endOfDay() : null;
        $groupBy = in_array($request->input('group_by'), ['day', 'week', 'month'], true)
            ? $request->input('group_by')
            : 'day';

        return [
            $from,
            $to,
            $groupBy,
            [
                'from' => $request->input('from'),
                'to' => $request->input('to'),
                'group_by' => $groupBy,
            ],
        ];
    }
}
