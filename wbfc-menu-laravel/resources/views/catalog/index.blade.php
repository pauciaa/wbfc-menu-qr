@extends('layouts.catalog')

@section('title', 'Katalog Menu Digital')

@section('content')
@php
    $tableParam = $activeTable ? ['table' => $activeTable] : [];
@endphp

<section class="hero-banner">
    <div class="container">
        <div class="hero-compact">
            <div>
                <h1 class="hero-title">
                    Menu <span>{{ $cafeInfo['name'] }}</span>
                </h1>
                <p class="hero-desc">
                    Pilih kopi manual brew V60 single origin Papua, espresso based, makanan Nusantara, atau camilan favorit Anda lalu lanjutkan ke keranjang untuk pembayaran di kasir.
                </p>
            </div>

            @if(($cartSummary['count'] ?? 0) > 0)
                <a href="{{ route('order.cart', $tableParam) }}" class="btn btn-dark" style="padding: 11px 20px;">
                    <span>Pesanan Saya ({{ $cartSummary['count'] }} Item)</span>
                    <span style="color: var(--accent);">• Rp{{ number_format($cartSummary['subtotal'], 0, ',', '.') }} &rarr;</span>
                </a>
            @endif
        </div>

        @if($activeTable)
            <div class="qr-welcome-box">
                <div>
                    <strong style="color: var(--text-primary);">Selamat datang di Meja #{{ $activeTable }}!</strong>
                    <div style="font-size: 0.79rem; color: var(--text-secondary);">
                        Tambahkan menu ke keranjang lalu tunjukkan QR Order Code ke kasir WBFC untuk konfirmasi pembayaran.
                    </div>
                </div>
                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                    <a href="{{ route('order.customer.form', $tableParam) }}" class="btn btn-primary btn-sm">
                        {{ !empty($orderCustomer['name']) ? 'Pemesan: ' . $orderCustomer['name'] : 'Isi Name Order' }}
                    </a>
                    <a href="{{ route('catalog.index', ['clear_table' => 1]) }}" class="btn btn-secondary btn-sm">Lepas Meja</a>
                </div>
            </div>
        @endif
    </div>
</section>

<section class="container">
    <div class="filter-shell">
        <form action="{{ route('catalog.index') }}" method="GET" class="filter-form-grid">
            @if($activeTable)
                <input type="hidden" name="table" value="{{ $activeTable }}">
            @endif
            @if($selectedCategory !== '')
                <input type="hidden" name="category" value="{{ $selectedCategory }}">
            @endif

            <div>
                <label for="search-q" class="form-label" style="margin-bottom: 4px;">Cari Menu atau Tasting Notes</label>
                <input
                    id="search-q"
                    type="search"
                    name="q"
                    value="{{ $keyword }}"
                    class="input-control"
                    placeholder="Cari mis. Tolikara, Caramel, Nasgor, Wanagon..."
                >
            </div>

            <div>
                <label for="filter-origin" class="form-label" style="margin-bottom: 4px;">Asal Biji Kopi Papua</label>
                <select id="filter-origin" name="origin" class="select-control" onchange="this.form.submit()">
                    <option value="">Semua Asal Papua</option>
                    @foreach($origins as $origin)
                        <option value="{{ $origin->slug }}" {{ $selectedOrigin === $origin->slug ? 'selected' : '' }}>
                            {{ $origin->name }} ({{ $origin->region }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter-note" class="form-label" style="margin-bottom: 4px;">Filter Tasting Notes</label>
                <select id="filter-note" name="tasting_note" class="select-control" onchange="this.form.submit()">
                    <option value="">Semua Tasting Notes</option>
                    @foreach($tastingNotes as $note)
                        <option value="{{ $note }}" {{ strcasecmp($selectedNote, $note) === 0 ? 'selected' : '' }}>
                            {{ $note }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="display: flex; gap: 8px; align-self: end;">
                <button type="submit" class="btn btn-primary" style="height: 41px; border-radius: 10px;">Cari</button>
                @if($hasActiveFilter)
                    <a href="{{ route('catalog.index', $tableParam) }}" class="btn btn-secondary" style="height: 41px; border-radius: 10px;">Reset</a>
                @endif
            </div>
        </form>

        <nav class="category-tabs" aria-label="Filter Kategori Menu">
            <a
                href="{{ route('catalog.index', array_filter(array_merge($tableParam, ['q' => $keyword, 'origin' => $selectedOrigin, 'tasting_note' => $selectedNote, 'stock' => $stockFilter !== 'all' ? $stockFilter : null]))) }}"
                class="cat-tab {{ $selectedCategory === '' ? 'active' : '' }}"
            >
                <span>Semua Kategori</span>
                <span class="cat-count">{{ $totalMenusCount }}</span>
            </a>

            @foreach($categories as $category)
                <a
                    href="{{ route('catalog.index', array_filter(array_merge($tableParam, ['category' => $category->slug, 'q' => $keyword, 'origin' => $selectedOrigin, 'tasting_note' => $selectedNote, 'stock' => $stockFilter !== 'all' ? $stockFilter : null]))) }}"
                    class="cat-tab {{ $selectedCategory === $category->slug ? 'active' : '' }}"
                >
                    <span>{{ $category->name }}</span>
                    <span class="cat-count">{{ $category->menus_count }}</span>
                </a>
            @endforeach
        </nav>
    </div>

    <div class="active-filters-bar">
        <div>
            Menampilkan <strong>{{ $menus->count() }}</strong> menu
            @if($keyword !== '')
                untuk kata kunci <strong>"{{ $keyword }}"</strong>
            @endif
            @if($selectedOrigin !== '')
                • Origin: <strong>{{ optional($origins->firstWhere('slug', $selectedOrigin))->name ?? $selectedOrigin }}</strong>
            @endif
            @if($selectedNote !== '')
                • Tasting Note: <strong>{{ $selectedNote }}</strong>
            @endif
        </div>

        <div style="display: flex; align-items: center; gap: 8px;">
            @if($stockFilter === 'available')
                <a href="{{ route('catalog.index', array_filter(array_merge($tableParam, ['category' => $selectedCategory, 'q' => $keyword, 'origin' => $selectedOrigin, 'tasting_note' => $selectedNote]))) }}" class="btn btn-secondary btn-sm">
                    Tampilkan Semua Stok
                </a>
            @else
                <a href="{{ route('catalog.index', array_filter(array_merge($tableParam, ['category' => $selectedCategory, 'q' => $keyword, 'origin' => $selectedOrigin, 'tasting_note' => $selectedNote, 'stock' => 'available']))) }}" class="btn btn-secondary btn-sm">
                    Hanya Menu Tersedia
                </a>
            @endif
        </div>
    </div>

    @if($menus->isEmpty())
        <div class="empty-state">
            <h2 style="margin: 0 0 8px; font-size: 1.15rem;">Menu tidak ditemukan</h2>
            <p style="color: var(--text-muted); margin: 0 0 16px;">
                Tidak ada menu yang cocok dengan kombinasi pencarian atau filter yang dipilih.
            </p>
            <a href="{{ route('catalog.index', $tableParam) }}" class="btn btn-primary">Lihat Semua Menu WBFC</a>
        </div>
    @else
        <div class="menu-grid">
            @foreach($menus as $menu)
                <article class="menu-card {{ $menu->is_available ? '' : 'out-of-stock' }}">
                    <a
                        href="{{ route('catalog.show', array_merge(['menu' => $menu->slug], $tableParam)) }}"
                        class="menu-card-media"
                    >
                        <img src="{{ $menu->image_url }}" alt="{{ $menu->name }}" class="menu-card-img" loading="lazy">
                        <div class="card-badges-top">
                            <div>
                                @if($menu->badge)
                                    <span class="badge badge-amber">{{ $menu->badge }}</span>
                                @elseif($menu->is_recommended)
                                    <span class="badge badge-dark">Favorit</span>
                                @endif
                            </div>
                            <span class="badge {{ $menu->is_available ? 'badge-available' : 'badge-unavailable' }}">
                                {{ $menu->is_available ? 'Tersedia' : 'Habis' }}
                            </span>
                        </div>
                    </a>

                    <div class="menu-card-body">
                        <div class="menu-cat-label">
                            {{ $menu->category->name }}
                            @if($menu->portion_label)
                                • {{ $menu->portion_label }}
                            @endif
                        </div>

                        <a href="{{ route('catalog.show', array_merge(['menu' => $menu->slug], $tableParam)) }}">
                            <h2 class="menu-card-title">{{ $menu->name }}</h2>
                        </a>
                        <p class="menu-card-desc">{{ $menu->description }}</p>

                        <div class="origin-inline-box">
                            @if($menu->coffeeOrigin)
                                <span class="note-tag">{{ $menu->coffeeOrigin->name }}: {{ $menu->coffeeOrigin->tasting_notes }}</span>
                            @endif
                            @if(!empty($menu->serving_options))
                                <span class="serving-tag">{{ implode(' / ', $menu->serving_options) }}</span>
                            @endif
                        </div>

                        <div class="menu-card-footer">
                            <span class="menu-price">{{ $menu->formatted_price_range }}</span>

                            @if($menu->is_available)
                                <form action="{{ route('order.cart.add') }}" method="POST" style="margin: 0;">
                                    @csrf
                                    <input type="hidden" name="menu_id" value="{{ $menu->id }}">
                                    @if($activeTable)
                                        <input type="hidden" name="table" value="{{ $activeTable }}">
                                    @endif
                                    <button type="submit" class="btn btn-primary btn-sm">+ Tambah</button>
                                </form>
                            @else
                                <span class="badge badge-unavailable">Habis</span>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>
@endsection
