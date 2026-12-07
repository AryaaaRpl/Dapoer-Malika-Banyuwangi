@extends('layouts.admin')

@section('title', 'Kategori')
@section('eyebrow', 'Katalog')
@section('heading', 'Kelola Kategori')

@section('header-actions')
    <a
        href="{{ route('admin.categories.create') }}"
        class="inline-flex min-h-10 items-center justify-center rounded-md bg-daun px-4 text-xs font-semibold uppercase tracking-[0.12em] text-kertas transition-colors hover:bg-sambal"
    >
        + Tambah Kategori
    </a>
@endsection

@section('content')
    <section class="rounded-lg border border-garis bg-white/80 p-5">
        <form method="GET" action="{{ route('admin.categories.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <label for="search-categories" class="sr-only">Cari kategori</label>
            <input
                id="search-categories"
                name="q"
                type="search"
                value="{{ $search }}"
                placeholder="Cari nama atau slug kategori..."
                class="block w-full rounded-md border border-garis bg-kertas px-3.5 py-2 text-sm text-tinta focus:border-daun focus:outline-none sm:max-w-sm"
            >
            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="inline-flex min-h-10 items-center justify-center rounded-md bg-daun px-4 text-xs font-semibold uppercase tracking-[0.12em] text-kertas transition-colors hover:bg-sambal"
                >
                    Cari
                </button>
                @if ($search !== '')
                    <a
                        href="{{ route('admin.categories.index') }}"
                        class="inline-flex min-h-10 items-center justify-center rounded-md border border-garis px-3.5 text-xs font-semibold text-lumut hover:border-daun hover:text-tinta"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>

        @if ($categories->count() === 0)
            <p class="mt-6 text-sm text-lumut">Belum ada kategori yang sesuai.</p>
        @else
            <div class="mt-5 overflow-x-auto">
                <table class="min-w-full divide-y divide-garis text-left text-sm">
                    <thead>
                        <tr class="text-xs font-semibold uppercase tracking-[0.12em] text-lumut">
                            <th scope="col" class="py-3 pr-4">Nama</th>
                            <th scope="col" class="py-3 pr-4">Slug</th>
                            <th scope="col" class="py-3 pr-4">Urutan</th>
                            <th scope="col" class="py-3 pr-4">Produk</th>
                            <th scope="col" class="py-3 pr-4">Status</th>
                            <th scope="col" class="py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-garis/70">
                        @foreach ($categories as $category)
                            <tr>
                                <td class="py-3.5 pr-4 font-semibold text-tinta">{{ $category->name }}</td>
                                <td class="py-3.5 pr-4 font-mono text-xs text-lumut">{{ $category->slug }}</td>
                                <td class="py-3.5 pr-4 text-lumut">{{ $category->sort_order }}</td>
                                <td class="py-3.5 pr-4 text-tinta">{{ $category->products_count }}</td>
                                <td class="py-3.5 pr-4">
                                    @if ($category->is_active)
                                        <span class="rounded bg-daun-soft px-2.5 py-0.5 text-xs font-semibold text-daun">Aktif</span>
                                    @else
                                        <span class="rounded bg-daun-soft px-2.5 py-0.5 text-xs font-medium text-lumut">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="py-3.5 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                        <a
                                            href="{{ route('admin.categories.edit', $category) }}"
                                            class="rounded border border-garis px-2.5 py-1 text-xs font-semibold text-tinta hover:border-daun hover:bg-daun-soft"
                                        >
                                            Edit
                                        </a>

                                        <form method="POST" action="{{ route('admin.categories.toggle-active', $category) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="rounded border border-garis px-2.5 py-1 text-xs font-semibold text-lumut hover:border-daun hover:text-tinta"
                                            >
                                                {{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="rounded border border-sambal/40 px-2.5 py-1 text-xs font-semibold text-sambal hover:bg-sambal hover:text-white"
                                            >
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-5">
                {{ $categories->links() }}
            </div>
        @endif
    </section>
@endsection
