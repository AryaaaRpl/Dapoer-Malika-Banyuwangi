@extends('layouts.admin')

@section('title', 'Kategori')
@section('heading', 'Kelola Kategori')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}">Ringkasan</a>
    <span aria-hidden="true">/</span>
    <span class="text-tinta">Kategori</span>
@endsection

@section('header-actions')
    <a href="{{ route('admin.categories.create') }}" class="adm-btn adm-btn--primary">
        <x-icon name="plus" class="h-4 w-4" />
        <span>Tambah Kategori</span>
    </a>
@endsection

@section('content')
    <section>
        <form method="GET" action="{{ route('admin.categories.index') }}" class="adm-filter" style="margin-top: 0;">
            <div class="adm-filter__grow relative" style="max-width: 28rem;">
                <label for="search-categories" class="sr-only">Cari kategori</label>
                <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-lumut" aria-hidden="true">
                    <x-icon name="search" class="h-4 w-4" />
                </span>
                <input
                    id="search-categories"
                    name="q"
                    type="search"
                    value="{{ $search }}"
                    placeholder="Cari nama atau slug kategori..."
                    class="adm-input pl-10"
                >
            </div>
            <div class="adm-actions">
                <button type="submit" class="adm-btn adm-btn--ink">Cari</button>
                @if ($search !== '')
                    <a href="{{ route('admin.categories.index') }}" class="adm-btn adm-btn--quiet">Reset</a>
                @endif
            </div>
        </form>

        @if ($categories->count() === 0)
            <div class="adm-empty">
                <span class="dash-empty__icon" aria-hidden="true">
                    <x-icon name="folder" class="h-5 w-5" />
                </span>
                <p>Belum ada kategori yang sesuai.</p>
                <a href="{{ route('admin.categories.create') }}" class="adm-btn adm-btn--primary adm-btn--sm mt-1">
                    <x-icon name="plus" class="h-4 w-4" />
                    <span>Tambah Kategori</span>
                </a>
            </div>
        @else
            <div class="adm-table-wrap mt-4">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th scope="col">Nama</th>
                            <th scope="col">Slug</th>
                            <th scope="col">Urutan</th>
                            <th scope="col">Produk</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="is-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="adm-table__main transition-colors hover:text-sambal">
                                        {{ $category->name }}
                                    </a>
                                </td>
                                <td class="adm-mono text-lumut">{{ $category->slug }}</td>
                                <td class="text-lumut tabular-nums">{{ $category->sort_order }}</td>
                                <td class="tabular-nums font-medium">{{ $category->products_count }}</td>
                                <td>
                                    @if ($category->is_active)
                                        <span class="adm-status adm-status--live">Aktif</span>
                                    @else
                                        <span class="adm-status adm-status--muted">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="is-right">
                                    <div class="adm-table__actions">
                                        <a href="{{ route('admin.categories.edit', $category) }}" class="adm-btn adm-btn--quiet adm-btn--sm">
                                            <x-icon name="pencil" class="h-3.5 w-3.5" />
                                            <span>Edit</span>
                                        </a>

                                        <form method="POST" action="{{ route('admin.categories.toggle-active', $category) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="adm-btn adm-btn--quiet adm-btn--sm">
                                                {{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.categories.destroy', $category) }}"
                                            data-confirm-title="Hapus Kategori"
                                            data-confirm-message="Hapus kategori &quot;{{ $category->name }}&quot;? Kategori hanya dapat dihapus jika tidak memiliki produk."
                                            data-confirm-action="Hapus Kategori"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="adm-btn adm-btn--danger adm-btn--sm">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-6">
                {{ $categories->links() }}
            </div>
        @endif
    </section>
@endsection
