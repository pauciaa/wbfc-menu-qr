<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Name Order — {{ $cafeInfo['name'] }}</title>
    <link rel="stylesheet" href="{{ asset('css/wbfc.css') }}">
</head>
<body>
    <div class="app-shell">
        <header class="app-topbar">
            <a href="{{ route('catalog.index', $activeTable ? ['table' => $activeTable] : []) }}" class="circle-btn" aria-label="Kembali ke katalog">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
            </a>
            <div class="app-topbar-title">Name Order</div>
            <button type="button" class="circle-btn" onclick="window.location.reload()" aria-label="Segarkan halaman">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
            </button>
        </header>

        <main style="padding: 18px 20px 32px; flex: 1; display: flex; flex-direction: column;">
            @if(session('info'))
                <div class="alert alert-info">{{ session('info') }}</div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <form action="{{ route('order.customer.save') }}" method="POST" style="display: flex; flex-direction: column; flex: 1;">
                @csrf
                <input type="hidden" name="customer_type" id="customer-type-input" value="{{ old('customer_type', $customer['type'] ?? 'new') }}">
                <input type="hidden" name="from_checkout" value="{{ $fromCheckout ? '1' : '0' }}">

                <div class="segmented-toggle" role="tablist" aria-label="Jenis Pelanggan">
                    <button
                        type="button"
                        class="segmented-option {{ old('customer_type', $customer['type'] ?? 'new') === 'new' ? 'active' : '' }}"
                        data-type="new"
                    >
                        New Customer
                    </button>
                    <button
                        type="button"
                        class="segmented-option {{ old('customer_type', $customer['type'] ?? 'new') === 'loyal' ? 'active' : '' }}"
                        data-type="loyal"
                    >
                        Loyal Customer
                    </button>
                </div>

                <h1 id="customer-heading" style="font-size: 1.18rem; font-weight: 800; margin: 0 0 4px;">
                    {{ old('customer_type', $customer['type'] ?? 'new') === 'loyal' ? 'Welcome Back, Loyal Customer!' : 'Welcome New Customer!' }}
                </h1>
                <p id="customer-sub" style="font-size: 0.84rem; color: var(--text-secondary); margin: 0 0 22px;">
                    Silakan masukkan nama dan nomor telepon atau alamat email Anda.
                </p>

                <div class="icon-input-wrap">
                    <input
                        type="text"
                        name="name"
                        value="{{ old('name', $customer['name'] ?? '') }}"
                        class="icon-input-field"
                        placeholder="Name"
                        required
                        autofocus
                    >
                    <span class="icon-input-right" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="10" r="3"/><path d="M7 20.662V19a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v1.662"/></svg>
                    </span>
                </div>

                <div class="icon-input-wrap">
                    <span class="icon-input-prefix">+62</span>
                    <input
                        type="tel"
                        name="phone"
                        value="{{ old('phone', $customer['phone'] ?? '') }}"
                        class="icon-input-field"
                        placeholder="Phone (Optional)"
                    >
                    <span class="icon-input-right" aria-hidden="true">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2" width="12" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
                    </span>
                </div>

                <div class="icon-input-wrap">
                    <input
                        type="email"
                        name="email"
                        value="{{ old('email', $customer['email'] ?? '') }}"
                        class="icon-input-field"
                        placeholder="Email (Optional)"
                    >
                    <span class="icon-input-right" aria-hidden="true">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    </span>
                </div>

                <div class="icon-input-wrap">
                    <span class="icon-input-prefix" style="color: var(--text-primary); font-weight: 800;">Meja</span>
                    <input
                        type="text"
                        name="table"
                        value="{{ old('table', $customer['table'] ?? '') }}"
                        class="icon-input-field"
                        placeholder="Nomor Meja (Opsional, mis. 05)"
                        maxlength="20"
                    >
                    <span class="icon-input-right" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    </span>
                </div>

                <div style="margin-top: auto; padding-top: 32px; text-align: center;">
                    <button type="submit" class="btn btn-primary" style="padding: 13px 28px; font-size: 0.94rem;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                        <span>Apply Customer</span>
                    </button>
                </div>
            </form>
        </main>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const tabs = document.querySelectorAll('.segmented-option');
        const typeInput = document.getElementById('customer-type-input');
        const heading = document.getElementById('customer-heading');
        const sub = document.getElementById('customer-sub');

        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                tabs.forEach(t => t.classList.remove('active'));
                tab.classList.add('active');
                const val = tab.dataset.type || 'new';
                if (typeInput) typeInput.value = val;
                if (heading) {
                    heading.textContent = val === 'loyal'
                        ? 'Welcome Back, Loyal Customer!'
                        : 'Welcome New Customer!';
                }
                if (sub) {
                    sub.textContent = val === 'loyal'
                        ? 'Terima kasih telah kembali ke WBFC Bandung. Masukkan nama atau nomor HP Anda.'
                        : 'Silakan masukkan nama dan nomor telepon atau alamat email Anda.';
                }
            });
        });
    });
    </script>
</body>
</html>
