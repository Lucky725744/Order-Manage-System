<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\SystemOptionsService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __invoke(Request $request, SystemOptionsService $options)
    {
        $filters = $this->validateRequest($request, [
            'timeframe' => ['sometimes', 'string', 'in:day,week,month'],
        ]);
        $timeframe = $filters['timeframe'] ?? 'day';
        $user = $request->user();
        $orders = Order::query()->when($user->hasRole('staff'), fn ($query) => $query->where('assigned_to', $user->id));
        $statusCounts = (clone $orders)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $revenueOrders = (clone $orders)->where('status', '!=', 'cancelled');
        $revenue = (float) (clone $revenueOrders)->sum('total_amount');
        $revenueOrderCount = (clone $revenueOrders)->count();
        $trend = $this->revenueTrend($revenueOrders, $timeframe);

        return ApiResponse::success([
            'metrics' => [
                'total_orders' => (clone $orders)->count(),
                'pending_orders' => (int) ($statusCounts['pending'] ?? 0),
                'confirmed_orders' => (int) ($statusCounts['confirmed'] ?? 0),
                'processing_orders' => (int) ($statusCounts['processing'] ?? 0),
                'completed_orders' => (int) ($statusCounts['completed'] ?? 0),
                'cancelled_orders' => (int) ($statusCounts['cancelled'] ?? 0),
                'total_revenue' => $revenue,
                'average_order_value' => $revenueOrderCount ? $revenue / $revenueOrderCount : 0,
                'total_customers' => Customer::query()->count(),
                'total_products' => Product::query()->count(),
            ],
            'currency' => $options->currencyCode(),
            'currency_config' => $options->currency(),
            'status_distribution' => collect($options->orderStatusValues())->map(fn (string $status) => [
                'status' => $status,
                'count' => (int) ($statusCounts[$status] ?? 0),
            ])->values(),
            'revenue_trend' => ['timeframe' => $timeframe, 'points' => $trend],
            'recent_orders' => (clone $orders)->with('customer:id,name')
                ->latest('order_date')
                ->limit(5)
                ->get(['id', 'order_number', 'customer_id', 'order_date', 'status', 'total_amount', 'currency']),
        ], 'Dashboard retrieved successfully');
    }

    private function revenueTrend($orders, string $timeframe): array
    {
        $now = Carbon::now(config('app.timezone'));

        if ($timeframe === 'day') {
            $start = $now->copy()->startOfDay();
            $hourExpr = $orders->getConnection()->getDriverName() === 'sqlite'
                ? "CAST(strftime('%H', order_date) AS INTEGER)"
                : 'HOUR(order_date)';
            $rows = (clone $orders)
                ->whereBetween('order_date', [$start, $now])
                ->selectRaw("{$hourExpr} as bucket, SUM(total_amount) as revenue")
                ->groupBy('bucket')
                ->get()
                ->keyBy(fn ($row) => (int) $row->bucket);

            return collect(range(0, $now->hour))->map(fn (int $hour) => [
                'label' => sprintf('%02d:00', $hour),
                'value' => (float) ($rows[$hour]->revenue ?? 0),
            ])->all();
        }

        if ($timeframe === 'week') {
            $start = $now->copy()->subDays(6)->startOfDay();
            $days = 7;
        } else {
            $start = $now->copy()->startOfMonth();
            $days = $now->day;
        }

        $rows = (clone $orders)
            ->whereBetween('order_date', [$start, $now])
            ->selectRaw('DATE(order_date) as bucket, SUM(total_amount) as revenue')
            ->groupBy('bucket')
            ->get()
            ->keyBy(fn ($row) => (string) $row->bucket);

        return collect(range(0, $days - 1))->map(function (int $offset) use ($start, $rows, $timeframe) {
            $date = $start->copy()->addDays($offset);
            $key = $date->toDateString();

            return [
                'label' => $timeframe === 'week' ? $date->format('D') : $date->format('j'),
                'date' => $key,
                'value' => (float) ($rows[$key]->revenue ?? 0),
            ];
        })->all();
    }
}
