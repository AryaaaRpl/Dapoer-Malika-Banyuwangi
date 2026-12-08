@extends('layouts.admin')

@section('title', 'Edit Kategori')
@section('heading', 'Edit Kategori: ' . $category->name)

@section('header-actions')
    <a href="{{ route('admin.categories.index') }}" class="adm-btn adm-btn--quiet">&larr; Kembali</a>
@endsection

@section('content')
    <div class="adm-split">
        <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="adm-form adm-stack">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="adm-label">Nama kategori</label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name', $category->name) }}"
                    required
                    maxlength="120"
                    placeholder="Contoh: Kue Basah"
                    class="adm-input"
                >
            </div>

            <div>
                <label for="slug" class="adm-label">Slug</label>
                <input
                    id="slug"
                    name="slug"
                    type="text"
                    value="{{ old('slug', $category->slug) }}"
                    required
                    maxlength="150"
                    placeholder="Contoh: kue-basah"
                    class="adm-input adm-mono"
                >
            </div>

            <div>
                <label for="description" class="adm-label">Deskripsi</label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    maxlength="2000"
                    placeholder="Contoh: Aneka kue tradisional khas Banyuwangi yang dibuat segar setiap hari."
                    class="adm-input"
                >{{ old('description', $category->description) }}</textarea>
            </div>

            <div class="adm-grid-2">
                <div>
                    <label for="sort_order" class="adm-label">Urutan tampil</label>
                    <input
                        id="sort_order"
                        name="sort_order"
                        type="number"
                        min="0"
                        value="{{ old('sort_order', $category->sort_order) }}"
                        placeholder="Contoh: 1 (angka kecil tampil lebih awal)"
                        class="adm-input"
                    >
                </div>

                <div class="flex items-end">
                    <label class="adm-check">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active))>
                        Aktifkan di navigasi publik
                    </label>
                </div>
            </div>

            <div class="adm-formfoot">
                <button type="submit" class="adm-btn adm-btn--primary">Simpan Perubahan</button>
                <a href="{{ route('admin.categories.index') }}" class="adm-btn adm-btn--quiet">Batal</a>
            </div>
        </form>

        <aside class="adm-aside adm-stack">
            <div>
                <h2 class="adm-h2" style="font-size: 1.0625rem;">Status Kategori</h2>
                <p class="adm-hint">
                    Menonaktifkan kategori menyembunyikan tab dan produknya di publik tanpa mengubah status produk.
                </p>
                <form method="POST" action="{{ route('admin.categories.toggle-active', $category) }}" class="mt-4">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="adm-btn adm-btn--quiet adm-btn--block">
                        {{ $category->is_active ? 'Nonaktifkan Kategori' : 'Aktifkan Kategori' }}
                    </button>
                </form>
            </div>

            <div>
                <h2 class="adm-h2" style="font-size: 1.0625rem;">Hapus Kategori</h2>
                <p class="adm-hint">
                    Hanya dapat dihapus jika tidak ada produk yang mereferensikan kategori ini.
                </p>
                <form
                    method="POST"
                    action="{{ route('admin.categories.destroy', $category) }}"
                    onsubmit="if (! confirm('Hapus kategori &quot;{{ addslashes($category->name) }}&quot;? Tindakan ini tidak dapat dibatalkan.')) return false; this.querySelector('button[type=submit]').disabled = true;"
                    class="mt-4"
                >
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="adm-btn adm-btn--danger adm-btn--block">Hapus Kategori</button>
                </form>
            </div>
        </aside>
    </div>
@endsection
