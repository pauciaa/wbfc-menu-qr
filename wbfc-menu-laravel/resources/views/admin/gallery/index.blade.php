@extends('layouts.admin')

@section('title', 'Kelola Galeri Kafe')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Galeri Foto Suasana Kafe WBFC</h1>
        <p class="page-subtitle">Unggah foto baru (bisa satu atau banyak sekaligus) atau hapus foto lama. Perubahan langsung tersimpan ke <code>public/images/Cafe/</code> dan otomatis tampil di Galeri Suasana Kafe pelanggan.</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary">&larr; Dashboard</a>
</div>

{{-- Form Upload Foto Kafe (Single / Multiple Upload) --}}
<section class="panel-card" style="border-left: 4px solid var(--accent);">
    <h2 style="margin: 0 0 6px; font-size: 1.06rem; font-weight: 800;">Unggah Foto Suasana Kafe Baru</h2>
    <p class="form-hint" style="margin: 0 0 14px;">
        Mendukung format <strong>JPG, JPEG, PNG, dan WebP</strong> (maks. 5 MB per foto, hingga 15 foto dalam sekali unggah).
    </p>

    <form action="{{ route('admin.gallery.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div style="display: flex; gap: 12px; flex-wrap: wrap; align-items: end;">
            <div style="flex: 1; min-width: 240px;">
                <label for="cafe-photos-input" class="form-label">Pilih Foto Kafe (Bisa Pilih Banyak Sekaligus) *</label>
                <input
                    id="cafe-photos-input"
                    type="file"
                    name="photos[]"
                    accept="image/jpeg,image/png,image/webp"
                    multiple
                    required
                    class="input-control"
                >
            </div>
            <button type="submit" class="btn btn-primary" style="height: 43px;">
                &#8679; Unggah ke Galeri Kafe
            </button>
        </div>

        <div id="upload-preview-strip" style="display: none; gap: 8px; flex-wrap: wrap; margin-top: 12px;"></div>
    </form>
</section>

{{-- Daftar Foto Kafe yang Aktif Tampil --}}
<section class="panel-card">
    <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 16px;">
        <div>
            <h2 style="margin: 0; font-size: 1.06rem;">Daftar Foto Galeri Kafe Aktif</h2>
            <p class="form-hint" style="margin: 2px 0 0;">Seluruh foto di bawah ini tampil di bagian Galeri Suasana Kafe (samping Google Maps) dan slider Hero halaman pelanggan.</p>
        </div>
        <span class="badge badge-amber" style="font-size: 0.78rem; padding: 6px 12px;">Total {{ count($photos) }} Foto</span>
    </div>

    @if(empty($photos))
        <div class="empty-state" style="margin-bottom: 0;">
            Belum ada foto suasana kafe. Silakan unggah foto melalui formulir di atas.
        </div>
    @else
        <div class="admin-gallery-grid">
            @foreach($photos as $photo)
                <article class="admin-gallery-card">
                    <a href="{{ $photo['url'] }}" target="_blank" class="admin-gallery-thumb" title="Buka foto ukuran penuh">
                        <img src="{{ $photo['url'] }}" alt="{{ $photo['filename'] }}" loading="lazy">
                    </a>
                    <div style="padding: 11px 12px; display: flex; flex-direction: column; gap: 8px; flex: 1;">
                        <div>
                            <div style="font-size: 0.8rem; font-weight: 700; color: var(--text-primary); word-break: break-all;">
                                {{ $photo['filename'] }}
                            </div>
                            <div class="form-hint" style="margin-top: 2px;">
                                {{ $photo['size_kb'] }} KB • {{ $photo['modified'] }}
                            </div>
                        </div>

                        <div style="display: flex; gap: 6px; margin-top: auto;">
                            <a href="{{ $photo['url'] }}" target="_blank" class="btn btn-secondary btn-sm" style="flex: 1;">Lihat</a>
                            <form
                                action="{{ route('admin.gallery.destroy', $photo['filename']) }}"
                                method="POST"
                                style="flex: 1; margin: 0;"
                                onsubmit="return confirm('Hapus foto {{ addslashes($photo['filename']) }} dari Galeri Kafe?');"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm" style="width: 100%;">Hapus</button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('cafe-photos-input');
    const strip = document.getElementById('upload-preview-strip');
    if (!input || !strip) return;

    input.addEventListener('change', function () {
        strip.innerHTML = '';
        const files = Array.from(input.files || []);
        if (!files.length) {
            strip.style.display = 'none';
            return;
        }
        strip.style.display = 'flex';
        files.slice(0, 15).forEach(function (file) {
            const reader = new FileReader();
            reader.onload = function (e) {
                const img = document.createElement('img');
                img.src = e.target.result;
                img.alt = file.name;
                img.style.width = '74px';
                img.style.height = '54px';
                img.style.objectFit = 'cover';
                img.style.borderRadius = '8px';
                img.style.border = '1.5px solid var(--accent)';
                strip.appendChild(img);
            };
            reader.readAsDataURL(file);
        });
    });
});
</script>
@endpush
