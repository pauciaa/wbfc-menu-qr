@extends('layouts.admin')

@section('title', 'Kelola Kategori Menu')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Pengelolaan Kategori Menu</h1>
        <p class="page-subtitle">Atur kelompok kategori yang tampil pada tab filter katalog pelanggan WBFC.</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary">&larr; Dashboard</a>
</div>

<section class="panel-card">
    <h2 style="margin: 0 0 14px; font-size: 1.05rem;">Tambah Kategori Baru</h2>
    <form action="{{ route('admin.categories.store') }}" method="POST" class="form-grid-3" style="align-items: end;">
        @csrf
        <div class="form-group" style="margin-bottom: 0;">
            <label for="cat-name" class="form-label">Nama Kategori *</label>
            <input id="cat-name" type="text" name="name" class="input-control" required placeholder="Contoh: Non-Coffee Signature">
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label for="cat-desc" class="form-label">Deskripsi Singkat</label>
            <input id="cat-desc" type="text" name="description" class="input-control" placeholder="Deskripsi kategori...">
        </div>
        <div style="display: flex; gap: 8px; align-items: end;">
            <div style="width: 90px;">
                <label for="cat-order" class="form-label">Urutan</label>
                <input id="cat-order" type="number" name="sort_order" min="0" value="{{ $categories->count() + 1 }}" class="input-control">
            </div>
            <button type="submit" class="btn btn-primary" style="height: 41px;">+ Tambah</button>
        </div>
    </form>
</section>

<section class="panel-card">
    <h2 style="margin: 0 0 14px; font-size: 1.05rem;">Daftar Kategori ({{ $categories->count() }})</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Urutan</th>
                    <th>Nama &amp; Deskripsi Kategori</th>
                    <th>Jumlah Menu</th>
                    <th style="text-align: right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($categories as $category)
                    <tr>
                        <td style="width: 85px;">
                            <form id="edit-cat-{{ $category->id }}" action="{{ route('admin.categories.update', $category) }}" method="POST">
                                @csrf
                                @method('PUT')
                            </form>
                            <input form="edit-cat-{{ $category->id }}" type="number" name="sort_order" value="{{ $category->sort_order }}" min="0" class="input-control" style="padding: 6px 8px;">
                        </td>
                        <td>
                            <div class="form-grid-2" style="gap: 8px;">
                                <input form="edit-cat-{{ $category->id }}" type="text" name="name" value="{{ $category->name }}" class="input-control" style="padding: 7px 10px;" required>
                                <input form="edit-cat-{{ $category->id }}" type="text" name="description" value="{{ $category->description }}" class="input-control" style="padding: 7px 10px;" placeholder="Deskripsi">
                            </div>
                            <div class="form-hint">Slug: <code>{{ $category->slug }}</code></div>
                        </td>
                        <td style="white-space: nowrap;">
                            <span class="badge badge-dark">{{ $category->menus_count }} menu</span>
                        </td>
                        <td style="text-align: right; white-space: nowrap;">
                            <button form="edit-cat-{{ $category->id }}" type="submit" class="btn btn-outline btn-sm">Simpan</button>
                            <form
                                action="{{ route('admin.categories.destroy', $category) }}"
                                method="POST"
                                style="display: inline;"
                                onsubmit="return confirm('Hapus kategori {{ addslashes($category->name) }}?');"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection
