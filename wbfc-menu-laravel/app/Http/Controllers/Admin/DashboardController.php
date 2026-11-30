<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CoffeeOrigin;
use App\Models\Menu;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $keyword = trim((string) $request->query('q', ''));
        $selectedCategory = trim((string) $request->query('category', ''));
        $stockFilter = trim((string) $request->query('stock', 'all'));

        $categories = Category::withCount('menus')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $menus = Menu::with(['category', 'coffeeOrigin'])
            ->search($keyword)
            ->when($selectedCategory !== '', function ($query) use ($selectedCategory): void {
                $query->whereHas('category', fn ($q) => $q->where('slug', $selectedCategory));
            })
            ->when($stockFilter === 'available', fn ($query) => $query->where('is_available', true))
            ->when($stockFilter === 'unavailable', fn ($query) => $query->where('is_available', false))
            ->orderByDesc('updated_at')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        // Antrean pesanan pelanggan untuk panel ACC kasir di samping (prioritaskan Menunggu Bayar di atas)
        $recentOrders = Order::with('items')
            ->orderByRaw("CASE status WHEN 'pending_payment' THEN 0 WHEN 'paid' THEN 1 WHEN 'completed' THEN 2 ELSE 3 END")
            ->latest()
            ->take(15)
            ->get();

        $stats = [
            'total_menus' => Menu::count(),
            'available_menus' => Menu::where('is_available', true)->count(),
            'out_of_stock_menus' => Menu::where('is_available', false)->count(),
            'total_categories' => Category::count(),
            'total_origins' => CoffeeOrigin::count(),
            'papua_v60_menus' => Menu::whereNotNull('coffee_origin_id')->count(),
            'pending_orders' => Order::where('status', 'pending_payment')->count(),
            'total_orders' => Order::count(),
        ];

        return view('admin.dashboard', [
            'stats' => $stats,
            'categories' => $categories,
            'menus' => $menus,
            'recentOrders' => $recentOrders,
            'keyword' => $keyword,
            'selectedCategory' => $selectedCategory,
            'stockFilter' => $stockFilter,
        ]);
    }
}
