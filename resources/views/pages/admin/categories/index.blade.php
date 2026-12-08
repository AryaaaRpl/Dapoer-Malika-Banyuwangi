@extends('layouts.admin')

@section('title', 'Kategori')
@section('heading', 'Kelola Kategori')

@section('header-actions')
    <a href="{{ route('admin.categories.create') }}" class="adm-btn adm-btn--primary">+ Tambah Kategori</a>
@endsection

@section('content')
    <section>
        <form method="GET" action="{{ route('admin.categories.index') }}" class="adm-filter" style="margin-top: 0;">
            <div class="adm-filter__grow" style="max-width: 26rem;">
                <label for="search-categories" class="sr-only">Cari kategori</label>
                <input
                    id="search-categories"
                    name="q"
                    type="search"
                    value="{{ $search }}"
                    placeholder="Cari nama atau slug kategori..."
                    class="adm-input"
                >
            </div>
            <div class="adm-actions">
                <button type="submit" class="adm-btn adm-btn--primary">Cari</button>
                @if ($search !== '')
                    <a href="{{ route('admin.categories.index') }}" class="adm-btn adm-btn--quiet">Reset</a>
                @endif
            </div>
        </form>

        @if ($categories->count() === 0)
            <p class="adm-empty">Belum ada kategori yang sesuai.</p>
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
                                <td class="adm-table__main">{{ $category->name }}</td>
                                <td class="adm-mono text-lumut">{{ $category->slug }}</td>
                                <td class="text-lumut">{{ $category->sort_order }}</td>
                                <td>{{ $category->products_count }}</td>
                                <td>
                                    @if ($category->is_active)
                                        <span class="adm-status adm-status--live">Aktif</span>
                                    @else
                                        <span class="adm-status adm-status--muted">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="is-right">
                                    <div class="adm-table__actions">
                                        <a href="{{ route('admin.categories.edit', $category) }}" class="adm-btn adm-btn--quiet adm-btn--sm">Edit</a>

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
                                            onsubmit="if (! confirm('Hapus kategori &quot;{{ addslashes($category->name) }}&quot;? Kategori hanya dapat dihapus jika tidak memiliki produk.')) return false; this.querySelector('button[type=submit]').disabled = true;"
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
