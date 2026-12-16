@extends('layouts.admin')

@section('title', $isEdit ? 'Edit Menu: ' . $menu->name : 'Tambah Menu Baru')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">{{ $isEdit ? 'Edit Menu: ' . $menu->name : 'Tambah Menu Baru' }}</h1>
        <p class="page-subtitle">Lengkapi detail produk, harga penyajian, relasi kopi single origin Papua (khusus V60), dan unggah foto menu.</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary">&larr; Kembali ke Dashboard</a>
</div>

<section class="panel-card">
    <form
        action="{{ $isEdit ? route('admin.menus.update', $menu) : route('admin.menus.store') }}"
        method="POST"
        enctype="multipart/form-data"
    >
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        <div class="form-grid-2">
            <div class="form-group">
                <label for="name" class="form-label">Nama Menu *</label>
                <input id="name" type="text" name="name" value="{{ old('name', $menu->name) }}" class="input-control" required placeholder="Contoh: Tolikara V60">
            </div>

            <div class="form-group">
                <label for="category_id" class="form-label">Kategori Menu *</label>
                <select id="category_id" name="category_id" class="select-control" required>
                    <option value="">-- Pilih Kategori --</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ (string) old('category_id', $menu->category_id) === (string) $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="form-grid-3">
            <div class="form-group">
                <label for="coffee_origin_id" class="form-label">Asal Biji Kopi Papua (Opsional / Khusus V60)</label>
                <select id="coffee_origin_id" name="coffee_origin_id" class="select-control">
                    <option value="">Bukan Kopi Single Origin Papua</option>
                    @foreach($origins as $origin)
                        <option value="{{ $origin->id }}" {{ (string) old('coffee_origin_id', $menu->coffee_origin_id) === (string) $origin->id ? 'selected' : '' }}>
                            {{ $origin->name }} — {{ $origin->tasting_notes }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="sub_group" class="form-label">Sub-Grup (Opsional)</label>
                <input id="sub_group" type="text" name="sub_group" value="{{ old('sub_group', $menu->sub_group) }}" class="input-control" placeholder="Single Origin Papua / Espresso / Makanan Utama">
            </div>

            <div class="form-group">
                <label for="badge" class="form-label">Label Badge (Opsional)</label>
                <input id="badge" type="text" name="badge" value="{{ old('badge', $menu->badge) }}" class="input-control" placeholder="100% Kopi Papua / Best Seller / Signature">
            </div>
        </div>

        <div class="form-grid-3">
            <div class="form-group">
                <label for="price" class="form-label">Harga Utama (Rp) *</label>
                <input id="price" type="number" name="price" min="0" step="500" value="{{ old('price', $menu->price) }}" class="input-control" required placeholder="35000">
            </div>

            <div class="form-group">
                <label for="price_hot" class="form-label">Harga Hot (Rp, Opsional)</label>
                <input id="price_hot" type="number" name="price_hot" min="0" step="500" value="{{ old('price_hot', $menu->price_hot) }}" class="input-control" placeholder="35000">
            </div>

            <div class="form-group">
                <label for="price_iced" class="form-label">Harga Iced (Rp, Opsional)</label>
                <input id="price_iced" type="number" name="price_iced" min="0" step="500" value="{{ old('price_iced', $menu->price_iced) }}" class="input-control" placeholder="35000">
            </div>
        </div>

        <div class="form-grid-3">
            <div class="form-group">
                <label for="serving_options_text" class="form-label">Pilihan Penyajian (Pisahkan dengan koma)</label>
                <input
                    id="serving_options_text"
                    type="text"
                    name="serving_options_text"
                    value="{{ old('serving_options_text', is_array($menu->serving_options) ? implode(', ', $menu->serving_options) : '') }}"
                    class="input-control"
                    placeholder="Hot, Iced (Japanese)"
                >
            </div>

            <div class="form-group">
                <label for="flavor_options_text" class="form-label">Pilihan Varian / Rasa (Pisahkan koma)</label>
                <input
                    id="flavor_options_text"
                    type="text"
                    name="flavor_options_text"
                    value="{{ old('flavor_options_text', is_array($menu->flavor_options) ? implode(', ', $menu->flavor_options) : '') }}"
                    class="input-control"
                    placeholder="Vanilla, Strawberry, Coklat"
                >
            </div>

            <div class="form-group">
                <label for="portion_label" class="form-label">Keterangan Porsi (Opsional)</label>
                <input id="portion_label" type="text" name="portion_label" value="{{ old('portion_label', $menu->portion_label) }}" class="input-control" placeholder="Isi 3 pcs">
            </div>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="description" class="form-label">Deskripsi Menu *</label>
                <textarea id="description" name="description" class="textarea-control" required placeholder="Jelaskan cita rasa dan keunggulan menu...">{{ old('description', $menu->description) }}</textarea>
            </div>

            <div class="form-group">
                <label for="composition" class="form-label">Komposisi &amp; Bahan Utama</label>
                <textarea id="composition" name="composition" class="textarea-control" placeholder="Bahan utama, rasio espresso/susu, metode seduh, atau pelengkap...">{{ old('composition', $menu->composition) }}</textarea>
            </div>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="story" class="form-label">Cerita Menu / Narasi Khusus (Opsional — Semua Kategori)</label>
                <textarea id="story" name="story" class="textarea-control" placeholder="Cerita inspirasi menu, keunggulan rasa, atau sejarah hidangan...">{{ old('story', $menu->story) }}</textarea>
            </div>

            <div>
                <div class="form-group">
                    <label for="tasting_notes" class="form-label">Catatan Rasa / Profil Karakter (Opsional)</label>
                    <input id="tasting_notes" type="text" name="tasting_notes" value="{{ old('tasting_notes', $menu->tasting_notes) }}" class="input-control" placeholder="Contoh: Creamy, Gurih Rempah, Caramel, Pedas Segar">
                </div>

                <div class="form-group">
                    <label for="serving_recommendation" class="form-label">Rekomendasi Penyajian / Pairing (Opsional)</label>
                    <input id="serving_recommendation" type="text" name="serving_recommendation" value="{{ old('serving_recommendation', $menu->serving_recommendation) }}" class="input-control" placeholder="Contoh: Paling nikmat dinikmati selagi hangat bersama Kopi V60">
                </div>
            </div>
        </div>

        <div class="form-grid-2" style="align-items: start;">
            <div class="form-group">
                <label for="image" class="form-label">Unggah Foto Menu (JPG / PNG / WebP, maks. 2 MB)</label>
                <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" class="input-control">
                <div class="form-hint">Foto disimpan di <code>storage/app/public/menus</code> dan ditampilkan melalui symlink <code>public/storage</code>.</div>

                @if($isEdit && $menu->image_path)
                    <div style="display: flex; align-items: center; gap: 14px; margin-top: 12px;">
                        <img src="{{ $menu->image_url }}" alt="{{ $menu->name }}" style="width: 96px; height: 72px; object-fit: cover; border-radius: 10px; border: 1px solid var(--border-subtle);">
                        <label class="checkbox-row">
                            <input type="checkbox" name="remove_image" value="1">
                            <span>Hapus foto saat ini (gunakan gambar default)</span>
                        </label>
                    </div>
                @endif
            </div>

            <div class="form-group" style="padding-top: 24px;">
                <label class="checkbox-row" style="margin-bottom: 12px;">
                    <input type="checkbox" name="is_available" value="1" {{ old('is_available', $menu->is_available) ? 'checked' : '' }}>
                    <span><strong>Menu Tersedia</strong> (centang jika stok siap dipesan)</span>
                </label>

                <label class="checkbox-row">
                    <input type="checkbox" name="is_recommended" value="1" {{ old('is_recommended', $menu->is_recommended) ? 'checked' : '' }}>
                    <span><strong>Menu Rekomendasi</strong> (prioritaskan di bagian atas kategori)</span>
                </label>
            </div>
        </div>

        <div style="display: flex; gap: 10px; padding-top: 16px; border-top: 1px solid var(--border-subtle);">
            <button type="submit" class="btn btn-primary">
                {{ $isEdit ? 'Simpan Perubahan Menu' : 'Simpan Menu Baru' }}
            </button>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary">Batal</a>
        </div>
    </form>
</section>
@endsection
