@extends('layouts.admin')

@section('title', 'Tambah Kategori')
@section('eyebrow', 'Katalog')
@section('heading', 'Tambah Kategori Baru')

@section('header-actions')
    <a
        href="{{ route('admin.categories.index') }}"
        class="inline-flex min-h-10 items-center justify-center rounded-md border border-garis bg-kertas px-4 text-xs font-semibold uppercase tracking-[0.12em] text-tinta hover:border-daun"
    >
        &larr; Kembali
    </a>
@endsection

@section('content')
    <section class="max-w-2xl rounded-lg border border-garis bg-white/80 p-6">
        <form method="POST" action="{{ route('admin.categories.store') }}" class="space-y-5">
            @csrf

            <div>
                <label for="name" class="block text-xs font-semibold uppercase tracking-[0.14em] text-lumut">Nama Kategori</label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name') }}"
                    required
                    maxlength="120"
                    class="mt-1.5 block w-full rounded-md border border-garis bg-kertas px-3.5 py-2.5 text-sm text-tinta focus:border-daun focus:outline-none"
                >
            </div>

            <div>
                <label for="slug" class="block text-xs font-semibold uppercase tracking-[0.14em] text-lumut">
                    Slug <span class="font-normal normal-case">(opsional, otomatis dari nama jika kosong)</span>
                </label>
                <input
                    id="slug"
                    name="slug"
                    type="text"
                    value="{{ old('slug') }}"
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
                >{{ old('description') }}</textarea>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="sort_order" class="block text-xs font-semibold uppercase tracking-[0.14em] text-lumut">Urutan Tampil</label>
                    <input
                        id="sort_order"
                        name="sort_order"
                        type="number"
                        min="0"
                        value="{{ old('sort_order', 0) }}"
                        class="mt-1.5 block w-full rounded-md border border-garis bg-kertas px-3.5 py-2.5 text-sm text-tinta focus:border-daun focus:outline-none"
                    >
                </div>

                <div class="flex items-end pb-2">
                    <label class="inline-flex items-center gap-2.5 text-sm font-medium text-tinta">
                        <input
                            type="checkbox"
                            name="is_active"
                            value="1"
                            @checked(old('is_active', true))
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
                    Simpan Kategori
                </button>
            </div>
        </form>
    </section>
@endsection
