@extends('layouts.admin')

@section('title', 'Edit Kategori')
@section('heading', 'Edit Kategori: ' . $category->name)

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}">Ringkasan</a>
    <span aria-hidden="true">/</span>
    <a href="{{ route('admin.categories.index') }}">Kategori</a>
    <span aria-hidden="true">/</span>
    <span class="text-tinta">{{ $category->name }}</span>
@endsection

@section('header-actions')
    <a href="{{ route('admin.categories.index') }}" class="adm-btn adm-btn--quiet">
        <x-icon name="arrow-left" class="h-4 w-4" />
        <span>Kembali</span>
    </a>
@endsection

@section('content')
    <div class="adm-split">
        <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="adm-form adm-stack" data-loading-form>
            @csrf
            @method('PUT')

            <div class="border-b border-garis pb-4">
                <h2 class="adm-h2">Informasi Kategori</h2>
                <p class="adm-lede">Ubah nama, slug, deskripsi, urutan tampil, atau status publik kategori ini.</p>
            </div>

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
                <div class="mt-2.5">
                    @if ($category->is_active)
                        <span class="adm-status adm-status--live">Aktif</span>
                    @else
                        <span class="adm-status adm-status--muted">Nonaktif</span>
                    @endif
                </div>
                <p class="adm-hint mt-2">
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

            <div class="border-t border-garis pt-4">
                <h2 class="adm-h2" style="font-size: 1.0625rem;">Hapus Kategori</h2>
                <p class="adm-hint">
                    Hanya dapat dihapus jika tidak ada produk yang mereferensikan kategori ini.
                </p>
                <form
                    method="POST"
                    action="{{ route('admin.categories.destroy', $category) }}"
                    data-confirm-title="Hapus Kategori"
                    data-confirm-message="Hapus kategori &quot;{{ $category->name }}&quot;? Tindakan ini tidak dapat dibatalkan."
                    data-confirm-action="Hapus Kategori"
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
