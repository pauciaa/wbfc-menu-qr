@extends('layouts.catalog')

@section('title', 'Katalog Menu Digital')

@section('content')
@php
    $tableParam = $activeTable ? ['table' => $activeTable] : [];
    $heroSlides = array_slice($cafePhotos ?? [], 0, 8);
    $initialMenuBg = count($heroSlides) > 1 ? asset($heroSlides[1]) : (count($heroSlides) === 1 ? asset($heroSlides[0]) : '');
@endphp

{{-- 1. HERO / WELCOME SCREEN FULL-HEIGHT DENGAN FOTO KAFE & SLIDER MENU BESTSELLER --}}
<section class="welcome-hero" id="welcome-hero" aria-label="Selamat Datang di Waanal Brothers Food & Coffee">
    <div class="welcome-hero-slides" id="hero-slides-container">
        @forelse($heroSlides as $idx => $photoPath)
            <div
                class="welcome-hero-slide {{ $idx === 0 ? 'active' : '' }}"
                data-slide-idx="{{ $idx }}"
                data-photo-url="{{ asset($photoPath) }}"
                style="background-image: url('{{ asset($photoPath) }}');"
            ></div>
        @empty
            <div class="welcome-hero-slide active" style="background: linear-gradient(135deg, #25221d, #3a3329);"></div>
        @endforelse
    </div>
    <div class="welcome-hero-overlay"></div>

    <div class="container welcome-hero-content">
        <div class="welcome-hero-grid">
            <div>
                <div class="welcome-kicker">
                    <span style="flex-shrink: 0;">&#9749;</span>
                    <span>Selamat Datang di {{ $cafeInfo['short_name'] }} Bandung</span>
                    @if($activeTable)
                        <span class="welcome-table-badge">
                            Meja #{{ $activeTable }}
                        </span>
                    @endif
                </div>

                <h1 class="welcome-title">
                    Nikmati Sajian Hangat <span>{{ $cafeInfo['name'] }}</span>
                </h1>

                <p class="welcome-subtitle" style="margin-bottom: 0;">
                    Rasakan autentisitas kopi Arabika single origin pedalaman Papua, racikan espresso signature, hidangan Nusantara, hingga camilan khas Bandung langsung dari meja Anda.
                </p>

                {{-- Tombol CTA "Lihat Menu ↓" diposisikan seimbang di bagian bawah kolom kiri Hero --}}
                <div class="welcome-cta-row" style="margin-top: 34px; margin-bottom: 0;">
                    <a href="#daftar-menu" class="btn-hero-cta" id="cta-lihat-menu">
                        <span>Lihat Menu</span>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/></svg>
                    </a>
                </div>
            </div>

            {{-- Carousel Kartu Menu Bestseller (Bersih: Foto, Badge Bestseller, Kategori, Nama, Deskripsi Singkat) --}}
            @if(isset($bestsellerMenus) && $bestsellerMenus->isNotEmpty())
                <aside class="bestseller-hero-card bestseller-carousel" id="bestseller-carousel" aria-label="Menu Bestseller WBFC">
                    @foreach($bestsellerMenus as $bIdx => $item)
                        <div class="bestseller-slide {{ $bIdx === 0 ? 'active' : '' }}" data-bestseller-idx="{{ $bIdx }}">
                            <div class="bestseller-hero-img-wrap">
                                <img src="{{ $item->image_url }}" alt="{{ $item->name }}" loading="{{ $bIdx === 0 ? 'eager' : 'lazy' }}">
                                <div class="card-badges-top">
                                    <span class="badge badge-amber">&#9733; Menu Bestseller</span>
                                </div>
                            </div>
                            <div class="bestseller-hero-body" style="padding-bottom: 12px;">
                                <div class="menu-cat-label">{{ $item->category->name }}</div>
                                <h2 style="font-size: 1.15rem; font-weight: 900; margin: 0 0 6px; color: var(--text-primary);">
                                    {{ $item->name }}
                                </h2>
                                <p style="font-size: 0.83rem; color: var(--text-secondary); margin: 0; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                    {{ $item->description }}
                                </p>
                            </div>
                        </div>
                    @endforeach

                    @if($bestsellerMenus->count() > 1)
                        <div class="bestseller-carousel-controls">
                            <div class="bestseller-dots" id="bestseller-dots" role="tablist" aria-label="Pilih Menu Bestseller">
                                @foreach($bestsellerMenus as $bIdx => $item)
                                    <button
                                        type="button"
                                        class="bestseller-dot {{ $bIdx === 0 ? 'active' : '' }}"
                                        data-bs-dot="{{ $bIdx }}"
                                        aria-label="Menu bestseller {{ $bIdx + 1 }}: {{ $item->name }}"
                                    ></button>
                                @endforeach
                            </div>
                            <div class="bestseller-arrows">
                                <button type="button" class="bestseller-arrow-btn" id="bs-prev-btn" aria-label="Menu bestseller sebelumnya">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                                </button>
                                <button type="button" class="bestseller-arrow-btn" id="bs-next-btn" aria-label="Menu bestseller berikutnya">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                                </button>
                            </div>
                        </div>
                    @endif
                </aside>
            @endif
        </div>
    </div>
</section>

{{-- 2. SECTION DAFTAR MENU DENGAN BACKGROUND SUASANA KAFE TERSINKRONISASI --}}
<section class="menu-catalog-section" id="daftar-menu" style="scroll-margin-top: 66px;">
    @if($initialMenuBg !== '')
        <div class="menu-catalog-bg" id="menu-catalog-bg" style="background-image: url('{{ $initialMenuBg }}');"></div>
    @endif
    <div class="menu-catalog-overlay"></div>

    <div class="container menu-catalog-inner">
        @if($activeTable)
            <div class="qr-welcome-box" style="margin-top: 0; margin-bottom: 16px;">
                <div>
                    <strong style="color: var(--text-primary);">Pesanan Aktif untuk Meja #{{ $activeTable }}</strong>
                    <div style="font-size: 0.79rem; color: var(--text-secondary);">
                        Pilih menu di bawah, lalu lanjutkan ke keranjang untuk mengisi Name Order &amp; mendapatkan QR pembayaran kasir.
                    </div>
                </div>
                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                    @if(($cartSummary['count'] ?? 0) > 0)
                        <a href="{{ route('order.cart', $tableParam) }}" class="btn btn-primary btn-sm">
                            Lanjut ke Keranjang ({{ $cartSummary['count'] }})
                        </a>
                    @endif
                    <a href="{{ route('catalog.index', ['clear_table' => 1]) }}#daftar-menu" class="btn btn-secondary btn-sm">Lepas Meja</a>
                </div>
            </div>
        @endif

        <div class="filter-shell" style="margin-top: 0;">
            <form action="{{ route('catalog.index') }}#daftar-menu" method="GET" class="filter-form-grid">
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
                        <a href="{{ route('catalog.index', $tableParam) }}#daftar-menu" class="btn btn-secondary" style="height: 41px; border-radius: 10px;">Reset</a>
                    @endif
                </div>
            </form>

            <nav class="category-tabs" aria-label="Filter Kategori Menu">
                <a
                    href="{{ route('catalog.index', array_filter(array_merge($tableParam, ['q' => $keyword, 'origin' => $selectedOrigin, 'tasting_note' => $selectedNote, 'stock' => $stockFilter !== 'all' ? $stockFilter : null]))) }}#daftar-menu"
                    class="cat-tab {{ $selectedCategory === '' ? 'active' : '' }}"
                >
                    <span>Semua Kategori</span>
                    <span class="cat-count">{{ $totalMenusCount }}</span>
                </a>

                @foreach($categories as $category)
                    <a
                        href="{{ route('catalog.index', array_filter(array_merge($tableParam, ['category' => $category->slug, 'q' => $keyword, 'origin' => $selectedOrigin, 'tasting_note' => $selectedNote, 'stock' => $stockFilter !== 'all' ? $stockFilter : null]))) }}#daftar-menu"
                        class="cat-tab {{ $selectedCategory === $category->slug ? 'active' : '' }}"
                    >
                        <span>{{ $category->name }}</span>
                        <span class="cat-count">{{ $category->menus_count }}</span>
                    </a>
                @endforeach
            </nav>
        </div>

        <div class="active-filters-bar">
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <span>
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
                </span>

                <span class="ppn-notice-bar">
                    <span>&#9432;</span>
                    @if(!empty($ppnConfig['enabled']) && $ppnConfig['rate'] > 0)
                        <span>Harga menu belum termasuk PPN ({{ $ppnConfig['formatted_rate'] }}%)</span>
                    @else
                        <span>Harga menu belum termasuk PPN (PPN saat ini nonaktif / 0%)</span>
                    @endif
                </span>
            </div>

            <div style="display: flex; align-items: center; gap: 8px;">
                @if($stockFilter === 'available')
                    <a href="{{ route('catalog.index', array_filter(array_merge($tableParam, ['category' => $selectedCategory, 'q' => $keyword, 'origin' => $selectedOrigin, 'tasting_note' => $selectedNote]))) }}#daftar-menu" class="btn btn-secondary btn-sm">
                        Tampilkan Semua Stok
                    </a>
                @else
                    <a href="{{ route('catalog.index', array_filter(array_merge($tableParam, ['category' => $selectedCategory, 'q' => $keyword, 'origin' => $selectedOrigin, 'tasting_note' => $selectedNote, 'stock' => 'available']))) }}#daftar-menu" class="btn btn-secondary btn-sm">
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
                <a href="{{ route('catalog.index', $tableParam) }}#daftar-menu" class="btn btn-primary">Lihat Semua Menu WBFC</a>
            </div>
        @else
            <div class="menu-grid" style="margin-bottom: 8px;">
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
                                @elseif($menu->tasting_notes)
                                    <span class="note-tag">{{ $menu->tasting_notes }}</span>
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
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Custom eased smooth scroll untuk tombol "Lihat Menu ↓"
    function smoothScrollToElement(targetEl, durationMs) {
        if (!targetEl) return;
        const headerOffset = 68;
        const startY = window.pageYOffset;
        const targetY = targetEl.getBoundingClientRect().top + startY - headerOffset;
        const distance = targetY - startY;
        const startTime = performance.now();

        function easeInOutCubic(t) {
            return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
        }

        function step(now) {
            const elapsed = now - startTime;
            const progress = Math.min(elapsed / durationMs, 1);
            window.scrollTo(0, startY + distance * easeInOutCubic(progress));
            if (progress < 1) {
                requestAnimationFrame(step);
            }
        }

        requestAnimationFrame(step);
    }

    const ctaBtn = document.getElementById('cta-lihat-menu');
    const menuSection = document.getElementById('daftar-menu');
    if (ctaBtn && menuSection) {
        ctaBtn.addEventListener('click', function (e) {
            e.preventDefault();
            smoothScrollToElement(menuSection, 780);
        });
    }

    // 2. Slider foto suasana kafe di Hero + sinkronisasi halus background section daftar menu
    const slides = document.querySelectorAll('#hero-slides-container .welcome-hero-slide');
    const thumbs = document.querySelectorAll('#cafe-thumb-strip .cafe-thumb-btn');
    const menuBg = document.getElementById('menu-catalog-bg');
    let currentSlide = 0;

    function showSlide(index) {
        if (!slides.length) return;
        currentSlide = (index + slides.length) % slides.length;
        slides.forEach((el, i) => el.classList.toggle('active', i === currentSlide));
        thumbs.forEach((btn, i) => btn.classList.toggle('active', i === currentSlide));

        if (menuBg && slides[currentSlide] && slides[currentSlide].dataset.photoUrl) {
            menuBg.style.backgroundImage = "url('" + slides[currentSlide].dataset.photoUrl + "')";
        }
    }

    if (slides.length > 1) {
        let heroTimer = setInterval(() => showSlide(currentSlide + 1), 5200);
        thumbs.forEach((btn) => {
            btn.addEventListener('click', function () {
                const idx = parseInt(btn.dataset.gotoSlide || '0', 10);
                showSlide(idx);
                clearInterval(heroTimer);
                heroTimer = setInterval(() => showSlide(currentSlide + 1), 5200);
            });
        });
    }

    // 3. Slider / Carousel Menu Bestseller (auto-slide halus + tombol panah + indikator dots)
    const bsCarousel = document.getElementById('bestseller-carousel');
    const bsSlides = document.querySelectorAll('#bestseller-carousel .bestseller-slide');
    const bsDots = document.querySelectorAll('#bestseller-dots .bestseller-dot');
    const bsPrev = document.getElementById('bs-prev-btn');
    const bsNext = document.getElementById('bs-next-btn');
    let currentBs = 0;

    function showBestseller(index) {
        if (!bsSlides.length) return;
        currentBs = (index + bsSlides.length) % bsSlides.length;
        bsSlides.forEach((el, i) => el.classList.toggle('active', i === currentBs));
        bsDots.forEach((dot, i) => dot.classList.toggle('active', i === currentBs));
    }

    if (bsSlides.length > 1) {
        let bsTimer = setInterval(() => showBestseller(currentBs + 1), 4500);
        const resetBsTimer = () => {
            clearInterval(bsTimer);
            bsTimer = setInterval(() => showBestseller(currentBs + 1), 4500);
        };

        if (bsPrev) {
            bsPrev.addEventListener('click', () => { showBestseller(currentBs - 1); resetBsTimer(); });
        }
        if (bsNext) {
            bsNext.addEventListener('click', () => { showBestseller(currentBs + 1); resetBsTimer(); });
        }
        bsDots.forEach((dot) => {
            dot.addEventListener('click', () => {
                showBestseller(parseInt(dot.dataset.bsDot || '0', 10));
                resetBsTimer();
            });
        });
        if (bsCarousel) {
            bsCarousel.addEventListener('mouseenter', () => clearInterval(bsTimer));
            bsCarousel.addEventListener('mouseleave', resetBsTimer);
        }
    }

    // Jika ada filter/pencarian aktif, langsung smooth scroll ke #daftar-menu
    @if($hasActiveFilter)
        if (menuSection) {
            smoothScrollToElement(menuSection, 600);
        }
    @endif
});
</script>
@endpush
