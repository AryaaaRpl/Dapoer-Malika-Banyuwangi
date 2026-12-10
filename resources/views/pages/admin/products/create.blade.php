@extends('layouts.admin')

@section('title', 'Tambah Produk')
@section('heading', 'Tambah Produk Baru (Draf)')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}">Ringkasan</a>
    <span aria-hidden="true">/</span>
    <a href="{{ route('admin.products.index') }}">Produk</a>
    <span aria-hidden="true">/</span>
    <span class="text-tinta">Tambah</span>
@endsection

@section('header-actions')
    <a href="{{ route('admin.products.index') }}" class="adm-btn adm-btn--quiet">
        <x-icon name="arrow-left" class="h-4 w-4" />
        <span>Kembali</span>
    </a>
@endsection

@section('content')
    @if ($categories->isEmpty())
        <div class="adm-note" style="max-width: 44rem;">
            Belum ada kategori. <a href="{{ route('admin.categories.create') }}" class="adm-link">Buat kategori terlebih dahulu</a> sebelum menambah produk.
        </div>
    @else
        <div class="adm-form-card">
            <div class="mb-6 border-b border-garis pb-4">
                <h2 class="adm-h2">Informasi Produk</h2>
                <p class="adm-lede">Produk baru disimpan sebagai Draf terlebih dahulu agar Anda dapat mengunggah foto galeri sebelum menayangkannya.</p>
            </div>

            <form method="POST" action="{{ route('admin.products.store') }}" class="adm-stack" data-loading-form>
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

                <div class="rounded-xl border border-garis bg-kertas p-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-lumut mb-2">Opsi Ketersediaan &amp; Sorotan</p>
                    <label for="is_available" class="adm-check">
                        <input id="is_available" type="checkbox" name="is_available" value="1" @checked(old('is_available', true))>
                        Produk tersedia (dapat dipesan)
                    </label>
                    <label for="is_featured" class="adm-check">
                        <input id="is_featured" type="checkbox" name="is_featured" value="1" @checked(old('is_featured', false))>
                        Tampilkan di bagian unggulan halaman utama
                    </label>
                </div>

                <fieldset class="adm-section">
                    <legend class="adm-h2" style="font-size: 1.0625rem;">Untuk mesin pencari (SEO)</legend>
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
        </div>
    @endif
@endsection
