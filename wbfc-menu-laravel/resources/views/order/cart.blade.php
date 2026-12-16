<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Cart — {{ $cafeInfo['name'] }}</title>
    <link rel="stylesheet" href="{{ asset('css/wbfc.css') }}">
</head>
<body>
    @php
        $tableQuery = $activeTable ? ['table' => $activeTable] : [];
    @endphp

    <div class="app-shell">
        <header class="app-topbar tinted">
            <a href="{{ route('catalog.index', $tableQuery) }}#daftar-menu" class="circle-btn" aria-label="Kembali ke menu">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
            </a>
            <div class="app-topbar-title">{{ $previewCode }}</div>
            <div style="width: 40px;"></div>
        </header>

        <div class="cart-meta-strip">
            <span>In Store • <strong>{{ !empty($customer['name']) ? $customer['name'] : 'Tamu WBFC' }}</strong></span>
            <div style="display: flex; align-items: center; gap: 10px;">
                <span>{{ $activeTable ? 'Meja ' . $activeTable : 'Dine In / Take Away' }}</span>
                <a href="{{ route('order.customer.form', array_merge($tableQuery, ['checkout' => 1])) }}" style="color: var(--text-primary); font-weight: 800; text-decoration: underline; text-decoration-color: var(--accent);">Ubah</a>
            </div>
        </div>

        <main style="padding: 18px 18px 34px; flex: 1; display: flex; flex-direction: column;">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <div style="display: flex; align-items: baseline; justify-content: space-between; margin-bottom: 14px;">
                <h1 style="font-size: 1.05rem; font-weight: 800; margin: 0;">My Cart</h1>
                <span style="font-size: 0.9rem; font-weight: 700; color: var(--text-primary);">
                    {{ $totals['item_count'] }} {{ $totals['item_count'] === 1 ? 'Item' : 'Items' }}
                </span>
            </div>

            @if(empty($cartItems))
                <div class="empty-state" style="margin-top: 12px;">
                    <p style="font-weight: 700; font-size: 1rem; margin: 0 0 6px;">Keranjang masih kosong</p>
                    <p style="color: var(--text-muted); font-size: 0.85rem; margin: 0 0 18px;">
                        Pilih kopi single origin Papua V60, espresso, makanan, atau camilan WBFC terlebih dahulu.
                    </p>
                    <a href="{{ route('catalog.index', $tableQuery) }}#daftar-menu" class="btn btn-primary">Jelajahi Menu WBFC</a>
                </div>
            @else
                <div>
                    @foreach($cartItems as $item)
                        <div class="cart-item-card">
                            <img src="{{ $item['image_url'] }}" alt="{{ $item['name'] }}" class="cart-item-thumb">

                            <div style="flex: 1; min-width: 0;">
                                <div style="display: flex; align-items: baseline; gap: 8px;">
                                    <span style="font-size: 0.88rem; color: var(--text-secondary); font-weight: 600;">{{ $item['quantity'] }}x</span>
                                    <a href="{{ route('catalog.show', array_merge(['menu' => $item['slug']], $tableQuery)) }}" style="font-size: 0.92rem; font-weight: 800; color: var(--text-primary); overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        {{ $item['name'] }}
                                    </a>
                                </div>

                                @if(!empty($item['serving_option']) || !empty($item['flavor_option']))
                                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 2px;">
                                        {{ implode(' • ', array_filter([$item['serving_option'] ?? null, $item['flavor_option'] ?? null])) }}
                                    </div>
                                @endif

                                <div class="cart-qty-controls">
                                    <form action="{{ route('order.cart.update', $item['key']) }}" method="POST" style="display: inline;">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="action" value="dec">
                                        <button type="submit" class="qty-btn" aria-label="Kurangi jumlah">-</button>
                                    </form>
                                    <span style="font-size: 0.82rem; font-weight: 700; min-width: 18px; text-align: center;">{{ $item['quantity'] }}</span>
                                    <form action="{{ route('order.cart.update', $item['key']) }}" method="POST" style="display: inline;">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="action" value="inc">
                                        <button type="submit" class="qty-btn" aria-label="Tambah jumlah">+</button>
                                    </form>
                                </div>
                            </div>

                            <div style="text-align: right; flex-shrink: 0;">
                                <div style="font-size: 0.92rem; font-weight: 700; color: var(--text-primary);">
                                    Rp{{ number_format($item['unit_price'] * $item['quantity'], 0, ',', '.') }}
                                </div>
                                <form action="{{ route('order.cart.remove', $item['key']) }}" method="POST" style="margin-top: 6px;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" style="border: none; background: none; color: var(--text-muted); font-size: 0.73rem; cursor: pointer; padding: 0;">Hapus</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div style="margin-top: 6px;">
                    <a href="{{ route('catalog.index', $tableQuery) }}#daftar-menu" style="font-size: 0.82rem; font-weight: 800; color: var(--text-primary); text-decoration: underline; text-decoration-color: var(--accent);">
                        + Tambah Menu Lainnya
                    </a>
                </div>

                <div class="receipt-rows">
                    <div class="receipt-row">
                        <span>Subtotal</span>
                        <span>Rp{{ number_format($totals['subtotal'], 0, ',', '.') }}</span>
                    </div>

                    <div class="receipt-row">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <span class="btn btn-outline btn-sm" style="pointer-events: none; padding: 5px 14px;">Apply</span>
                            <span style="color: var(--text-secondary);">0 Discount</span>
                        </div>
                        <span style="color: var(--text-primary); font-weight: 700;">Rp{{ number_format($totals['discount'], 0, ',', '.') }}</span>
                    </div>

                    <div class="receipt-row">
                        <span>
                            @if(!empty($totals['ppn_enabled']) && $totals['tax_rate'] > 0)
                                PPN ({{ $totals['tax_rate_label'] }}%)
                            @else
                                PPN (Nonaktif / 0%)
                            @endif
                        </span>
                        <span style="font-weight: 700; color: var(--text-primary);">Rp{{ number_format($totals['tax'], 0, ',', '.') }}</span>
                    </div>

                    <div class="receipt-total-row">
                        <span>Grand Total</span>
                        <span>Rp{{ number_format($totals['total'], 0, ',', '.') }}</span>
                    </div>

                    <div style="font-size: 0.74rem; color: var(--accent-text); background: var(--accent-soft); border: 1px solid #eed974; border-radius: 10px; padding: 7px 11px; margin-top: 8px; font-weight: 600;">
                        &#9432; Harga menu belum termasuk PPN. Rincian PPN dihitung otomatis sesuai ketentuan kasir WBFC.
                    </div>
                </div>

                <div style="margin-top: auto; padding-top: 22px; text-align: center;">
                    @if(empty($customer['name']))
                        <p style="font-size: 0.78rem; color: var(--text-secondary); margin: 0 0 10px;">
                            Belum mengisi <strong>Name Order</strong>? Klik tombol di bawah untuk mengisi nama Anda terlebih dahulu sebelum mendapatkan QR kasir.
                        </p>
                    @endif
                    <form action="{{ route('order.checkout') }}" method="POST">
                        @csrf
                        @if($activeTable)
                            <input type="hidden" name="table" value="{{ $activeTable }}">
                        @endif
                        <button type="submit" class="btn btn-cashier">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="10" width="20" height="10" rx="2"/><path d="M6 10V6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v4"/><line x1="6" y1="15" x2="6.01" y2="15"/><line x1="10" y1="15" x2="10.01" y2="15"/><line x1="14" y1="15" x2="18" y2="15"/></svg>
                            <span>Pay at Cashier</span>
                        </button>
                    </form>
                </div>
            @endif
        </main>
    </div>
</body>
</html>
