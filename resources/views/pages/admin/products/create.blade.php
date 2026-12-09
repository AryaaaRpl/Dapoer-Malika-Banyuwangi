@extends('layouts.admin')

@section('title', 'Tambah Produk')
@section('heading', 'Tambah Produk Baru (Draf)')

@section('header-actions')
    <a href="{{ route('admin.products.index') }}" class="adm-btn adm-btn--quiet">&larr; Kembali</a>
@endsection

@section('content')
    @if ($categories->isEmpty())
        <div class="adm-note" style="max-width: 42rem;">
            Belum ada kategori. <a href="{{ route('admin.categories.create') }}" class="adm-link">Buat kategori terlebih dahulu</a> sebelum menambah produk.
        </div>
    @else
        <form method="POST" action="{{ route('admin.products.store') }}" class="adm-form adm-stack">
            @csrf

            <div>
                <label for="category_id" class="adm-label">Kategori</label>
                <select id="category_id" name="category_id" required class="adm-input">
                    <option value="">Pilih kategori...</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) old('category_id') === $category->id)>
                            {{ $category->name }}{{ $category->is_active ? '' : ' (Nonaktif)' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="adm-grid-2">
                <div>
                    <label for="name" class="adm-label">Nama produk</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name') }}"
                        required
                        maxlength="180"
                        placeholder="Contoh: Nasi Tempong Ayam"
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
                        maxlength="200"
                        placeholder="Contoh: nasi-tempong-ayam (opsional)"
                        class="adm-input adm-mono"
                    >
                    <p class="adm-hint">Opsional. Jika kosong, slug dibuat otomatis dari nama.</p>
                </div>
            </div>

            <div>
                <label for="price_display" class="adm-label">Harga (Rupiah, bilangan bulat)</label>
                @php
                    $rawPrice = old('price');
                    $formattedPrice = ($rawPrice !== null && $rawPrice !== '' && is_numeric($rawPrice))
                        ? number_format((int) $rawPrice, 0, ',', '.')
                        : (is_string($rawPrice) ? $rawPrice : '');
                @endphp
                <div class="adm-affix">
                    <span>Rp</span>
                    <input
                        id="price_display"
                        type="text"
                        inputmode="numeric"
                        autocomplete="off"
                        data-rupiah-input
                        data-rupiah-target="price"
                        value="{{ $formattedPrice }}"
                        placeholder="Contoh: 25.000"
                        required
                    >
                    <input type="hidden" id="price" name="price" value="{{ $rawPrice }}">
                </div>
            </div>

            <div>
                <label for="description" class="adm-label">Deskripsi</label>
                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    required
                    maxlength="10000"
                    placeholder="Contoh: Nasi hangat dengan sambal tempong khas Banyuwangi, ayam goreng, lalapan, dan lauk pelengkap."
                    class="adm-input"
                >{{ old('description') }}</textarea>
            </div>

            <div>
                <label for="is_available" class="adm-check">
                    <input id="is_available" type="checkbox" name="is_available" value="1" @checked(old('is_available', true))>
                    Produk tersedia (dapat dipesan)
                </label>
                <label for="is_featured" class="adm-check">
                    <input id="is_featured" type="checkbox" name="is_featured" value="1" @checked(old('is_featured', false))>
                    Tampilkan di bagian unggulan halaman utama
                </label>
            </div>

            <fieldset class="adm-section" style="margin-top: 2rem;">
                <legend class="adm-h2" style="font-size: 1.0625rem;">Untuk mesin pencari</legend>
                <p class="adm-hint">Opsional. Isi jika ingin mengatur judul dan ringkasan yang tampil di hasil pencarian.</p>

                <div class="adm-grid-2" style="margin-top: 1rem;">
                    <div>
                        <label for="meta_title" class="adm-label">Meta Title (SEO Opsional)</label>
                        <input
                            id="meta_title"
                            name="meta_title"
                            type="text"
                            value="{{ old('meta_title') }}"
                            maxlength="160"
                            placeholder="Contoh: Nasi Tempong Ayam — Dapoer Malika"
                            class="adm-input"
                        >
                    </div>
                    <div>
                        <label for="meta_description" class="adm-label">Meta Description (SEO Opsional)</label>
                        <input
                            id="meta_description"
                            name="meta_description"
                            type="text"
                            value="{{ old('meta_description') }}"
                            maxlength="320"
                            placeholder="Contoh: Pesan Nasi Tempong Ayam khas Banyuwangi segar dan nikmat via WhatsApp."
                            class="adm-input"
                        >
                    </div>
                </div>
            </fieldset>

            <div class="adm-formfoot">
                <button type="submit" class="adm-btn adm-btn--primary">Simpan Sebagai Draf &amp; Lanjut ke Galeri</button>
                <a href="{{ route('admin.products.index') }}" class="adm-btn adm-btn--quiet">Batal</a>
            </div>
        </form>
    @endif
@endsection
