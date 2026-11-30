<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Katalog Menu Digital') — {{ $cafeInfo['name'] }}</title>
    <meta name="description" content="Katalog menu digital resmi Waanal Brothers Food & Coffee (WBFC) Bandung.">
    <link rel="stylesheet" href="{{ asset('css/wbfc.css') }}">
</head>
<body>
    @php
        $resolvedTable = $activeTable ?? ($orderCustomer['table'] ?? null);
        $tableQuery = $resolvedTable ? ['table' => $resolvedTable] : [];
    @endphp

    <header class="site-header">
        <div class="container header-inner">
            <a href="{{ route('catalog.index', $tableQuery) }}" class="brand-link">
                <img src="{{ asset('images/logo.jpg') }}" alt="Logo WBFC Bandung" class="brand-logo">
                <div>
                    <p class="brand-title">{{ $cafeInfo['short_name'] }}</p>
                    <p class="brand-subtitle">Katalog Menu Digital</p>
                </div>
            </a>

            <div class="header-actions">
                @if(!empty($resolvedTable))
                    <span class="table-pill" title="Diakses melalui QR Code meja">
                        Meja #{{ $resolvedTable }}
                    </span>
                @endif

                <a href="{{ route('order.customer.form', $tableQuery) }}" class="btn btn-secondary btn-sm" title="Isi atau ubah nama pemesan">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M20 21a8 8 0 0 0-16 0"/></svg>
                    <span>{{ !empty($orderCustomer['name']) ? $orderCustomer['name'] : 'Name Order' }}</span>
                </a>

                <a href="{{ route('order.cart', $tableQuery) }}" class="btn btn-primary btn-sm" title="Buka Keranjang Pesanan">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                    <span>Cart ({{ $cartSummary['count'] ?? 0 }})</span>
                </a>

                <span class="status-pill {{ $cafeInfo['is_open'] ? 'open' : 'closed' }}">
                    <span class="status-dot"></span>
                    {{ $cafeInfo['status_label'] }}
                </span>

                @auth
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-dark btn-sm">Admin</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-secondary btn-sm">Admin</a>
                @endauth
            </div>
        </div>
    </header>

    @if(session('success'))
        <div class="customer-toast" id="customer-toast" role="status">
            <span>{{ session('success') }}</span>
            <a href="{{ route('order.cart', $tableQuery) }}" style="color: var(--accent); font-weight: 800; white-space: nowrap;">Lihat Cart &rarr;</a>
        </div>
    @elseif(session('error'))
        <div class="customer-toast" id="customer-toast" role="alert" style="border-left-color: var(--danger);">
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <main>
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container footer-grid">
            <div>
                <strong style="color: var(--text-primary); font-size: 0.94rem;">{{ $cafeInfo['name'] }}</strong>
                <p style="margin: 5px 0 2px;">{{ $cafeInfo['full_address'] }}</p>
                <p style="margin: 0;">Jam Operasional: {{ $cafeInfo['operational_days'] }}, {{ $cafeInfo['operational_hours'] }} • Telp/WA: {{ $cafeInfo['phone'] }}</p>
            </div>
            <div style="text-align: right;">
                <p style="margin: 0 0 6px;">Katalog Menu Digital QR Code • 100% Kopi Single Origin Papua</p>
                <a href="{{ route('login') }}" style="color: var(--text-primary); font-weight: 800; text-decoration: underline; text-decoration-color: var(--accent); text-underline-offset: 3px;">Masuk Pengelola (Admin WBFC) &rarr;</a>
            </div>
        </div>
    </footer>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const toast = document.getElementById('customer-toast');
        if (toast) {
            setTimeout(() => { toast.style.display = 'none'; }, 4500);
        }
    });
    </script>

    @stack('scripts')
</body>
</html>
