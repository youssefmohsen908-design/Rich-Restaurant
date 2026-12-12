<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Complaint;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $tz = config('app.timezone');
        $days = collect(range(6, 0))->map(fn ($i) => now($tz)->subDays($i)->startOfDay());

        // Last 7 days: one grouped query (orders + paid revenue per day). Nothing is loaded into PHP memory,
        // so the dashboard stays fast with millions of orders.
        $perDay = Order::where('created_at', '>=', $days->first())
            ->selectRaw("DATE(created_at) as day, COUNT(*) as cnt, COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN total ELSE 0 END), 0) as revenue")
            ->groupBy('day')
            ->get()
            ->keyBy(fn ($row) => (string) $row->day);

        $chart = $days->map(function ($day) use ($perDay) {
            $row = $perDay->get($day->format('Y-m-d'));

            return [
                'label' => $day->locale('ar')->translatedFormat('D'),
                'date' => $day->format('d/m'),
                'orders' => (int) ($row->cnt ?? 0),
                'revenue' => (float) ($row->revenue ?? 0),
            ];
        });

        $statusCounts = Order::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.dashboard', [
            'ordersCount' => (int) $statusCounts->sum(),
            'todayOrders' => Order::where('created_at', '>=', now($tz)->startOfDay())->count(),
            'pendingOrders' => (int) ($statusCounts['pending'] ?? 0),
            'productsCount' => Product::count(),
            'customersCount' => User::where('role', 'customer')->where('is_admin', false)->count(),
            'openComplaints' => Complaint::where('status', 'open')->count(),
            'revenue' => Order::where('payment_status', 'paid')->sum('total'),
            'statusCounts' => $statusCounts,
            'chart' => $chart,
            'chartMax' => max(1, (int) $chart->max('orders')),
            'latestOrders' => Order::latest()->limit(6)->get(),
            'latestComplaints' => Complaint::with('user')->where('status', '!=', 'resolved')->latest()->limit(5)->get(),
            'lowStock' => Product::whereNotNull('stock_quantity')->where('stock_quantity', '<=', 5)->orderBy('stock_quantity')->limit(5)->get(),
        ]);
    }

    public function activity(): View
    {
        return view('admin.activity', ['logs' => ActivityLog::with('user')->latest()->paginate(50)]);
    }
}
