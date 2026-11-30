<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin — {{ $cafeInfo['name'] }}</title>
    <link rel="stylesheet" href="{{ asset('css/wbfc.css') }}">
</head>
<body>
    <div class="login-shell">
        <div class="login-card">
            <div style="text-align: center; margin-bottom: 22px;">
                <img src="{{ asset('images/logo.jpg') }}" alt="Logo WBFC Bandung" style="width: 66px; height: 66px; border-radius: 16px; object-fit: cover; margin: 0 auto 12px; border: 2px solid var(--border-strong);">
                <h1 style="font-size: 1.35rem; font-weight: 800; margin: 0;">Login Admin WBFC</h1>
                <p style="font-size: 0.84rem; color: var(--text-muted); margin: 4px 0 0;">
                    {{ $cafeInfo['name'] }} • {{ $cafeInfo['address'] }}
                </p>
            </div>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('admin.login.submit') }}" method="POST">
                @csrf

                <div class="form-group">
                    <label for="email" class="form-label">Email Admin</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        class="input-control"
                        placeholder="admin@wbfcbandung.id"
                        autocomplete="username"
                        required
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <div style="position: relative; display: flex; align-items: center;">
                        <input
                            id="password"
                            type="password"
                            name="password"
                            class="input-control"
                            style="padding-right: 76px;"
                            placeholder="Masukkan password admin"
                            autocomplete="current-password"
                            required
                        >
                        <button
                            type="button"
                            id="toggle-pass-btn"
                            style="position: absolute; right: 10px; border: none; background: transparent; color: var(--text-muted); font-size: 0.76rem; font-weight: 700; cursor: pointer; padding: 4px 6px;"
                        >
                            Lihat
                        </button>
                    </div>
                </div>

                <div class="form-group" style="display: flex; align-items: center; justify-content: space-between;">
                    <label class="checkbox-row">
                        <input type="checkbox" name="remember" value="1">
                        <span>Ingat sesi saya</span>
                    </label>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 11px;">
                    Masuk ke Dashboard Admin
                </button>
            </form>

            @if(app()->isLocal())
                <div style="margin-top: 16px; padding: 11px 13px; border-radius: 12px; background: var(--bg-surface-2); border: 1px solid var(--border-subtle); font-size: 0.78rem; color: var(--text-secondary);">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
                        <div>
                            <strong style="color: var(--text-primary);">Akun Admin Lokal:</strong><br>
                            <code>admin@wbfcbandung.id</code> / <code>wbfcadmin123</code>
                        </div>
                        <button type="button" id="fill-demo-btn" class="btn btn-outline btn-sm">Isi Otomatis</button>
                    </div>
                </div>
            @endif

            <div style="margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--border-subtle); text-align: center; font-size: 0.82rem;">
                <a href="{{ route('catalog.index') }}" style="color: var(--text-secondary);">
                    &larr; Kembali ke Katalog Menu Pelanggan
                </a>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const passInput = document.getElementById('password');
        const toggleBtn = document.getElementById('toggle-pass-btn');
        if (passInput && toggleBtn) {
            toggleBtn.addEventListener('click', function () {
                const isHidden = passInput.type === 'password';
                passInput.type = isHidden ? 'text' : 'password';
                toggleBtn.textContent = isHidden ? 'Tutup' : 'Lihat';
            });
        }

        const fillBtn = document.getElementById('fill-demo-btn');
        const emailInput = document.getElementById('email');
        if (fillBtn && emailInput && passInput) {
            fillBtn.addEventListener('click', function () {
                emailInput.value = 'admin@wbfcbandung.id';
                passInput.value = 'wbfcadmin123';
            });
        }
    });
    </script>
</body>
</html>
