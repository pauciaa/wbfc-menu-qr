@extends('layouts.admin')

@section('title', 'Pesanan Kasir (QR Order)')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Pesanan Masuk (QR Order Code)</h1>
        <p class="page-subtitle">Pantau kode pesanan pelanggan dari meja dan perbarui status pembayaran di kasir WBFC Bandung.</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary">&larr; Dashboard</a>
</div>

<section class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total Pesanan</div>
        <div class="stat-value">{{ $orderStats['total'] }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Menunggu Bayar</div>
        <div class="stat-value red">{{ $orderStats['pending'] }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Sudah Dibayar</div>
        <div class="stat-value amber">{{ $orderStats['paid'] }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Selesai</div>
        <div class="stat-value green">{{ $orderStats['completed'] }}</div>
    </div>
</section>

<section class="panel-card">
    <div style="display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 16px;">
        <h2 style="margin: 0; font-size: 1.08rem;">Daftar Pesanan Pelanggan</h2>

        <form action="{{ route('admin.orders.index') }}" method="GET" style="display: flex; gap: 8px; flex-wrap: wrap;">
            <input type="search" name="q" value="{{ $keyword }}" class="input-control" style="width: 220px;" placeholder="Cari kode order / nama / meja...">
            <select name="status" class="select-control" style="width: 170px;" onchange="this.form.submit()">
                <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Semua Status</option>
                <option value="pending_payment" {{ $statusFilter === 'pending_payment' ? 'selected' : '' }}>Menunggu Bayar</option>
                <option value="paid" {{ $statusFilter === 'paid' ? 'selected' : '' }}>Sudah Dibayar</option>
                <option value="completed" {{ $statusFilter === 'completed' ? 'selected' : '' }}>Selesai</option>
                <option value="cancelled" {{ $statusFilter === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
            </select>
            <button type="submit" class="btn btn-secondary btn-sm">Cari</button>
        </form>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode Pesanan</th>
                    <th>Pelanggan &amp; Meja</th>
                    <th>Item Pesanan</th>
                    <th>Total</th>
                    <th>Status Pembayaran</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td>
                            <a href="{{ route('order.show', $order) }}" target="_blank" style="font-weight: 800; color: var(--text-primary); text-decoration: underline; text-decoration-color: var(--accent);">
                                {{ $order->order_code }}
                            </a>
                            <div class="form-hint">{{ $order->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</div>
                        </td>
                        <td>
                            <div style="font-weight: 700;">{{ $order->customer_name }}</div>
                            <div class="form-hint">
                                {{ $order->table_number ? 'Meja ' . $order->table_number : 'Dine In' }}
                                @if($order->customer_phone)
                                    • +62{{ $order->customer_phone }}
                                @endif
                            </div>
                        </td>
                        <td>
                            @foreach($order->items as $item)
                                <div style="font-size: 0.82rem;">
                                    <strong>{{ $item->quantity }}x</strong> {{ $item->menu_name }}
                                    @if($item->serving_option)
                                        <span style="color: var(--text-muted);">({{ $item->serving_option }})</span>
                                    @endif
                                </div>
                            @endforeach
                        </td>
                        <td><strong>{{ $order->formatted_total }}</strong></td>
                        <td>
                            <form action="{{ route('admin.orders.update-status', $order) }}" method="POST" style="display: flex; gap: 6px; align-items: center;">
                                @csrf
                                @method('PATCH')
                                <select name="status" class="select-control" style="padding: 6px 8px; width: 165px; font-size: 0.8rem;">
                                    <option value="pending_payment" {{ $order->status === 'pending_payment' ? 'selected' : '' }}>Menunggu Bayar</option>
                                    <option value="paid" {{ $order->status === 'paid' ? 'selected' : '' }}>Sudah Dibayar</option>
                                    <option value="completed" {{ $order->status === 'completed' ? 'selected' : '' }}>Selesai</option>
                                    <option value="cancelled" {{ $order->status === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                                </select>
                                <button type="submit" class="btn btn-outline btn-sm">Simpan</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 28px; color: var(--text-muted);">
                            Belum ada pesanan masuk dari pelanggan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        {{ $orders->links() }}
    </div>
</section>
@endsection
