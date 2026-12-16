<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Name Order — {{ $cafeInfo['name'] }}</title>
    <link rel="stylesheet" href="{{ asset('css/wbfc.css') }}">
</head>
<body>
    @php
        $currentType = old('customer_type', $customer['type'] ?? 'new');
        $currentTable = old('table', $customer['table'] ?? '');
    @endphp

    <div class="app-shell">
        <header class="app-topbar">
            <a href="{{ route('catalog.index', $activeTable ? ['table' => $activeTable] : []) }}#daftar-menu" class="circle-btn" aria-label="Kembali ke katalog">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
            </a>
            <div class="app-topbar-title">Name Order</div>
            <button type="button" class="circle-btn" onclick="window.location.reload()" aria-label="Segarkan halaman">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
            </button>
        </header>

        {{-- Branded Warm Cafe Banner --}}
        <section
            class="name-order-hero"
            @if(!empty($cafeHeroPhoto))
                style="background-image: url('{{ $cafeHeroPhoto }}');"
            @endif
        >
            <div class="name-order-hero-inner">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <img src="{{ asset('images/logo.jpg') }}" alt="Logo WBFC" style="width: 52px; height: 52px; border-radius: 14px; object-fit: cover; border: 2px solid var(--accent);">
                        <div>
                            <div style="font-size: 0.98rem; font-weight: 900; color: #ffffff;">{{ $cafeInfo['name'] }}</div>
                            <div style="font-size: 0.76rem; color: var(--accent); font-weight: 700;">100% Kopi Single Origin Papua • Bandung</div>
                        </div>
                    </div>

                    @if($currentTable !== '')
                        <span class="table-pill" style="flex-shrink: 0;">Meja #{{ $currentTable }}</span>
                    @endif
                </div>
            </div>
        </section>

        <main style="padding: 20px 20px 32px; flex: 1; display: flex; flex-direction: column;">
            @if(session('info'))
                <div class="alert alert-info">{{ session('info') }}</div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <form action="{{ route('order.customer.save') }}" method="POST" style="display: flex; flex-direction: column; flex: 1;">
                @csrf
                <input type="hidden" name="customer_type" id="customer-type-input" value="{{ $currentType }}">
                <input type="hidden" name="from_checkout" value="{{ $fromCheckout ? '1' : '0' }}">

                <div class="segmented-toggle" role="tablist" aria-label="Jenis Pelanggan">
                    <button
                        type="button"
                        class="segmented-option {{ $currentType === 'new' ? 'active' : '' }}"
                        data-type="new"
                    >
                        &#10024; New Customer
                    </button>
                    <button
                        type="button"
                        class="segmented-option {{ $currentType === 'loyal' ? 'active' : '' }}"
                        data-type="loyal"
                    >
                        &#9733; Loyal Customer
                    </button>
                </div>

                {{-- Personalized Dynamic Welcome Card --}}
                <div id="customer-mode-card" class="customer-mode-card {{ $currentType === 'loyal' ? 'loyal-mode' : '' }}">
                    <div style="display: flex; align-items: flex-start; gap: 11px;">
                        <div id="mode-icon-badge" style="width: 38px; height: 38px; border-radius: 11px; background: var(--accent); color: var(--text-primary); display: flex; align-items: center; justify-content: center; font-size: 1.05rem; font-weight: 900; flex-shrink: 0;">
                            {{ $currentType === 'loyal' ? '★' : '☕' }}
                        </div>
                        <div>
                            <h1 id="customer-heading" style="font-size: 1.04rem; font-weight: 900; margin: 0 0 3px; color: var(--text-primary);">
                                {{ $currentType === 'loyal' ? 'Selamat Datang Kembali, Sahabat WBFC!' : 'Welcome New Customer!' }}
                            </h1>
                            <p id="customer-sub" style="font-size: 0.8rem; color: var(--text-secondary); margin: 0; line-height: 1.45;">
                                {{ $currentType === 'loyal'
                                    ? 'Senang bertemu lagi di Waanal Brothers Food & Coffee! Masukkan nama atau nomor HP Anda agar pesanan segera disiapkan.'
                                    : 'Selamat datang pertama kali di WBFC Bandung! Lengkapi nama Anda untuk memudahkan kasir & barista memanggil pesanan.' }}
                            </p>
                        </div>
                    </div>
                </div>

                <label class="form-label" for="input-customer-name">Nama Pemesan *</label>
                <div class="icon-input-wrap">
                    <input
                        id="input-customer-name"
                        type="text"
                        name="name"
                        value="{{ old('name', $customer['name'] ?? '') }}"
                        class="icon-input-field"
                        placeholder="Masukkan nama panggilan Anda"
                        required
                        autofocus
                    >
                    <span class="icon-input-right" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="10" r="3"/><path d="M7 20.662V19a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v1.662"/></svg>
                    </span>
                </div>

                <label class="form-label" for="input-customer-phone">Nomor WhatsApp / Telepon (Opsional)</label>
                <div class="icon-input-wrap">
                    <span class="icon-input-prefix">+62</span>
                    <input
                        id="input-customer-phone"
                        type="tel"
                        name="phone"
                        value="{{ old('phone', $customer['phone'] ?? '') }}"
                        class="icon-input-field"
                        placeholder="81234567890"
                    >
                    <span class="icon-input-right" aria-hidden="true">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2" width="12" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
                    </span>
                </div>

                <label class="form-label" for="input-customer-email">Alamat Email (Opsional)</label>
                <div class="icon-input-wrap">
                    <input
                        id="input-customer-email"
                        type="email"
                        name="email"
                        value="{{ old('email', $customer['email'] ?? '') }}"
                        class="icon-input-field"
                        placeholder="nama@email.com"
                    >
                    <span class="icon-input-right" aria-hidden="true">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    </span>
                </div>

                <label class="form-label" for="input-customer-table">Nomor Meja (Otomatis dari QR Meja)</label>
                <div class="icon-input-wrap">
                    <span class="icon-input-prefix" style="color: var(--text-primary); font-weight: 800;">Meja</span>
                    <input
                        id="input-customer-table"
                        type="text"
                        name="table"
                        list="wbfc-table-list"
                        value="{{ $currentTable }}"
                        class="icon-input-field"
                        placeholder="Pilih 01 – 13 (Opsional)"
                        maxlength="20"
                    >
                    <datalist id="wbfc-table-list">
                        @for($t = 1; $t <= 13; $t++)
                            <option value="{{ str_pad((string) $t, 2, '0', STR_PAD_LEFT) }}">Meja {{ str_pad((string) $t, 2, '0', STR_PAD_LEFT) }}</option>
                        @endfor
                    </datalist>
                    <span class="icon-input-right" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    </span>
                </div>

                <div style="margin-top: auto; padding-top: 22px; text-align: center;">
                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 13px 24px; font-size: 0.95rem;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                        <span>Apply Customer</span>
                    </button>
                    <p style="font-size: 0.74rem; color: var(--text-muted); margin: 10px 0 0;">
                        Data Anda hanya digunakan untuk identifikasi pesanan di meja &amp; kasir WBFC.
                    </p>
                </div>
            </form>
        </main>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const tabs = document.querySelectorAll('.segmented-option');
        const typeInput = document.getElementById('customer-type-input');
        const modeCard = document.getElementById('customer-mode-card');
        const iconBadge = document.getElementById('mode-icon-badge');
        const heading = document.getElementById('customer-heading');
        const sub = document.getElementById('customer-sub');

        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                tabs.forEach(t => t.classList.remove('active'));
                tab.classList.add('active');
                const val = tab.dataset.type || 'new';
                if (typeInput) typeInput.value = val;

                const isLoyal = val === 'loyal';
                if (modeCard) modeCard.classList.toggle('loyal-mode', isLoyal);
                if (iconBadge) iconBadge.textContent = isLoyal ? '★' : '☕';
                if (heading) {
                    heading.textContent = isLoyal
                        ? 'Selamat Datang Kembali, Sahabat WBFC!'
                        : 'Welcome New Customer!';
                }
                if (sub) {
                    sub.textContent = isLoyal
                        ? 'Senang bertemu lagi di Waanal Brothers Food & Coffee! Masukkan nama atau nomor HP Anda agar pesanan segera disiapkan.'
                        : 'Selamat datang pertama kali di WBFC Bandung! Lengkapi nama Anda untuk memudahkan kasir & barista memanggil pesanan.';
                }
            });
        });
    });
    </script>
</body>
</html>
