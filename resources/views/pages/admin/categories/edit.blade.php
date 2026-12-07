@extends('layouts.admin')

@section('title', 'Edit Kategori')
@section('eyebrow', 'Katalog')
@section('heading', 'Edit Kategori: ' . $category->name)

@section('header-actions')
    <a
        href="{{ route('admin.categories.index') }}"
        class="inline-flex min-h-10 items-center justify-center rounded-md border border-garis bg-kertas px-4 text-xs font-semibold uppercase tracking-[0.12em] text-tinta hover:border-daun"
    >
        &larr; Kembali
    </a>
@endsection

@section('content')
    <div class="grid max-w-4xl grid-cols-1 gap-6 lg:grid-cols-3">
        <section class="rounded-lg border border-garis bg-white/80 p-6 lg:col-span-2">
            <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="block text-xs font-semibold uppercase tracking-[0.14em] text-lumut">Nama Kategori</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name', $category->name) }}"
                        required
                        maxlength="120"
                        class="mt-1.5 block w-full rounded-md border border-garis bg-kertas px-3.5 py-2.5 text-sm text-tinta focus:border-daun focus:outline-none"
                    >
                </div>

                <div>
                    <label for="slug" class="block text-xs font-semibold uppercase tracking-[0.14em] text-lumut">Slug</label>
                    <input
                        id="slug"
                        name="slug"
                        type="text"
                        value="{{ old('slug', $category->slug) }}"
                        required
                        maxlength="150"
                        class="mt-1.5 block w-full rounded-md border border-garis bg-kertas px-3.5 py-2.5 font-mono text-sm text-tinta focus:border-daun focus:outline-none"
                    >
                </div>

                <div>
                    <label for="description" class="block text-xs font-semibold uppercase tracking-[0.14em] text-lumut">Deskripsi</label>
                    <textarea
                        id="description"
                        name="description"
                        rows="3"
                        maxlength="2000"
                        class="mt-1.5 block w-full rounded-md border border-garis bg-kertas px-3.5 py-2.5 text-sm text-tinta focus:border-daun focus:outline-none"
                    >{{ old('description', $category->description) }}</textarea>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="sort_order" class="block text-xs font-semibold uppercase tracking-[0.14em] text-lumut">Urutan Tampil</label>
                        <input
                            id="sort_order"
                            name="sort_order"
                            type="number"
                            min="0"
                            value="{{ old('sort_order', $category->sort_order) }}"
                            class="mt-1.5 block w-full rounded-md border border-garis bg-kertas px-3.5 py-2.5 text-sm text-tinta focus:border-daun focus:outline-none"
                        >
                    </div>

                    <div class="flex items-end pb-2">
                        <label class="inline-flex items-center gap-2.5 text-sm font-medium text-tinta">
                            <input
                                type="checkbox"
                                name="is_active"
                                value="1"
                                @checked(old('is_active', $category->is_active))
                                class="h-4 w-4 rounded border-garis text-daun focus:ring-sambal"
                            >
                            Aktifkan di navigasi publik
                        </label>
                    </div>
                </div>

                <div class="pt-2">
                    <button
                        type="submit"
                        class="inline-flex min-h-11 items-center justify-center rounded-md bg-daun px-6 text-xs font-semibold uppercase tracking-[0.14em] text-kertas transition-colors hover:bg-sambal"
                    >
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </section>

        <aside class="space-y-4">
            <div class="rounded-lg border border-garis bg-white/80 p-5">
                <h2 class="font-display text-base font-extrabold text-tinta">Status Kategori</h2>
                <p class="mt-1 text-xs text-lumut">
                    Menonaktifkan kategori menyembunyikan tab dan produknya di publik tanpa mengubah status produk.
                </p>
                <form method="POST" action="{{ route('admin.categories.toggle-active', $category) }}" class="mt-4">
                    @csrf
                    @method('PATCH')
                    <button
                        type="submit"
                        class="inline-flex min-h-10 w-full items-center justify-center rounded-md border border-daun px-4 text-xs font-semibold uppercase tracking-[0.12em] text-daun hover:bg-daun hover:text-kertas"
                    >
                        {{ $category->is_active ? 'Nonaktifkan Kategori' : 'Aktifkan Kategori' }}
                    </button>
                </form>
            </div>

            <div class="rounded-lg border border-sambal/30 bg-white/80 p-5">
                <h2 class="font-display text-base font-extrabold text-tinta">Hapus Kategori</h2>
                <p class="mt-1 text-xs text-lumut">
                    Hanya dapat dihapus jika tidak ada produk yang mereferensikan kategori ini.
                </p>
                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="mt-4">
                    @csrf
                    @method('DELETE')
                    <button
                        type="submit"
                        class="inline-flex min-h-10 w-full items-center justify-center rounded-md border border-sambal px-4 text-xs font-semibold uppercase tracking-[0.12em] text-sambal hover:bg-sambal hover:text-white"
                    >
                        Hapus Kategori
                    </button>
                </form>
            </div>
        </aside>
    </div>
@endsection
