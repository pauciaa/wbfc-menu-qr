<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Code {{ $order->order_code }} — {{ $cafeInfo['name'] }}</title>
    <link rel="stylesheet" href="{{ asset('css/wbfc.css') }}">
</head>
<body>
    @php
        $tableQuery = $order->table_number ? ['table' => $order->table_number] : [];
        $orderTimeWib = $order->created_at->timezone('Asia/Jakarta')->format('d M Y H:i');
    @endphp

    <div class="app-shell">
        <header class="app-topbar">
            <a href="{{ route('catalog.index', $tableQuery) }}#daftar-menu" class="circle-btn" aria-label="Kembali ke katalog">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
            </a>
            <div class="app-topbar-title">Order Code</div>
            <button type="button" class="circle-btn" onclick="window.print()" aria-label="Cetak struk kode pesanan" title="Cetak">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            </button>
        </header>

        <section class="order-info-rows" aria-label="Informasi Pesanan">
            <div class="order-info-row">
                <span class="order-info-label">Store:</span>
                <span class="order-info-val">{{ $cafeInfo['name'] }} Bandung</span>
            </div>
            <div class="order-info-row">
                <span class="order-info-label">Table:</span>
                <span class="order-info-val">{{ $order->table_number ? 'Meja ' . $order->table_number : 'Dine In / Kasir' }}</span>
            </div>
            <div class="order-info-row">
                <span class="order-info-label">Order Time:</span>
                <span class="order-info-val">{{ $orderTimeWib }} WIB</span>
            </div>
            <div class="order-info-row">
                <span class="order-info-label">Customer:</span>
                <span class="order-info-val">{{ $order->customer_name }}</span>
            </div>
        </section>

        <section class="order-qr-section">
            <p class="order-qr-amount">{{ $order->formatted_total }}</p>
            <p class="order-qr-instruction">Please show this order code to the cashier for payment.</p>

            <div class="qr-frame" id="order-qr-canvas"></div>

            <button type="button" id="copy-order-code" class="order-code-pill" data-code="{{ $order->order_code }}" title="Klik untuk menyalin kode pesanan">
                {{ $order->order_code }}
            </button>

            <p id="copy-feedback" style="font-size: 0.78rem; color: var(--text-secondary); margin: 0 0 18px;">
                Pesanan Anda akan diproses setelah pembayaran dikonfirmasi di kasir.
            </p>

            <div style="text-align: left; border-top: 1px solid var(--border-subtle); padding-top: 16px; margin-top: 10px;">
                <div style="font-size: 0.76rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); margin-bottom: 10px;">
                    Rincian Item ({{ $order->items->sum('quantity') }} Item)
                </div>

                @foreach($order->items as $item)
                    <div style="display: flex; justify-content: space-between; align-items: baseline; gap: 10px; padding: 6px 0; font-size: 0.86rem; border-bottom: 1px dashed var(--border-subtle);">
                        <div>
                            <strong>{{ $item->quantity }}x {{ $item->menu_name }}</strong>
                            @if($item->serving_option || $item->flavor_option)
                                <div style="font-size: 0.74rem; color: var(--text-muted);">
                                    {{ implode(' • ', array_filter([$item->serving_option, $item->flavor_option])) }}
                                </div>
                            @endif
                        </div>
                        <span style="font-weight: 700; color: var(--text-primary); white-space: nowrap;">Rp{{ number_format($item->line_total, 0, ',', '.') }}</span>
                    </div>
                @endforeach

                <div style="margin-top: 12px; padding-top: 10px; border-top: 1px solid var(--border-subtle); font-size: 0.85rem;">
                    <div style="display: flex; justify-content: space-between; padding: 3px 0; color: var(--text-secondary);">
                        <span>Subtotal</span>
                        <span>Rp{{ number_format($order->subtotal, 0, ',', '.') }}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding: 3px 0; color: var(--text-secondary);">
                        <span>PPN ({{ $order->formatted_tax_rate }}%)</span>
                        <span>Rp{{ number_format($order->tax, 0, ',', '.') }}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding: 8px 0 0; margin-top: 4px; border-top: 1px solid var(--border-subtle); font-size: 1rem; font-weight: 900; color: var(--text-primary);">
                        <span>Grand Total</span>
                        <span>{{ $order->formatted_total }}</span>
                    </div>
                </div>
            </div>

            <div style="margin-top: 22px;">
                <a href="{{ route('catalog.index', $tableQuery) }}#daftar-menu" class="btn btn-secondary" style="width: 100%;">
                    Kembali ke Katalog Menu
                </a>
            </div>
        </section>
    </div>

    {{-- Popup Checkout Complete / Order Submitted --}}
    <div id="checkout-complete-modal" class="modal-backdrop {{ $justSubmitted ? '' : 'hidden' }}" role="dialog" aria-modal="true" aria-labelledby="checkout-modal-title">
        <div class="checkout-modal-card">
            <div style="display: flex; justify-content: center; gap: 8px; margin-bottom: 8px;">
                <span style="background: var(--success-soft); color: var(--success-text); border: 1px solid #86efac; border-radius: 999px; padding: 4px 10px; font-size: 0.68rem; font-weight: 800;">CONGRATULATIONS!</span>
                <span style="background: var(--accent-soft); color: var(--accent-text); border: 1px solid var(--accent); border-radius: 999px; padding: 4px 10px; font-size: 0.68rem; font-weight: 800;">SUCCESS!</span>
            </div>

            <div style="width: 78px; height: 78px; margin: 10px auto 12px; border-radius: 50%; background: var(--success-soft); border: 2px solid #86efac; display: flex; align-items: center; justify-content: center; color: var(--cashier-green);">
                <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
            </div>

            <div style="font-size: 1.05rem; font-weight: 900; letter-spacing: 0.04em; color: var(--text-primary); margin-bottom: 10px;">
                CHECKOUT COMPLETE
            </div>

            <h2 id="checkout-modal-title" style="font-size: 1.12rem; font-weight: 800; color: var(--cashier-green); margin: 0 0 6px;">
                Order Submitted
            </h2>
            <p style="font-size: 0.87rem; color: var(--text-secondary); margin: 0 0 22px;">
                Your order has been submitted.
            </p>

            <button type="button" id="close-checkout-modal" class="btn btn-primary" style="padding: 9px 34px;">
                Ok
            </button>
        </div>
    </div>

    <script src="{{ asset('js/wbfc-qr.js') }}"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const qrContainer = document.getElementById('order-qr-canvas');
        if (qrContainer && typeof window.renderWbfcQrSvg === 'function') {
            window.renderWbfcQrSvg(qrContainer, @json($order->order_code));
        }

        const modal = document.getElementById('checkout-complete-modal');
        const closeBtn = document.getElementById('close-checkout-modal');
        if (modal && closeBtn) {
            closeBtn.addEventListener('click', function () {
                modal.classList.add('hidden');
            });
            modal.addEventListener('click', function (e) {
                if (e.target === modal) modal.classList.add('hidden');
            });
        }

        const copyBtn = document.getElementById('copy-order-code');
        const feedback = document.getElementById('copy-feedback');
        if (copyBtn) {
            copyBtn.addEventListener('click', function () {
                const code = copyBtn.dataset.code || '';
                if (navigator.clipboard && code) {
                    navigator.clipboard.writeText(code).then(function () {
                        if (feedback) feedback.textContent = 'Kode pesanan "' + code + '" berhasil disalin!';
                    });
                }
            });
        }
    });
    </script>
</body>
</html>
