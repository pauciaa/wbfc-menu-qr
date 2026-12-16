@extends('layouts.admin')

@section('title', 'Kelola Narasi Menu & Asal Kopi Papua')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Narasi Detail Seluruh Menu &amp; Kopi Papua</h1>
        <p class="page-subtitle">Atur deskripsi lengkap, cerita menu, komposisi/bahan utama, catatan rasa, dan rekomendasi penyajian untuk <strong>seluruh kategori menu</strong> (Manual Brew V60, Espresso Based, Makanan, &amp; Snacks) serta profil asal biji kopi Papua.</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary">&larr; Dashboard</a>
</div>

{{-- Navigasi Tab: Seluruh Menu vs Asal Kopi Papua --}}
<div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 18px;">
    <a href="{{ route('admin.origins.index', ['tab' => 'menus']) }}" class="btn {{ $activeTab !== 'origins' ? 'btn-primary' : 'btn-secondary' }}">
        Narasi &amp; Detail Seluruh Menu ({{ $menus->total() }})
    </a>
    <a href="{{ route('admin.origins.index', ['tab' => 'origins']) }}" class="btn {{ $activeTab === 'origins' ? 'btn-primary' : 'btn-secondary' }}">
        Data Kopi Single Origin Papua ({{ $origins->count() }})
    </a>
</div>

@if($activeTab !== 'origins')
    {{-- TAB 1: PENGELOLAAN NARASI DETAIL UNTUK SELURUH KATEGORI MENU --}}
    <section class="panel-card">
        <form action="{{ route('admin.origins.index') }}" method="GET" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: end;">
            <input type="hidden" name="tab" value="menus">
            <div style="flex: 1; min-width: 220px;">
                <label class="form-label">Cari Menu (Semua Kategori)</label>
                <input type="search" name="q" value="{{ $keyword }}" class="input-control" placeholder="Cari nama menu, rasa, atau cerita...">
            </div>
            <div style="width: 240px;">
                <label class="form-label">Filter Kategori Menu</label>
                <select name="category" class="select-control" onchange="this.form.submit()">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->slug }}" {{ $selectedCategory === $category->slug ? 'selected' : '' }}>
                            {{ $category->name }} ({{ $category->menus_count }})
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary" style="height: 41px;">Filter</button>
            @if($keyword !== '' || $selectedCategory !== '')
                <a href="{{ route('admin.origins.index', ['tab' => 'menus']) }}" class="btn btn-secondary" style="height: 41px;">Reset</a>
            @endif
        </form>
    </section>

    <div style="display: grid; gap: 16px;">
        @forelse($menus as $menu)
            <section class="panel-card" style="margin-bottom: 0;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 14px;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <img src="{{ $menu->image_url }}" alt="{{ $menu->name }}" class="thumb-img" style="width: 56px; height: 44px;">
                        <div>
                            <h3 style="margin: 0; font-size: 1.05rem; color: var(--text-primary);">
                                {{ $menu->name }}
                                <span class="badge badge-amber" style="margin-left: 6px;">{{ $menu->category->name }}</span>
                            </h3>
                            <div class="form-hint">
                                {{ $menu->formatted_price_range }}
                                @if($menu->coffeeOrigin)
                                    • Origin Papua: <strong>{{ $menu->coffeeOrigin->name }}</strong>
                                @endif
                            </div>
                        </div>
                    </div>
                    <a href="{{ route('catalog.show', $menu) }}" target="_blank" class="btn btn-secondary btn-sm">Lihat di Katalog &#8599;</a>
                </div>

                <form action="{{ route('admin.menus.narrative.update', $menu) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Deskripsi Lengkap *</label>
                            <textarea name="description" class="textarea-control" required>{{ $menu->description }}</textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Komposisi / Bahan Utama</label>
                            <textarea name="composition" class="textarea-control" placeholder="Bahan utama, bumbu khas, rasio espresso/susu, dll.">{{ $menu->composition }}</textarea>
                        </div>
                    </div>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Cerita Menu (Narasi Bebas)</label>
                            <textarea name="story" class="textarea-control" placeholder="Ceritakan keunikan, asal resep, inspirasi hidangan atau racikan minuman ini...">{{ $menu->story }}</textarea>
                        </div>
                        <div>
                            <div class="form-group">
                                <label class="form-label">Catatan Rasa / Profil Karakter</label>
                                <input type="text" name="tasting_notes" value="{{ $menu->tasting_notes }}" class="input-control" placeholder="Contoh: Creamy, Gurih Rempah, Manis Gula Aren, Renyah Pedas">
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label class="form-label">Rekomendasi Penyajian / Pairing</label>
                                <input type="text" name="serving_recommendation" value="{{ $menu->serving_recommendation }}" class="input-control" placeholder="Contoh: Nikmat disajikan hangat bersama V60 Tolikara / Es Lemon Tea">
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Simpan Narasi {{ $menu->name }}</button>
                </form>
            </section>
        @empty
            <div class="empty-state">Tidak ada menu yang cocok dengan filter pencarian.</div>
        @endforelse
    </div>

    <div style="margin-top: 16px;">
        {{ $menus->links() }}
    </div>
@else
    {{-- TAB 2: DATA KOPI SINGLE ORIGIN PAPUA (V60) --}}
    <section class="panel-card">
        <h2 style="margin: 0 0 14px; font-size: 1.05rem;">Tambah Varian Asal Kopi Papua Baru</h2>
        <form action="{{ route('admin.origins.store') }}" method="POST">
            @csrf
            <div class="form-grid-3">
                <div class="form-group">
                    <label class="form-label">Nama Origin *</label>
                    <input type="text" name="name" class="input-control" required placeholder="Contoh: Wamena">
                </div>
                <div class="form-group">
                    <label class="form-label">Wilayah Asal di Papua *</label>
                    <input type="text" name="region" class="input-control" required placeholder="Kabupaten ..., Papua Pegunungan">
                </div>
                <div class="form-group">
                    <label class="form-label">Tasting Notes *</label>
                    <input type="text" name="tasting_notes" class="input-control" required placeholder="Floral, Honey, Citrus">
                </div>
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label">Ketinggian (mdpl) *</label>
                    <input type="text" name="altitude" class="input-control" required placeholder="1.800 – 2.100 mdpl">
                </div>
                <div class="form-group">
                    <label class="form-label">Proses Pascapanen *</label>
                    <input type="text" name="process" class="input-control" required placeholder="Full Washed / Honey / Natural">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Cerita Asal Biji Kopi *</label>
                <textarea name="story" class="textarea-control" required placeholder="Narasi edukasi singkat tentang kebun kopi, karakteristik tanah, dan cita rasa..."></textarea>
            </div>
            <button type="submit" class="btn btn-primary">+ Tambah Data Origin Papua</button>
        </form>
    </section>

    <div style="display: grid; gap: 16px;">
        @foreach($origins as $origin)
            <section class="panel-card" style="margin-bottom: 0;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 12px;">
                    <div>
                        <h3 style="margin: 0; font-size: 1.08rem; color: var(--text-primary);">
                            {{ $origin->name }}
                            <span class="badge badge-dark" style="margin-left: 8px;">{{ $origin->menus_count }} menu terhubung</span>
                        </h3>
                        <div class="form-hint">Slug: <code>{{ $origin->slug }}</code> • {{ $origin->region }}</div>
                    </div>
                    <form
                        action="{{ route('admin.origins.destroy', $origin) }}"
                        method="POST"
                        onsubmit="return confirm('Hapus data asal kopi {{ addslashes($origin->name) }}? Menu terkait tidak akan terhapus.');"
                    >
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">Hapus Origin</button>
                    </form>
                </div>

                <form action="{{ route('admin.origins.update', $origin) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="form-grid-3">
                        <div class="form-group">
                            <label class="form-label">Nama Origin</label>
                            <input type="text" name="name" value="{{ $origin->name }}" class="input-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Wilayah Asal Papua</label>
                            <input type="text" name="region" value="{{ $origin->region }}" class="input-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Tasting Notes</label>
                            <input type="text" name="tasting_notes" value="{{ $origin->tasting_notes }}" class="input-control" required>
                        </div>
                    </div>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Ketinggian</label>
                            <input type="text" name="altitude" value="{{ $origin->altitude }}" class="input-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Proses Pascapanen</label>
                            <input type="text" name="process" value="{{ $origin->process }}" class="input-control" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Cerita Asal Biji Kopi</label>
                        <textarea name="story" class="textarea-control" required>{{ $origin->story }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-outline btn-sm">Simpan Perubahan {{ $origin->name }}</button>
                </form>
            </section>
        @endforeach
    </div>
@endif
@endsection
