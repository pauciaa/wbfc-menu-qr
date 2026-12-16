@extends('layouts.admin')

@section('title', 'Dashboard Admin')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Dashboard Pengelola Menu WBFC</h1>
        <p class="page-subtitle">Daftar menu berada di kiri dan notifikasi pesanan pelanggan berada terpisah di samping kanan untuk ACC cepat di kasir.</p>
    </div>
    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <a href="{{ route('admin.orders.index') }}#generator-qr-meja" class="btn btn-secondary">QR 13 Meja &amp; PPN</a>
        <a href="{{ route('admin.menus.create') }}" class="btn btn-primary">+ Tambah Menu Baru</a>
    </div>
</div>

{{-- Ringkasan Statistik --}}
<section class="stats-grid" aria-label="Ringkasan Katalog">
    <div class="stat-card">
        <div class="stat-label">Total Menu</div>
        <div class="stat-value">{{ $stats['total_menus'] }}</div>
        <div class="form-hint">{{ $stats['total_categories'] }} kategori aktif</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Menu Tersedia</div>
        <div class="stat-value green">{{ $stats['available_menus'] }}</div>
        <div class="form-hint">Siap dipesan pelanggan</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Menu Habis</div>
        <div class="stat-value red">{{ $stats['out_of_stock_menus'] }}</div>
        <div class="form-hint">Ditandai habis sementara</div>
    </div>
    <div class="stat-card" style="border-left: 4px solid var(--accent-hover);">
        <div class="stat-label">Pesanan Menunggu ACC</div>
        <div class="stat-value amber">{{ $stats['pending_orders'] }}</div>
        <div class="form-hint">
            PPN: {{ !empty($ppnConfig['enabled']) ? $ppnConfig['formatted_rate'] . '%' : 'Nonaktif (0%)' }}
        </div>
    </div>
</section>

{{-- Switcher Slide Terpisah untuk Layar Mobile / Tablet --}}
<div class="admin-slide-tabs" role="tablist" aria-label="Pilih Slide Admin">
    <button type="button" class="admin-slide-tab active" data-slide="menus">
        <span>Daftar Menu</span>
    </button>
    <button type="button" class="admin-slide-tab" data-slide="orders">
        <span>Pesanan Pelanggan</span>
        @if($stats['pending_orders'] > 0)
            <span class="badge badge-dark">{{ $stats['pending_orders'] }}</span>
        @endif
    </button>
</div>

{{-- SPLIT LAYOUT: KIRI = DAFTAR MENU, KANAN = PANEL ACC PESANAN PELANGGAN & PPN --}}
<div id="admin-split-layout" class="admin-split-layout" data-admin-slide="menus">

    {{-- SLIDE KIRI: DAFTAR MENU --}}
    <div class="admin-main-pane">
        <section class="panel-card" style="margin-bottom: 0;">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 14px;">
                <div>
                    <h2 style="margin: 0; font-size: 1.08rem;">Daftar Menu Katalog</h2>
                    <p class="form-hint" style="margin: 2px 0 0;">Klik status stok untuk mengubah ketersediaan langsung di katalog pelanggan.</p>
                </div>

                <form action="{{ route('admin.dashboard') }}" method="GET" style="display: flex; gap: 7px; flex-wrap: wrap; align-items: center;">
                    <input
                        type="search"
                        name="q"
                        value="{{ $keyword }}"
                        class="input-control"
                        style="width: 190px; padding: 8px 11px;"
                        placeholder="Cari menu / origin..."
                    >

                    <select name="category" class="select-control" style="width: 165px; padding: 8px 10px;" onchange="this.form.submit()">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->slug }}" {{ $selectedCategory === $category->slug ? 'selected' : '' }}>
                                {{ $category->name }} ({{ $category->menus_count }})
                            </option>
                        @endforeach
                    </select>

                    <select name="stock" class="select-control" style="width: 130px; padding: 8px 10px;" onchange="this.form.submit()">
                        <option value="all" {{ $stockFilter === 'all' ? 'selected' : '' }}>Semua Stok</option>
                        <option value="available" {{ $stockFilter === 'available' ? 'selected' : '' }}>Tersedia</option>
                        <option value="unavailable" {{ $stockFilter === 'unavailable' ? 'selected' : '' }}>Habis</option>
                    </select>

                    <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
                    @if($keyword !== '' || $selectedCategory !== '' || $stockFilter !== 'all')
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline btn-sm">Reset</a>
                    @endif
                </form>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Nama Menu</th>
                            <th>Harga</th>
                            <th>Status Stok</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($menus as $menu)
                            <tr>
                                <td>
                                    <img src="{{ $menu->image_url }}" alt="{{ $menu->name }}" class="thumb-img">
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: var(--text-primary);">{{ $menu->name }}</div>
                                    <div style="font-size: 0.74rem; color: var(--text-muted);">
                                        {{ $menu->category->name }}
                                        @if($menu->coffeeOrigin)
                                            • <strong style="color: var(--accent-text);">{{ $menu->coffeeOrigin->name }}</strong>
                                        @endif
                                    </div>
                                </td>
                                <td style="white-space: nowrap;">
                                    <strong>{{ $menu->formatted_price_range }}</strong>
                                </td>
                                <td>
                                    <form action="{{ route('admin.menus.toggle-availability', $menu) }}" method="POST" style="display: inline;">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            class="btn btn-sm {{ $menu->is_available ? 'btn-success' : 'btn-danger' }}"
                                            title="Klik untuk mengganti status stok secara langsung"
                                        >
                                            {{ $menu->is_available ? 'Tersedia' : 'Habis' }}
                                        </button>
                                    </form>
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <a href="{{ route('admin.menus.edit', $menu) }}" class="btn btn-outline btn-sm">Edit</a>
                                    <form
                                        action="{{ route('admin.menus.destroy', $menu) }}"
                                        method="POST"
                                        style="display: inline;"
                                        onsubmit="return confirm('Hapus menu {{ addslashes($menu->name) }} secara permanen?');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 28px; color: var(--text-muted);">
                                    Tidak ada data menu sesuai filter yang dipilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>
                {{ $menus->links() }}
            </div>
        </section>
    </div>

    {{-- SLIDE KANAN: NOTIFIKASI & ACC PESANAN PELANGGAN KASIR + PENGATURAN PPN CEPAT --}}
    <aside class="admin-orders-panel" aria-label="Notifikasi Pesanan Pelanggan untuk ACC Kasir">
        <div class="admin-orders-header">
            <div>
                <div style="font-size: 0.98rem; font-weight: 800; color: var(--text-primary); display: flex; align-items: center; gap: 7px;">
                    <span>Pesanan Pelanggan</span>
                    @if($stats['pending_orders'] > 0)
                        <span class="badge badge-amber">{{ $stats['pending_orders'] }} Baru</span>
                    @endif
                </div>
                <div style="font-size: 0.74rem; color: var(--text-muted);">
                    ACC pembayaran &amp; verifikasi kode QR kasir
                </div>
            </div>
            <button type="button" class="btn btn-secondary btn-sm" onclick="window.location.reload()" title="Muat ulang antrean pesanan">
                &#8635; Refresh
            </button>
        </div>

        <div class="admin-orders-body">
            @forelse($recentOrders as $order)
                <div class="kasir-order-card {{ $order->status === 'pending_payment' ? 'pending' : ($order->status === 'paid' ? 'paid' : '') }}">
                    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 8px;">
                        <div>
                            <a href="{{ route('order.show', $order) }}" target="_blank" style="font-size: 0.84rem; font-weight: 800; color: var(--text-primary); text-decoration: underline; text-decoration-color: var(--accent);">
                                {{ $order->order_code }}
                            </a>
                            <div style="font-size: 0.75rem; color: var(--text-secondary); margin-top: 2px;">
                                <strong>{{ $order->customer_name }}</strong>
                                • {{ $order->table_number ? 'Meja ' . $order->table_number : 'Dine In' }}
                            </div>
                            <div style="font-size: 0.7rem; color: var(--text-muted);">
                                {{ $order->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
                            </div>
                        </div>

                        <div style="text-align: right;">
                            @if($order->status === 'pending_payment')
                                <span class="badge badge-amber">Menunggu Bayar</span>
                            @elseif($order->status === 'paid')
                                <span class="badge badge-available">Di-ACC / Dibayar</span>
                            @elseif($order->status === 'completed')
                                <span class="badge badge-dark">Selesai</span>
                            @else
                                <span class="badge badge-unavailable">Dibatalkan</span>
                            @endif
                            <div style="font-size: 0.92rem; font-weight: 900; color: var(--text-primary); margin-top: 4px;">
                                {{ $order->formatted_total }}
                            </div>
                        </div>
                    </div>

                    <div class="kasir-order-items">
                        @foreach($order->items as $item)
                            <div style="display: flex; justify-content: space-between; gap: 8px; padding: 2px 0;">
                                <span>
                                    <strong>{{ $item->quantity }}x</strong> {{ $item->menu_name }}
                                    @if($item->serving_option)
                                        <span style="color: var(--text-muted);">({{ $item->serving_option }})</span>
                                    @endif
                                </span>
                                <span style="font-weight: 600; white-space: nowrap;">Rp{{ number_format($item->line_total, 0, ',', '.') }}</span>
                            </div>
                        @endforeach

                        <div style="margin-top: 6px; padding-top: 6px; border-top: 1px dashed var(--border-medium); font-size: 0.74rem; color: var(--text-secondary);">
                            <div style="display: flex; justify-content: space-between;">
                                <span>Subtotal</span>
                                <span>Rp{{ number_format($order->subtotal, 0, ',', '.') }}</span>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span>PPN ({{ $order->formatted_tax_rate }}%)</span>
                                <span>Rp{{ number_format($order->tax, 0, ',', '.') }}</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; font-weight: 800; color: var(--text-primary); margin-top: 2px;">
                                <span>Grand Total</span>
                                <span>{{ $order->formatted_total }}</span>
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                        @if($order->status === 'pending_payment')
                            <form action="{{ route('admin.orders.update-status', $order) }}" method="POST" style="flex: 1; margin: 0;">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="paid">
                                <button type="submit" class="btn btn-cashier btn-sm" style="width: 100%; padding: 7px 12px; font-size: 0.78rem;">
                                    &#10003; ACC Bayar Kasir
                                </button>
                            </form>
                            <form action="{{ route('admin.orders.update-status', $order) }}" method="POST" style="margin: 0;" onsubmit="return confirm('Batalkan pesanan {{ $order->order_code }}?');">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="cancelled">
                                <button type="submit" class="btn btn-danger btn-sm">Batal</button>
                            </form>
                        @elseif($order->status === 'paid')
                            <form action="{{ route('admin.orders.update-status', $order) }}" method="POST" style="flex: 1; margin: 0;">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="completed">
                                <button type="submit" class="btn btn-dark btn-sm" style="width: 100%;">
                                    &#10003; Tandai Pesanan Selesai
                                </button>
                            </form>
                        @else
                            <a href="{{ route('order.show', $order) }}" target="_blank" class="btn btn-secondary btn-sm" style="width: 100%;">
                                Lihat Detail Struk QR
                            </a>
                        @endif
                    </div>
                </div>
            @empty
                <div style="text-align: center; padding: 34px 14px; border: 1px dashed var(--border-medium); border-radius: 14px;">
                    <div style="font-weight: 800; font-size: 0.9rem; margin-bottom: 4px;">Belum ada pesanan masuk</div>
                    <p style="font-size: 0.78rem; color: var(--text-muted); margin: 0;">
                        Pesanan baru dari QR Code meja pelanggan akan langsung muncul di panel samping ini untuk di-ACC kasir.
                    </p>
                </div>
            @endforelse
        </div>

        <div class="admin-orders-footer" style="display: grid; gap: 8px;">
            <form action="{{ route('admin.settings.ppn.update') }}" method="POST" style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                @csrf
                @method('PATCH')
                <label class="checkbox-row" style="font-size: 0.77rem;">
                    <input type="checkbox" name="ppn_enabled" value="1" {{ !empty($ppnConfig['enabled']) ? 'checked' : '' }}>
                    <span><strong>PPN</strong></span>
                </label>
                <input type="number" name="ppn_rate" step="0.5" min="0" max="100" value="{{ $ppnConfig['rate'] ?? 11 }}" class="input-control" style="width: 68px; padding: 5px 7px; font-size: 0.8rem;" required>
                <span style="font-size: 0.78rem; font-weight: 700;">%</span>
                <button type="submit" class="btn btn-secondary btn-sm" style="margin-left: auto; padding: 5px 10px;">Simpan</button>
            </form>

            <a href="{{ route('admin.orders.index') }}#generator-qr-meja" class="btn btn-primary btn-sm" style="width: 100%;">
                Riwayat Pesanan &amp; Generator QR 13 Meja &rarr;
            </a>
        </div>
    </aside>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const splitLayout = document.getElementById('admin-split-layout');
    const slideTabs = document.querySelectorAll('.admin-slide-tab');
    if (splitLayout && slideTabs.length) {
        slideTabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                const target = tab.dataset.slide || 'menus';
                splitLayout.setAttribute('data-admin-slide', target);
                slideTabs.forEach(t => t.classList.toggle('active', t === tab));
            });
        });
    }
});
</script>
@endpush
