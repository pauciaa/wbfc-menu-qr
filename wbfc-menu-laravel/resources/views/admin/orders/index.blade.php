@extends('layouts.admin')

@section('title', 'Pesanan Kasir, PPN & QR 13 Meja')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Pesanan Kasir, Pengaturan PPN &amp; QR Meja</h1>
        <p class="page-subtitle">Pantau pesanan pelanggan dari QR Code meja, atur besaran PPN secara fleksibel, serta cetak QR Code untuk 13 meja WBFC Bandung.</p>
    </div>
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        <a href="#generator-qr-meja" class="btn btn-primary btn-sm">Lompat ke QR 13 Meja &darr;</a>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary btn-sm">&larr; Dashboard</a>
    </div>
</div>

<section class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total Pesanan</div>
        <div class="stat-value">{{ $orderStats['total'] }}</div>
    </div>
    <div class="stat-card" style="border-left: 4px solid var(--accent-hover);">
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

{{-- Pengaturan PPN Fleksibel oleh Admin/Kasir --}}
<section class="panel-card no-print" style="border-left: 4px solid var(--accent);">
    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; flex-wrap: wrap;">
        <div style="max-width: 440px;">
            <h2 style="margin: 0 0 4px; font-size: 1.05rem; font-weight: 800;">Pengaturan PPN Kasir</h2>
            <p class="form-hint" style="margin: 0;">
                Aktifkan atau nonaktifkan PPN serta atur persentase pajak (misalnya 10% atau 11%). Perubahan langsung berlaku otomatis pada keranjang pelanggan dan perhitungan Grand Total pesanan baru.
            </p>
        </div>

        <form action="{{ route('admin.settings.ppn.update') }}" method="POST" style="display: flex; align-items: end; gap: 14px; flex-wrap: wrap;">
            @csrf
            @method('PATCH')

            <label class="checkbox-row" style="height: 41px; padding: 0 12px; border-radius: 10px; background: var(--bg-surface-2); border: 1px solid var(--border-subtle);">
                <input type="checkbox" name="ppn_enabled" value="1" {{ !empty($ppnConfig['enabled']) ? 'checked' : '' }}>
                <span><strong>Aktifkan PPN</strong></span>
            </label>

            <div style="width: 145px;">
                <label for="ppn-rate-input" class="form-label" style="margin-bottom: 4px;">Besaran PPN (%)</label>
                <input
                    id="ppn-rate-input"
                    type="number"
                    name="ppn_rate"
                    step="0.5"
                    min="0"
                    max="100"
                    value="{{ old('ppn_rate', $ppnConfig['rate'] ?? 11) }}"
                    class="input-control"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary" style="height: 41px;">Simpan PPN</button>
        </form>
    </div>
</section>

{{-- Daftar Pesanan Pelanggan --}}
<section class="panel-card no-print">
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
                    <th>Rincian Biaya (Subtotal / PPN / Grand Total)</th>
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
                        <td style="white-space: nowrap;">
                            <div style="font-size: 0.76rem; color: var(--text-secondary);">Subtotal: Rp{{ number_format($order->subtotal, 0, ',', '.') }}</div>
                            <div style="font-size: 0.76rem; color: var(--text-secondary);">PPN ({{ $order->formatted_tax_rate }}%): Rp{{ number_format($order->tax, 0, ',', '.') }}</div>
                            <div style="font-size: 0.92rem; font-weight: 900; color: var(--text-primary); margin-top: 2px;">Grand Total: {{ $order->formatted_total }}</div>
                        </td>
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

{{-- Generator QR Code Visual 13 Meja di Bawah Pesanan Pelanggan / Kasir --}}
@include('admin.partials.qr-tables-generator')
@endsection
