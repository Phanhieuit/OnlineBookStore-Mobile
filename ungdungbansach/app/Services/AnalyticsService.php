<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    public function resolveDateRange(?string $period, ?string $startDate, ?string $endDate): array
    {
        if ($startDate || $endDate) {
            $start = $startDate ? Carbon::parse($startDate)->startOfDay() : Carbon::now()->subMonths(6)->startOfDay();
            $end = $endDate ? Carbon::parse($endDate)->endOfDay() : Carbon::now()->endOfDay();

            return [$start, $end, 'custom'];
        }

        return match ($period) {
            '7d' => [Carbon::now()->subDays(6)->startOfDay(), Carbon::now()->endOfDay(), '7d'],
            '30d' => [Carbon::now()->subDays(29)->startOfDay(), Carbon::now()->endOfDay(), '30d'],
            'this_month' => [Carbon::now()->startOfMonth(), Carbon::now()->endOfDay(), 'this_month'],
            'this_year' => [Carbon::now()->startOfYear(), Carbon::now()->endOfDay(), 'this_year'],
            'all' => [Carbon::create(2020, 1, 1)->startOfDay(), Carbon::now()->endOfDay(), 'all'],
            default => [Carbon::now()->subMonths(5)->startOfMonth(), Carbon::now()->endOfDay(), '6m'],
        };
    }

    public function getDashboardData(Carbon $start, Carbon $end): array
    {
        $customerRoleId = Role::where('name', Role::CUSTOMER)->value('id');

        $totalBooks = Book::count();
        $totalCategories = Category::count();
        $totalCustomers = User::where('role_id', $customerRoleId)->count();

        $ordersInRange = Order::whereBetween('ordered_at', [$start, $end]);
        $totalOrders = (clone $ordersInRange)->count();
        $totalRevenue = (float) (clone $ordersInRange)
            ->where('order_status', Order::STATUS_COMPLETED)
            ->sum('total_amount');
        $pendingOrders = Order::where('order_status', Order::STATUS_PENDING)->count();

        $lowStockBooks = Book::with('category')
            ->where('stock_quantity', '>', 0)
            ->where('stock_quantity', '<=', Book::LOW_STOCK_THRESHOLD)
            ->orderBy('stock_quantity')
            ->get();

        $outOfStockCount = Book::where('stock_quantity', 0)->count();

        $topSellingBooks = OrderDetail::query()
            ->select(
                'order_details.book_id',
                'books.code',
                'books.title',
                'books.sale_price',
                'books.stock_quantity',
                'books.cover_image',
                DB::raw('SUM(order_details.quantity) as total_sold'),
                DB::raw('SUM(order_details.line_total) as total_revenue')
            )
            ->join('orders', 'orders.id', '=', 'order_details.order_id')
            ->join('books', 'books.id', '=', 'order_details.book_id')
            ->where('orders.order_status', '!=', Order::STATUS_CANCELLED)
            ->whereBetween('orders.ordered_at', [$start, $end])
            ->groupBy(
                'order_details.book_id',
                'books.code',
                'books.title',
                'books.sale_price',
                'books.stock_quantity',
                'books.cover_image'
            )
            ->orderByDesc('total_sold')
            ->limit(5)
            ->get();

        $monthlyRaw = Order::query()
            ->select(
                DB::raw("DATE_FORMAT(ordered_at, '%Y-%m') as ym"),
                DB::raw('COUNT(*) as order_count'),
                DB::raw("SUM(CASE WHEN order_status = 'completed' THEN total_amount ELSE 0 END) as revenue")
            )
            ->whereBetween('ordered_at', [$start, $end])
            ->groupBy('ym')
            ->orderBy('ym')
            ->get()
            ->keyBy('ym');

        // Build continuous monthly series across selected window (up to 12 months)
        $monthlyLabels = [];
        $monthlyRevenue = [];
        $monthlyOrders = [];

        $cursor = $start->copy()->startOfMonth();
        $endMonth = $end->copy()->startOfMonth();
        $monthsCount = 0;
        while ($cursor->lte($endMonth) && $monthsCount < 24) {
            $ym = $cursor->format('Y-m');
            $monthlyLabels[] = 'T' . $cursor->format('m/Y');
            $monthlyRevenue[] = isset($monthlyRaw[$ym]) ? (float) $monthlyRaw[$ym]->revenue : 0;
            $monthlyOrders[] = isset($monthlyRaw[$ym]) ? (int) $monthlyRaw[$ym]->order_count : 0;
            $cursor->addMonth();
            $monthsCount++;
        }

        $statusCountsRaw = Order::query()
            ->select('order_status', DB::raw('COUNT(*) as total'))
            ->whereBetween('ordered_at', [$start, $end])
            ->groupBy('order_status')
            ->pluck('total', 'order_status');

        $statusLabels = [];
        $statusValues = [];
        foreach (Order::statusLabels() as $key => $label) {
            $statusLabels[] = $label;
            $statusValues[] = (int) ($statusCountsRaw[$key] ?? 0);
        }

        $recentOrders = Order::with('user')
            ->orderByDesc('ordered_at')
            ->limit(6)
            ->get();

        return [
            'kpis' => [
                'total_books' => $totalBooks,
                'total_categories' => $totalCategories,
                'total_customers' => $totalCustomers,
                'total_orders' => $totalOrders,
                'total_revenue' => $totalRevenue,
                'pending_orders' => $pendingOrders,
                'low_stock_count' => $lowStockBooks->count(),
                'out_of_stock_count' => $outOfStockCount,
                'best_seller' => $topSellingBooks->first(),
            ],
            'low_stock_books' => $lowStockBooks->take(5),
            'top_selling_books' => $topSellingBooks,
            'recent_orders' => $recentOrders,
            'charts' => [
                'monthly_labels' => $monthlyLabels,
                'monthly_revenue' => $monthlyRevenue,
                'monthly_orders' => $monthlyOrders,
                'top_book_labels' => $topSellingBooks->pluck('title')->map(fn ($t) => mb_strimwidth($t, 0, 26, '...'))->values()->all(),
                'top_book_sold' => $topSellingBooks->pluck('total_sold')->map(fn ($v) => (int) $v)->values()->all(),
                'status_labels' => $statusLabels,
                'status_values' => $statusValues,
            ],
        ];
    }

    public function getReportData(Carbon $start, Carbon $end): array
    {
        $completedOrders = Order::where('order_status', Order::STATUS_COMPLETED)
            ->whereBetween('ordered_at', [$start, $end]);

        $totalRevenue = (float) (clone $completedOrders)->sum('total_amount');
        $completedCount = (clone $completedOrders)->count();
        $totalOrders = Order::whereBetween('ordered_at', [$start, $end])->count();
        $cancelledOrders = Order::where('order_status', Order::STATUS_CANCELLED)
            ->whereBetween('ordered_at', [$start, $end])
            ->count();

        $totalBooksSold = (int) OrderDetail::query()
            ->join('orders', 'orders.id', '=', 'order_details.order_id')
            ->where('orders.order_status', Order::STATUS_COMPLETED)
            ->whereBetween('orders.ordered_at', [$start, $end])
            ->sum('order_details.quantity');

        $topBooks = OrderDetail::query()
            ->select(
                'books.id',
                'books.code',
                'books.title',
                'categories.name as category_name',
                'books.stock_quantity',
                'books.sale_price',
                DB::raw('SUM(order_details.quantity) as total_sold'),
                DB::raw('SUM(order_details.line_total) as revenue')
            )
            ->join('orders', 'orders.id', '=', 'order_details.order_id')
            ->join('books', 'books.id', '=', 'order_details.book_id')
            ->join('categories', 'categories.id', '=', 'books.category_id')
            ->where('orders.order_status', Order::STATUS_COMPLETED)
            ->whereBetween('orders.ordered_at', [$start, $end])
            ->groupBy('books.id', 'books.code', 'books.title', 'categories.name', 'books.stock_quantity', 'books.sale_price')
            ->orderByDesc('total_sold')
            ->limit(10)
            ->get();

        $topCustomers = Order::query()
            ->select(
                'users.id',
                'users.name',
                'users.email',
                'users.phone',
                DB::raw('COUNT(orders.id) as orders_count'),
                DB::raw('SUM(orders.total_amount) as total_spent')
            )
            ->join('users', 'users.id', '=', 'orders.user_id')
            ->where('orders.order_status', Order::STATUS_COMPLETED)
            ->whereBetween('orders.ordered_at', [$start, $end])
            ->groupBy('users.id', 'users.name', 'users.email', 'users.phone')
            ->orderByDesc('total_spent')
            ->limit(10)
            ->get();

        $inventorySummary = [
            'total_titles' => Book::count(),
            'total_units' => (int) Book::sum('stock_quantity'),
            'inventory_cost_value' => (float) Book::sum(DB::raw('stock_quantity * import_price')),
            'inventory_retail_value' => (float) Book::sum(DB::raw('stock_quantity * sale_price')),
            'low_stock_count' => Book::where('stock_quantity', '>', 0)->where('stock_quantity', '<=', Book::LOW_STOCK_THRESHOLD)->count(),
            'out_of_stock_count' => Book::where('stock_quantity', 0)->count(),
        ];

        $dailyRevenue = Order::query()
            ->select(
                DB::raw("DATE(ordered_at) as order_date"),
                DB::raw('COUNT(*) as order_count'),
                DB::raw("SUM(CASE WHEN order_status = 'completed' THEN total_amount ELSE 0 END) as revenue")
            )
            ->whereBetween('ordered_at', [$start, $end])
            ->groupBy('order_date')
            ->orderBy('order_date')
            ->get();

        return [
            'summary' => [
                'total_revenue' => $totalRevenue,
                'total_orders' => $totalOrders,
                'completed_orders' => $completedCount,
                'cancelled_orders' => $cancelledOrders,
                'total_books_sold' => $totalBooksSold,
                'avg_order_value' => $completedCount > 0 ? round($totalRevenue / $completedCount, 0) : 0,
            ],
            'top_books' => $topBooks,
            'top_customers' => $topCustomers,
            'inventory_summary' => $inventorySummary,
            'daily_revenue' => $dailyRevenue,
        ];
    }
}
