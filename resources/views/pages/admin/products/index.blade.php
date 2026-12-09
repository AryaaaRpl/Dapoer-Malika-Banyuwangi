@extends('layouts.admin')

@section('title', 'Produk')
@section('heading', 'Kelola Produk')

@section('header-actions')
    <a href="{{ route('admin.products.create') }}" class="adm-btn adm-btn--primary">+ Tambah Produk</a>
@endsection

@section('content')
    <section>
        <nav aria-label="Filter status produk" class="adm-tabs">
            @foreach ([
                'active' => 'Semua Aktif',
                'published' => 'Tayang',
                'draft' => 'Draf',
                'archived' => 'Diarsipkan',
                'trashed' => 'Tempat Sampah',
            ] as $key => $label)
                <a
                    href="{{ route('admin.products.index', array_filter(['lifecycle' => $key, 'q' => $search, 'category' => $selectedCategory ?: null])) }}"
                    @if ($lifecycle === $key) aria-current="page" @endif
                >{{ $label }}</a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('admin.products.index') }}" class="adm-filter">
            <input type="hidden" name="lifecycle" value="{{ $lifecycle }}">

            <div class="adm-filter__grow">
                <label for="search-products" class="sr-only">Cari produk</label>
                <input
                    id="search-products"
                    name="q"
                    type="search"
                    value="{{ $search }}"
                    placeholder="Cari nama atau slug produk..."
                    class="adm-input"
                >
            </div>

            <div class="adm-filter__select">
                <label for="filter-category" class="sr-only">Filter kategori</label>
                <select id="filter-category" name="category" class="adm-input">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($selectedCategory === $category->id)>
                            {{ $category->name }}{{ $category->is_active ? '' : ' (Nonaktif)' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="adm-actions">
                <button type="submit" class="adm-btn adm-btn--primary">Filter</button>
                @if ($search !== '' || $selectedCategory > 0)
                    <a href="{{ route('admin.products.index', ['lifecycle' => $lifecycle]) }}" class="adm-btn adm-btn--quiet">Reset</a>
                @endif
            </div>
        </form>

        @if ($products->count() === 0)
            <p class="adm-empty">Belum ada produk pada filter ini.</p>
        @else
            <div class="adm-table-wrap mt-4">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th scope="col">Produk</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Harga</th>
                            <th scope="col">Ketersediaan</th>
                            <th scope="col">Galeri</th>
                            <th scope="col">Lifecycle</th>
                            <th scope="col" class="is-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr>
                                <td>
                                    <p class="adm-table__main">{{ $product->name }}</p>
                                    <p class="adm-table__sub adm-mono">{{ $product->slug }}</p>
                                </td>
                                <td><span class="dash-cat-chip">{{ $product->category?->name ?? '—' }}</span></td>
                                <td class="adm-table__main">Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                                <td>
                                    @if ($product->is_available)
                                        <span class="adm-status adm-status--live">Tersedia</span>
                                    @else
                                        <span class="adm-status adm-status--bad">Habis</span>
                                    @endif
                                </td>
                                <td class="text-lumut">{{ $product->images_count }} foto</td>
                                <td>
                                    @if ($product->trashed())
                                        <span class="adm-status adm-status--bad">Terhapus</span>
                                    @elseif ($product->archived_at !== null)
                                        <span class="adm-status adm-status--muted">Diarsipkan</span>
                                    @elseif ($product->is_published)
                                        <span class="adm-status adm-status--live">Tayang</span>
                                    @else
                                        <span class="adm-status adm-status--draft">Draf</span>
                                    @endif
                                </td>
                                <td class="is-right">
                                    <div class="adm-table__actions">
                                        <a href="{{ route('admin.products.edit', $product) }}" class="adm-btn adm-btn--quiet adm-btn--sm">Edit</a>

                                        @if ($product->trashed())
                                            <form method="POST" action="{{ route('admin.products.restore', $product) }}">
                                                @csrf
                                                <button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Pulihkan</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-6">
                {{ $products->links() }}
            </div>
        @endif
    </section>
@endsection
