@extends('layouts.catalog')

@section('title', $menu->name)

@section('content')
@php
    $tableParam = $activeTable ? ['table' => $activeTable] : [];
    $defaultServing = is_array($menu->serving_options) && count($menu->serving_options) > 0 ? $menu->serving_options[0] : '';
    $defaultFlavor = is_array($menu->flavor_options) && count($menu->flavor_options) > 0 ? $menu->flavor_options[0] : '';
    $hasNarrative = !empty($menu->story) || !empty($menu->tasting_notes) || !empty($menu->serving_recommendation);
@endphp

<div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('catalog.index', $tableParam) }}#daftar-menu">Katalog Menu</a>
        <span>/</span>
        <a href="{{ route('catalog.index', array_merge($tableParam, ['category' => $menu->category->slug])) }}#daftar-menu">
            {{ $menu->category->name }}
        </a>
        <span>/</span>
        <span style="color: var(--text-primary); font-weight: 700;">{{ $menu->name }}</span>
    </nav>

    <article class="detail-grid">
        <div class="detail-image-card">
            <img src="{{ $menu->image_url }}" alt="{{ $menu->name }}" style="{{ $menu->is_available ? '' : 'filter: grayscale(85%); opacity: 0.78;' }}">
            <div class="card-badges-top">
                <div>
                    @if($menu->badge)
                        <span class="badge badge-amber">{{ $menu->badge }}</span>
                    @endif
                </div>
                <span class="badge {{ $menu->is_available ? 'badge-available' : 'badge-unavailable' }}">
                    {{ $menu->is_available ? 'Tersedia' : 'Stok Habis' }}
                </span>
            </div>
        </div>

        <div class="detail-info-card">
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <span class="menu-cat-label" style="margin: 0;">{{ $menu->category->name }}</span>
                @if($menu->sub_group)
                    <span class="serving-tag">{{ $menu->sub_group }}</span>
                @endif
                @if($menu->portion_label)
                    <span class="serving-tag">{{ $menu->portion_label }}</span>
                @endif
            </div>

            <h1 class="detail-title">{{ $menu->name }}</h1>

            <div class="detail-price-box">
                <div>
                    <div style="font-size: 0.72rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em;">
                        Harga Menu
                    </div>
                    <div id="dynamic-price" class="detail-price-value">{{ $menu->formatted_price_range }}</div>
                    <div style="font-size: 0.72rem; color: var(--accent-text); font-weight: 600; margin-top: 2px;">
                        @if(!empty($ppnConfig['enabled']) && $ppnConfig['rate'] > 0)
                            *Harga menu belum termasuk PPN {{ $ppnConfig['formatted_rate'] }}%
                        @else
                            *Harga menu belum termasuk PPN (PPN saat ini 0%)
                        @endif
                    </div>
                </div>
                <div style="margin-left: auto; text-align: right;">
                    <span class="badge {{ $menu->is_available ? 'badge-available' : 'badge-unavailable' }}">
                        {{ $menu->is_available ? 'Tersedia untuk Dipesan' : 'Maaf, Stok Habis' }}
                    </span>
                </div>
            </div>

            <form action="{{ route('order.cart.add') }}" method="POST">
                @csrf
                <input type="hidden" name="menu_id" value="{{ $menu->id }}">
                <input type="hidden" name="serving_option" id="selected-serving-input" value="{{ $defaultServing }}">
                <input type="hidden" name="flavor_option" id="selected-flavor-input" value="{{ $defaultFlavor }}">
                @if($activeTable)
                    <input type="hidden" name="table" value="{{ $activeTable }}">
                @endif

                @if(!empty($menu->serving_options))
                    <div class="detail-section-label">Pilihan Penyajian</div>
                    <div class="serving-selector" id="serving-selector">
                        @foreach($menu->serving_options as $index => $option)
                            @php
                                $isIcedOption = stripos($option, 'iced') !== false || stripos($option, 'dingin') !== false;
                                $isHotOption = stripos($option, 'hot') !== false;
                                $optionPrice = $menu->price;
                                if ($isHotOption && $menu->price_hot) {
                                    $optionPrice = $menu->price_hot;
                                } elseif ($isIcedOption && $menu->price_iced) {
                                    $optionPrice = $menu->price_iced;
                                }
                            @endphp
                            <button
                                type="button"
                                class="serving-option-btn {{ $index === 0 ? 'active' : '' }}"
                                data-value="{{ $option }}"
                                data-price="Rp{{ number_format($optionPrice, 0, ',', '.') }}"
                            >
                                {{ $option }}
                                @if($menu->price_hot && $menu->price_iced && $menu->price_hot !== $menu->price_iced)
                                    — Rp{{ number_format($optionPrice, 0, ',', '.') }}
                                @endif
                            </button>
                        @endforeach
                    </div>
                @endif

                @if(!empty($menu->flavor_options))
                    <div class="detail-section-label">Pilihan Varian / Rasa</div>
                    <div class="serving-selector" id="flavor-selector">
                        @foreach($menu->flavor_options as $index => $flavor)
                            <button
                                type="button"
                                class="serving-option-btn {{ $index === 0 ? 'active' : '' }}"
                                data-value="{{ $flavor }}"
                            >
                                {{ $flavor }}
                            </button>
                        @endforeach
                    </div>
                @endif

                <div class="detail-section-label">Deskripsi Menu</div>
                <p style="margin: 0 0 12px; color: var(--text-secondary);">{{ $menu->description }}</p>

                @if($menu->composition)
                    <div class="detail-section-label">Komposisi &amp; Bahan Utama</div>
                    <p style="margin: 0 0 18px; color: var(--text-secondary);">{{ $menu->composition }}</p>
                @endif

                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; padding-top: 14px; border-top: 1px solid var(--border-subtle);">
                    <div style="display: inline-flex; align-items: center; gap: 8px; border: 1px solid var(--border-medium); background: var(--bg-surface-2); border-radius: 999px; padding: 4px 10px;">
                        <button type="button" id="qty-dec" class="qty-btn" style="border: none; background: transparent;">-</button>
                        <input type="number" name="quantity" id="qty-input" value="1" min="1" max="50" style="width: 34px; text-align: center; border: none; outline: none; background: transparent; color: var(--text-primary); font-weight: 800; font-family: inherit;">
                        <button type="button" id="qty-inc" class="qty-btn" style="border: none; background: transparent;">+</button>
                    </div>

                    <button type="submit" class="btn btn-primary" {{ $menu->is_available ? '' : 'disabled' }}>
                        {{ $menu->is_available ? '+ Tambah ke Keranjang' : 'Stok Sedang Habis' }}
                    </button>

                    <a href="{{ route('catalog.index', $tableParam) }}#daftar-menu" class="btn btn-secondary">Kembali</a>
                </div>
            </form>
        </div>
    </article>

    {{-- Panel Detail & Cerita Menu untuk SELURUH Kategori --}}
    @if($hasNarrative)
        <section class="menu-narrative-panel" aria-label="Cerita dan Karakter Menu">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-bottom: 12px;">
                <div>
                    <span class="badge badge-amber" style="margin-bottom: 5px;">Cerita &amp; Karakter Menu</span>
                    <h2 style="font-size: 1.06rem; font-weight: 800; margin: 0; color: var(--text-primary);">
                        Mengenal Lebih Dekat {{ $menu->name }}
                    </h2>
                </div>
                @if($menu->tasting_notes)
                    <span class="note-tag" style="font-size: 0.78rem; padding: 5px 11px;">
                        Catatan Rasa: {{ $menu->tasting_notes }}
                    </span>
                @endif
            </div>

            @if($menu->story)
                <div class="detail-section-label" style="margin-top: 4px;">Cerita Menu</div>
                <p style="margin: 0 0 14px; color: var(--text-secondary); line-height: 1.65;">
                    {{ $menu->story }}
                </p>
            @endif

            @if($menu->serving_recommendation)
                <div class="detail-section-label">Rekomendasi Penyajian &amp; Pairing</div>
                <p style="margin: 0; color: var(--text-secondary); line-height: 1.6;">
                    {{ $menu->serving_recommendation }}
                </p>
            @endif
        </section>
    @endif

    {{-- Panel Edukasi Kopi Single Origin Papua (khusus V60) --}}
    @if($menu->coffeeOrigin)
        <section class="papua-edu-panel" aria-label="Edukasi Kopi Single Origin Papua">
            <div class="papua-edu-header">
                <div>
                    <span class="badge badge-amber" style="margin-bottom: 6px;">Edukasi Kopi Single Origin Papua</span>
                    <h2 class="papua-edu-title">Asal Biji: {{ $menu->coffeeOrigin->name }} — 100% Full Arabika Papua</h2>
                </div>
                <a href="{{ route('catalog.index', array_merge($tableParam, ['origin' => $menu->coffeeOrigin->slug])) }}#daftar-menu" class="btn btn-outline btn-sm">
                    Filter Origin {{ $menu->coffeeOrigin->name }}
                </a>
            </div>

            <div class="papua-specs-grid">
                <div class="papua-spec-item">
                    <div class="papua-spec-label">Wilayah Asal Papua</div>
                    <div class="papua-spec-val">{{ $menu->coffeeOrigin->region }}</div>
                </div>
                <div class="papua-spec-item">
                    <div class="papua-spec-label">Tasting Notes</div>
                    <div class="papua-spec-val" style="color: var(--accent-text);">{{ $menu->coffeeOrigin->tasting_notes }}</div>
                </div>
                <div class="papua-spec-item">
                    <div class="papua-spec-label">Ketinggian Tanam</div>
                    <div class="papua-spec-val">{{ $menu->coffeeOrigin->altitude }}</div>
                </div>
                <div class="papua-spec-item">
                    <div class="papua-spec-label">Proses Pascapanen</div>
                    <div class="papua-spec-val">{{ $menu->coffeeOrigin->process }}</div>
                </div>
            </div>

            <div class="detail-section-label" style="margin-top: 4px;">Cerita Asal Biji Kopi</div>
            <p style="margin: 0; color: var(--text-secondary); line-height: 1.65;">
                {{ $menu->coffeeOrigin->story }}
            </p>
        </section>
    @endif

    @if($relatedMenus->isNotEmpty())
        <section style="margin-top: 28px;">
            <h2 style="font-size: 1.15rem; font-weight: 800; margin: 0 0 14px;">Menu Lainnya di {{ $menu->category->name }}</h2>
            <div class="menu-grid">
                @foreach($relatedMenus as $related)
                    <a href="{{ route('catalog.show', array_merge(['menu' => $related->slug], $tableParam)) }}" class="menu-card {{ $related->is_available ? '' : 'out-of-stock' }}">
                        <div class="menu-card-media">
                            <img src="{{ $related->image_url }}" alt="{{ $related->name }}" class="menu-card-img" loading="lazy">
                            <div class="card-badges-top">
                                <span></span>
                                <span class="badge {{ $related->is_available ? 'badge-available' : 'badge-unavailable' }}">
                                    {{ $related->is_available ? 'Tersedia' : 'Habis' }}
                                </span>
                            </div>
                        </div>
                        <div class="menu-card-body">
                            <h3 class="menu-card-title">{{ $related->name }}</h3>
                            @if($related->coffeeOrigin)
                                <div class="origin-inline-box">
                                    <span class="note-tag">{{ $related->coffeeOrigin->tasting_notes }}</span>
                                </div>
                            @elseif($related->tasting_notes)
                                <div class="origin-inline-box">
                                    <span class="note-tag">{{ $related->tasting_notes }}</span>
                                </div>
                            @endif
                            <div class="menu-card-footer">
                                <span class="menu-price">{{ $related->formatted_price_range }}</span>
                                <span style="font-size: 0.78rem; font-weight: 800; color: var(--text-primary);">Detail &rarr;</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const servingBtns = document.querySelectorAll('#serving-selector .serving-option-btn');
    const servingInput = document.getElementById('selected-serving-input');
    const priceEl = document.getElementById('dynamic-price');

    servingBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            servingBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            if (servingInput) servingInput.value = btn.dataset.value || '';
            if (priceEl && btn.dataset.price) priceEl.textContent = btn.dataset.price;
        });
    });

    const flavorBtns = document.querySelectorAll('#flavor-selector .serving-option-btn');
    const flavorInput = document.getElementById('selected-flavor-input');
    flavorBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            flavorBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            if (flavorInput) flavorInput.value = btn.dataset.value || '';
        });
    });

    const qtyInput = document.getElementById('qty-input');
    const decBtn = document.getElementById('qty-dec');
    const incBtn = document.getElementById('qty-inc');
    if (qtyInput && decBtn && incBtn) {
        decBtn.addEventListener('click', () => {
            qtyInput.value = Math.max(1, (parseInt(qtyInput.value, 10) || 1) - 1);
        });
        incBtn.addEventListener('click', () => {
            qtyInput.value = Math.min(50, (parseInt(qtyInput.value, 10) || 1) + 1);
        });
    }
});
</script>
@endpush
