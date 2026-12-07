@extends('layouts.admin')

@section('title', 'Tambah Produk')
@section('eyebrow', 'Katalog')
@section('heading', 'Tambah Produk Baru (Draf)')

@section('header-actions')
    <a
        href="{{ route('admin.products.index') }}"
        class="inline-flex min-h-10 items-center justify-center rounded-md border border-garis bg-kertas px-4 text-xs font-semibold uppercase tracking-[0.12em] text-tinta hover:border-daun"
    >
        &larr; Kembali
    </a>
@endsection

@section('content')
    <section class="max-w-3xl rounded-lg border border-garis bg-white/80 p-6">
        @if ($categories->isEmpty())
            <div class="rounded-md border border-kunyit bg-kunyit/20 p-4 text-sm text-tinta">
                Belum ada kategori. <a href="{{ route('admin.categories.create') }}" class="font-semibold underline">Buat kategori terlebih dahulu</a> sebelum menambah produk.
            </div>
        @else
            <form method="POST" action="{{ route('admin.products.store') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="category_id" class="block text-xs font-semibold uppercase tracking-[0.14em] text-lumut">Kategori</label>
                    <select
                        id="category_id"
                        name="category_id"
                        required
                        class="mt-1.5 block w-full rounded-md border border-garis bg-kertas px-3.5 py-2.5 text-sm text-tinta focus:border-daun focus:outline-none"
                    >
                        <option value="">Pilih kategori...</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) old('category_id') === $category->id)>
                                {{ $category->name }}{{ $category->is_active ? '' : ' (Nonaktif)' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="name" class="block text-xs font-semibold uppercase tracking-[0.14em] text-lumut">Nama Produk</label>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name') }}"
                            required
                            maxlength="180"
                            class="mt-1.5 block w-full rounded-md border border-garis bg-kertas px-3.5 py-2.5 text-sm text-tinta focus:border-daun focus:outline-none"
                        >
                    </div>

                    <div>
                        <label for="slug" class="block text-xs font-semibold uppercase tracking-[0.14em] text-lumut">
                            Slug <span class="font-normal normal-case">(opsional)</span>
                        </label>
                        <input
                            id="slug"
                            name="slug"
                            type="text"
                            value="{{ old('slug') }}"
                            maxlength="200"
                            class="mt-1.5 block w-full rounded-md border border-garis bg-kertas px-3.5 py-2.5 font-mono text-sm text-tinta focus:border-daun focus:outline-none"
                        >
                    </div>
                </div>

                <div>
                    <label for="price" class="block text-xs font-semibold uppercase tracking-[0.14em] text-lumut">Harga (Rupiah, bilangan bulat)</label>
                    <input
                        id="price"
                        name="price"
                        type="number"
                        min="0"
                        step="1"
                        value="{{ old('price') }}"
                        required
                        class="mt-1.5 block w-full rounded-md border border-garis bg-kertas px-3.5 py-2.5 text-sm text-tinta focus:border-daun focus:outline-none sm:max-w-xs"
                    >
                </div>

                <div>
                    <label for="description" class="block text-xs font-semibold uppercase tracking-[0.14em] text-lumut">Deskripsi</label>
                    <textarea
                        id="description"
                        name="description"
                        rows="4"
                        required
                        maxlength="10000"
                        class="mt-1.5 block w-full rounded-md border border-garis bg-kertas px-3.5 py-2.5 text-sm text-tinta focus:border-daun focus:outline-none"
                    >{{ old('description') }}</textarea>
                </div>

                <div class="flex flex-wrap gap-6">
                    <label class="inline-flex items-center gap-2.5 text-sm font-medium text-tinta">
                        <input
                            type="checkbox"
                            name="is_available"
                            value="1"
                            @checked(old('is_available', true))
                            class="h-4 w-4 rounded border-garis text-daun focus:ring-sambal"
                        >
                        Produk tersedia (dapat dipesan)
                    </label>

                    <label class="inline-flex items-center gap-2.5 text-sm font-medium text-tinta">
                        <input
                            type="checkbox"
                            name="is_featured"
                            value="1"
                            @checked(old('is_featured', false))
                            class="h-4 w-4 rounded border-garis text-daun focus:ring-sambal"
                        >
                        Tampilkan di bagian unggulan halaman utama
                    </label>
                </div>

                <div class="grid grid-cols-1 gap-4 border-t border-garis pt-4 sm:grid-cols-2">
                    <div>
                        <label for="meta_title" class="block text-xs font-semibold uppercase tracking-[0.14em] text-lumut">Meta Title (SEO Opsional)</label>
                        <input
                            id="meta_title"
                            name="meta_title"
                            type="text"
                            value="{{ old('meta_title') }}"
                            maxlength="160"
                            class="mt-1.5 block w-full rounded-md border border-garis bg-kertas px-3.5 py-2 text-sm text-tinta focus:border-daun focus:outline-none"
                        >
                    </div>
                    <div>
                        <label for="meta_description" class="block text-xs font-semibold uppercase tracking-[0.14em] text-lumut">Meta Description (SEO Opsional)</label>
                        <input
                            id="meta_description"
                            name="meta_description"
                            type="text"
                            value="{{ old('meta_description') }}"
                            maxlength="320"
                            class="mt-1.5 block w-full rounded-md border border-garis bg-kertas px-3.5 py-2 text-sm text-tinta focus:border-daun focus:outline-none"
                        >
                    </div>
                </div>

                <div class="pt-2">
                    <button
                        type="submit"
                        class="inline-flex min-h-11 items-center justify-center rounded-md bg-daun px-6 text-xs font-semibold uppercase tracking-[0.14em] text-kertas transition-colors hover:bg-sambal"
                    >
                        Simpan Sebagai Draf &amp; Lanjut ke Galeri
                    </button>
                </div>
            </form>
        @endif
    </section>
@endsection
