@extends('layouts.admin')

@section('title', 'Tambah Kategori')
@section('heading', 'Tambah Kategori Baru')

@section('header-actions')
    <a href="{{ route('admin.categories.index') }}" class="adm-btn adm-btn--quiet">&larr; Kembali</a>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.categories.store') }}" class="adm-form adm-stack">
        @csrf

        <div>
            <label for="name" class="adm-label">Nama kategori</label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name') }}"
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
                value="{{ old('slug') }}"
                maxlength="150"
                placeholder="Contoh: kue-basah (kosongkan untuk otomatis)"
                class="adm-input adm-mono"
            >
            <p class="adm-hint">Opsional. Jika kosong, slug dibuat otomatis dari nama.</p>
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
            >{{ old('description') }}</textarea>
        </div>

        <div class="adm-grid-2">
            <div>
                <label for="sort_order" class="adm-label">Urutan tampil</label>
                <input
                    id="sort_order"
                    name="sort_order"
                    type="number"
                    min="0"
                    value="{{ old('sort_order', 0) }}"
                    placeholder="Contoh: 1 (angka kecil tampil lebih awal)"
                    class="adm-input"
                >
            </div>

            <div class="flex items-end">
                <label class="adm-check">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))>
                    Aktifkan di navigasi publik
                </label>
            </div>
        </div>

        <div class="adm-formfoot">
            <button type="submit" class="adm-btn adm-btn--primary">Simpan Kategori</button>
            <a href="{{ route('admin.categories.index') }}" class="adm-btn adm-btn--quiet">Batal</a>
        </div>
    </form>
@endsection
