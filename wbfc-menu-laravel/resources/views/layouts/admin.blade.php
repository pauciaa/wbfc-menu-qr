<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard Admin') — Panel Admin WBFC Bandung</title>
    <link rel="stylesheet" href="{{ asset('css/wbfc.css') }}">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="{{ route('admin.dashboard') }}" class="brand-link">
                <img src="{{ asset('images/logo.jpg') }}" alt="Logo WBFC" class="brand-logo">
                <div>
                    <p class="brand-title">Panel Admin WBFC</p>
                    <p class="brand-subtitle">{{ $cafeInfo['address'] }}</p>
                </div>
            </a>

            <nav class="admin-nav" aria-label="Navigasi Admin">
                <a href="{{ route('admin.dashboard') }}" class="admin-nav-link {{ request()->routeIs('admin.dashboard') || request()->routeIs('admin.menus.*') ? 'active' : '' }}">
                    Dashboard &amp; Menu
                </a>
                <a href="{{ route('admin.categories.index') }}" class="admin-nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
                    Kategori
                </a>
                <a href="{{ route('admin.origins.index') }}" class="admin-nav-link {{ request()->routeIs('admin.origins.*') ? 'active' : '' }}">
                    Narasi Menu &amp; Kopi Papua
                </a>
                <a href="{{ route('admin.orders.index') }}" class="admin-nav-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                    Pesanan Kasir &amp; QR
                </a>
                <a href="{{ route('admin.gallery.index') }}" class="admin-nav-link {{ request()->routeIs('admin.gallery.*') ? 'active' : '' }}">
                    Galeri Kafe
                </a>
                <a href="{{ route('catalog.index') }}" target="_blank" class="admin-nav-link">
                    Katalog Publik &#8599;
                </a>

                <form action="{{ route('admin.logout') }}" method="POST" style="display: inline;">
                    @csrf
                    <button type="submit" class="btn btn-danger btn-sm">Keluar</button>
                </form>
            </nav>
        </div>
    </header>

    <main class="container" style="padding-bottom: 42px;">
        @if(session('success'))
            <div class="alert alert-success" style="margin-top: 18px;">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger" style="margin-top: 18px;">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger" style="margin-top: 18px;">
                <strong>Terdapat kesalahan input:</strong>
                <ul style="margin: 6px 0 0 18px; padding: 0;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>
