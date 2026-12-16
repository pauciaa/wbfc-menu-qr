<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\StoreSetting;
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

    public function updatePpnSetting(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ppn_rate' => ['required', 'numeric', 'min:0', 'max:100'],
        ], [
            'ppn_rate.required' => 'Besaran PPN (%) wajib diisi.',
            'ppn_rate.numeric' => 'Besaran PPN harus berupa angka.',
            'ppn_rate.min' => 'Besaran PPN minimal 0%.',
            'ppn_rate.max' => 'Besaran PPN maksimal 100%.',
        ]);

        $enabled = $request->boolean('ppn_enabled');
        $rate = round((float) $validated['ppn_rate'], 2);

        StoreSetting::setValue('ppn_enabled', $enabled ? '1' : '0');
        StoreSetting::setValue('ppn_rate', $rate);

        $statusText = $enabled
            ? 'PPN aktif sebesar ' . StoreSetting::formatRate($rate) . '%'
            : 'PPN dinonaktifkan (0%)';

        return back()->with('success', 'Pengaturan pajak berhasil disimpan: ' . $statusText . '.');
    }
}
