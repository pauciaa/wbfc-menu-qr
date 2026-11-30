@extends('layouts.admin')

@section('title', 'Kelola Asal Biji Kopi Papua')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Data Kopi Single Origin Papua</h1>
        <p class="page-subtitle">Kelola profil wilayah asal Papua, tasting notes, ketinggian tanam, proses pascapanen, dan cerita asal biji kopi untuk panel edukasi V60.</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary">&larr; Dashboard</a>
</div>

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
@endsection
