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
        $mapsEmbedUrl = 'https://maps.google.com/maps?q=' . urlencode('Waanal Brothers Food & Coffee, Jl. Batununggal Indah I No. 66, Bandung') . '&t=&z=16&ie=UTF8&iwloc=&output=embed';
        $mapsOpenUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode('Waanal Brothers Food & Coffee, Jl. Batununggal Indah I No. 66, Mengger, Kec. Bandung Kidul, Kota Bandung, Jawa Barat 40267');
    @endphp

    <header class="site-header">
        <div class="container header-inner public-header-inner">
            <div class="header-top-row">
                <a href="{{ route('catalog.index', $tableQuery) }}" class="brand-link">
                    <img src="{{ asset('images/logo.jpg') }}" alt="Logo WBFC Bandung" class="brand-logo">
                    <div class="brand-text-wrap">
                        <p class="brand-title">{{ $cafeInfo['short_name'] }}</p>
                        <p class="brand-subtitle">Katalog Menu Digital</p>
                    </div>
                </a>

                <span class="status-pill header-status-mobile {{ $cafeInfo['is_open'] ? 'open' : 'closed' }}">
                    <span class="status-dot"></span>
                    {{ $cafeInfo['status_label'] }}
                </span>
            </div>

            <div class="header-actions public-header-actions">
                @if(!empty($resolvedTable))
                    <span class="table-pill" title="Diakses melalui QR Code meja">
                        Meja #{{ $resolvedTable }}
                    </span>
                @endif

                <a href="{{ route('order.customer.form', $tableQuery) }}" class="btn btn-secondary btn-sm header-action-btn" title="Isi atau ubah nama pemesan">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M20 21a8 8 0 0 0-16 0"/></svg>
                    <span>{{ !empty($orderCustomer['name']) ? $orderCustomer['name'] : 'Name Order' }}</span>
                </a>

                <a href="{{ route('order.cart', $tableQuery) }}" class="btn btn-primary btn-sm header-action-btn" title="Buka Keranjang Pesanan">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                    <span>Cart ({{ $cartSummary['count'] ?? 0 }})</span>
                </a>

                <span class="status-pill header-status-desktop {{ $cafeInfo['is_open'] ? 'open' : 'closed' }}">
                    <span class="status-dot"></span>
                    {{ $cafeInfo['status_label'] }}
                </span>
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

    <footer class="site-footer" id="lokasi-kafe">
        <div class="container">
            <div class="footer-maps-grid">
                <div class="footer-info-card">
                    <div>
                        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 12px;">
                            <img src="{{ asset('images/logo.jpg') }}" alt="Logo WBFC Bandung" style="width: 46px; height: 46px; border-radius: 12px; object-fit: cover; border: 2px solid var(--accent);">
                            <div>
                                <strong style="color: var(--text-primary); font-size: 1rem; display: block;">{{ $cafeInfo['name'] }}</strong>
                                <span style="font-size: 0.78rem; color: var(--accent-text); font-weight: 700;">100% Kopi Single Origin Pedalaman Papua</span>
                            </div>
                        </div>

                        <p style="margin: 0 0 8px; color: var(--text-secondary); line-height: 1.55;">
                            <strong style="color: var(--text-primary);">Alamat:</strong><br>
                            {{ $cafeInfo['full_address'] }}
                        </p>
                        <p style="margin: 0 0 6px; color: var(--text-secondary);">
                            <strong style="color: var(--text-primary);">Jam Operasional:</strong> {{ $cafeInfo['operational_days'] }}, {{ $cafeInfo['operational_hours'] }}
                        </p>
                        <p style="margin: 0; color: var(--text-secondary);">
                            <strong style="color: var(--text-primary);">Telp / WhatsApp:</strong> {{ $cafeInfo['phone'] }} • Instagram: {{ $cafeInfo['instagram'] }}
                        </p>
                    </div>

                    <div style="display: flex; gap: 10px; flex-wrap: wrap; padding-top: 10px; border-top: 1px solid var(--border-subtle);">
                        <a href="{{ $mapsOpenUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            <span>Buka di Google Maps</span>
                        </a>
                        <a href="{{ route('catalog.index', $tableQuery) }}#daftar-menu" class="btn btn-secondary btn-sm">
                            Kembali ke Daftar Menu &uarr;
                        </a>
                    </div>
                </div>

                <div class="footer-map-card">
                    <iframe
                        class="footer-map-iframe"
                        src="{{ $mapsEmbedUrl }}"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        title="Peta Lokasi Waanal Brothers Food & Coffee Bandung"
                        allowfullscreen
                    ></iframe>
                </div>

                {{-- Galeri Suasana Kafe (Foto dari public/images/Cafe/ + Lightbox Modal) --}}
                <div class="footer-gallery-card" aria-label="Galeri Suasana Kafe WBFC">
                    <div class="footer-gallery-header">
                        <div>
                            <strong style="color: var(--text-primary); font-size: 0.96rem; display: block;">Galeri Suasana Kafe</strong>
                            <span style="font-size: 0.74rem; color: var(--text-muted);">Klik foto untuk memperbesar</span>
                        </div>
                    </div>

                    @if(!empty($cafeGalleryPhotos))
                        @php
                            $previewGallery = array_slice($cafeGalleryPhotos, 0, 6);
                            $remainingGallery = max(0, count($cafeGalleryPhotos) - 6);
                        @endphp
                        <div class="footer-gallery-grid">
                            @foreach($previewGallery as $gIdx => $photo)
                                <button
                                    type="button"
                                    class="footer-gallery-thumb"
                                    data-open-lightbox="{{ $gIdx }}"
                                    aria-label="Lihat foto suasana kafe {{ $gIdx + 1 }}"
                                >
                                    <img src="{{ $photo['url'] }}" alt="Suasana WBFC Bandung {{ $gIdx + 1 }}" loading="lazy">
                                    @if($gIdx === 5 && $remainingGallery > 0)
                                        <span class="footer-gallery-more-overlay">+{{ $remainingGallery }}</span>
                                    @endif
                                </button>
                            @endforeach
                        </div>

                        <div style="display: flex; justify-content: flex-end; padding-top: 4px;">
                            <button type="button" class="btn btn-secondary btn-sm" data-open-lightbox="0">
                                Lihat Semua Foto &rarr;
                            </button>
                        </div>
                    @else
                        <div style="text-align: center; padding: 24px 10px; font-size: 0.8rem; color: var(--text-muted);">
                            Belum ada foto galeri kafe.
                        </div>
                    @endif
                </div>
            </div>

            <div style="text-align: center; margin-top: 18px; font-size: 0.76rem; color: var(--text-muted);">
                &copy; {{ date('Y') }} {{ $cafeInfo['name'] }} Bandung • Katalog Menu Digital QR Code
            </div>
        </div>
    </footer>

    {{-- Lightbox / Popup Modal Galeri Suasana Kafe --}}
    @if(!empty($cafeGalleryPhotos))
        <div id="cafe-gallery-lightbox" class="gallery-lightbox hidden" role="dialog" aria-modal="true" aria-label="Galeri Foto Suasana Kafe">
            <div class="gallery-lb-topbar">
                <span class="gallery-lb-counter" id="gallery-lb-counter">1 / {{ count($cafeGalleryPhotos) }}</span>
                <button type="button" class="gallery-lb-btn" id="gallery-lb-close" aria-label="Tutup galeri">&times;</button>
            </div>

            <div class="gallery-lb-stage">
                <button type="button" class="gallery-lb-btn" id="gallery-lb-prev" aria-label="Foto sebelumnya">&#8249;</button>
                <img id="gallery-lb-img" class="gallery-lb-img" src="{{ $cafeGalleryPhotos[0]['url'] }}" alt="Foto Suasana Kafe WBFC">
                <button type="button" class="gallery-lb-btn" id="gallery-lb-next" aria-label="Foto berikutnya">&#8250;</button>
            </div>

            <div class="gallery-lb-thumbs" id="gallery-lb-thumbs">
                @foreach($cafeGalleryPhotos as $lbIdx => $photo)
                    <button type="button" class="gallery-lb-mini {{ $lbIdx === 0 ? 'active' : '' }}" data-lb-idx="{{ $lbIdx }}" aria-label="Pilih foto {{ $lbIdx + 1 }}">
                        <img src="{{ $photo['url'] }}" alt="Thumbnail kafe {{ $lbIdx + 1 }}" loading="lazy">
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const toast = document.getElementById('customer-toast');
        if (toast) {
            setTimeout(() => { toast.style.display = 'none'; }, 4500);
        }

        // Lightbox Galeri Suasana Kafe
        const galleryUrls = @json(array_column($cafeGalleryPhotos ?? [], 'url'));
        const lightbox = document.getElementById('cafe-gallery-lightbox');
        const lbImg = document.getElementById('gallery-lb-img');
        const lbCounter = document.getElementById('gallery-lb-counter');
        const lbPrev = document.getElementById('gallery-lb-prev');
        const lbNext = document.getElementById('gallery-lb-next');
        const lbClose = document.getElementById('gallery-lb-close');
        const lbMinis = document.querySelectorAll('#gallery-lb-thumbs .gallery-lb-mini');
        let lbCurrent = 0;

        function renderLightbox(idx) {
            if (!galleryUrls.length || !lbImg) return;
            lbCurrent = (idx + galleryUrls.length) % galleryUrls.length;
            lbImg.src = galleryUrls[lbCurrent];
            if (lbCounter) lbCounter.textContent = (lbCurrent + 1) + ' / ' + galleryUrls.length;
            lbMinis.forEach((btn, i) => {
                const isAct = i === lbCurrent;
                btn.classList.toggle('active', isAct);
                if (isAct) btn.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
            });
        }

        function openLightbox(idx) {
            if (!lightbox || !galleryUrls.length) return;
            renderLightbox(idx);
            lightbox.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeLightbox() {
            if (!lightbox) return;
            lightbox.classList.add('hidden');
            document.body.style.overflow = '';
        }

        document.querySelectorAll('[data-open-lightbox]').forEach(function (el) {
            el.addEventListener('click', function () {
                openLightbox(parseInt(el.dataset.openLightbox || '0', 10));
            });
        });

        lbMinis.forEach(function (btn) {
            btn.addEventListener('click', function () {
                renderLightbox(parseInt(btn.dataset.lbIdx || '0', 10));
            });
        });

        if (lbPrev) lbPrev.addEventListener('click', () => renderLightbox(lbCurrent - 1));
        if (lbNext) lbNext.addEventListener('click', () => renderLightbox(lbCurrent + 1));
        if (lbClose) lbClose.addEventListener('click', closeLightbox);

        if (lightbox) {
            lightbox.addEventListener('click', function (e) {
                if (e.target === lightbox) closeLightbox();
            });

            document.addEventListener('keydown', function (e) {
                if (lightbox.classList.contains('hidden')) return;
                if (e.key === 'Escape') closeLightbox();
                if (e.key === 'ArrowLeft') renderLightbox(lbCurrent - 1);
                if (e.key === 'ArrowRight') renderLightbox(lbCurrent + 1);
            });
        }
    });
    </script>

    @stack('scripts')
</body>
</html>
