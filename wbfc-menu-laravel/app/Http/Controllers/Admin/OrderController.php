<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = trim((string) $request->query('status', 'all'));
        $keyword = trim((string) $request->query('q', ''));

        $orders = Order::with('items')
            ->when($statusFilter !== '' && $statusFilter !== 'all', fn ($q) => $q->where('status', $statusFilter))
            ->when($keyword !== '', function ($q) use ($keyword): void {
                $like = '%' . $keyword . '%';
                $q->where('order_code', 'like', $like)
                    ->orWhere('customer_name', 'like', $like)
                    ->orWhere('table_number', 'like', $like);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $orderStats = [
            'total' => Order::count(),
            'pending' => Order::where('status', 'pending_payment')->count(),
            'paid' => Order::where('status', 'paid')->count(),
            'completed' => Order::where('status', 'completed')->count(),
        ];

        return view('admin.orders.index', [
            'orders' => $orders,
            'orderStats' => $orderStats,
            'statusFilter' => $statusFilter,
            'keyword' => $keyword,
        ]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending_payment,paid,completed,cancelled'],
        ]);

        $order->update(['status' => $validated['status']]);

        return back()->with('success', 'Status pesanan "' . $order->order_code . '" diperbarui menjadi ' . $order->status_label . '.');
    }
}
