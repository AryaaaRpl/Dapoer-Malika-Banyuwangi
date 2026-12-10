@extends('layouts.admin')

@section('title', 'Produk')
@section('heading', 'Kelola Produk')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}">Ringkasan</a>
    <span aria-hidden="true">/</span>
    <span class="text-tinta">Produk</span>
@endsection

@section('header-actions')
    <a href="{{ route('admin.products.create') }}" class="adm-btn adm-btn--primary">
        <x-icon name="plus" class="h-4 w-4" />
        <span>Tambah Produk</span>
    </a>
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

            <div class="adm-filter__grow relative">
                <label for="search-products" class="sr-only">Cari produk</label>
                <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-lumut" aria-hidden="true">
                    <x-icon name="search" class="h-4 w-4" />
                </span>
                <input
                    id="search-products"
                    name="q"
                    type="search"
                    value="{{ $search }}"
                    placeholder="Cari nama atau slug produk..."
                    class="adm-input pl-10"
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
                <button type="submit" class="adm-btn adm-btn--ink">
                    <x-icon name="filter" class="h-4 w-4" />
                    <span>Filter</span>
                </button>
                @if ($search !== '' || $selectedCategory > 0)
                    <a href="{{ route('admin.products.index', ['lifecycle' => $lifecycle]) }}" class="adm-btn adm-btn--quiet">Reset</a>
                @endif
            </div>
        </form>

        @if ($products->count() === 0)
            <div class="adm-empty">
                <span class="dash-empty__icon" aria-hidden="true">
                    <x-icon name="package" class="h-5 w-5" />
                </span>
                <p>Belum ada produk pada filter ini.</p>
                @if ($search === '' && $selectedCategory === 0 && $lifecycle === 'active')
                    <a href="{{ route('admin.products.create') }}" class="adm-btn adm-btn--primary adm-btn--sm mt-1">
                        <x-icon name="plus" class="h-4 w-4" />
                        <span>Tambah Produk Baru</span>
                    </a>
                @endif
            </div>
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
                            @php
                                $thumbUrl = $product->resolvePrimaryImageUrl();
                            @endphp
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <div class="adm-thumb">
                                            @if ($thumbUrl !== null)
                                                <img src="{{ $thumbUrl }}" alt="{{ $product->name }}" loading="lazy" decoding="async">
                                            @else
                                                <x-icon name="image" class="h-4 w-4" />
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <a href="{{ route('admin.products.edit', $product) }}" class="adm-table__main hover:text-sambal transition-colors">
                                                    {{ $product->name }}
                                                </a>
                                                @if ($product->is_featured)
                                                    <span class="inline-flex items-center rounded-full bg-sambal-soft border border-sambal-border px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-sambal">
                                                        Unggulan
                                                    </span>
                                                @endif
                                            </div>
                                            <p class="adm-table__sub adm-mono truncate">{{ $product->slug }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="dash-cat-chip">{{ $product->category?->name ?? '—' }}</span></td>
                                <td class="dash-price">Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                                <td>
                                    @if ($product->is_available)
                                        <span class="adm-status adm-status--live">Tersedia</span>
                                    @else
                                        <span class="adm-status adm-status--bad">Habis</span>
                                    @endif
                                </td>
                                <td class="text-lumut tabular-nums">{{ $product->images_count }} foto</td>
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
                                        <a href="{{ route('admin.products.edit', $product) }}" class="adm-btn adm-btn--quiet adm-btn--sm">
                                            <x-icon name="pencil" class="h-3.5 w-3.5" />
                                            <span>Edit</span>
                                        </a>

                                        @if ($product->trashed())
                                            <form method="POST" action="{{ route('admin.products.restore', $product) }}">
                                                @csrf
                                                <button type="submit" class="adm-btn adm-btn--primary adm-btn--sm">Pulihkan</button>
                                            </form>
                                        @else
                                            <div class="adm-dropdown" data-dropdown>
                                                <button
                                                    type="button"
                                                    data-dropdown-trigger
                                                    aria-expanded="false"
                                                    aria-label="Aksi lainnya untuk {{ $product->name }}"
                                                    class="adm-btn adm-btn--quiet adm-btn--sm"
                                                    style="padding: 0 0.5rem;"
                                                >
                                                    <x-icon name="more-vertical" class="h-4 w-4" />
                                                </button>
                                                <div class="adm-dropdown__menu hidden" data-dropdown-menu>
                                                    @if ($product->archived_at !== null)
                                                        <form method="POST" action="{{ route('admin.products.unarchive', $product) }}">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit" class="adm-dropdown__item">
                                                                <x-icon name="archive-restore" class="h-3.5 w-3.5 text-lumut" />
                                                                <span>Keluarkan dari Arsip</span>
                                                            </button>
                                                        </form>
                                                    @else
                                                        @if ($product->is_published)
                                                            <form method="POST" action="{{ route('admin.products.unpublish', $product) }}">
                                                                @csrf
                                                                @method('PATCH')
                                                                <button type="submit" class="adm-dropdown__item">
                                                                    <x-icon name="eye-off" class="h-3.5 w-3.5 text-lumut" />
                                                                    <span>Kembalikan ke Draf</span>
                                                                </button>
                                                            </form>
                                                        @else
                                                            <form method="POST" action="{{ route('admin.products.publish', $product) }}">
                                                                @csrf
                                                                @method('PATCH')
                                                                <button type="submit" class="adm-dropdown__item">
                                                                    <x-icon name="globe" class="h-3.5 w-3.5 text-emerald" />
                                                                    <span>Tayangkan Produk</span>
                                                                </button>
                                                            </form>
                                                        @endif

                                                        <form method="POST" action="{{ route('admin.products.archive', $product) }}">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit" class="adm-dropdown__item">
                                                                <x-icon name="archive" class="h-3.5 w-3.5 text-lumut" />
                                                                <span>Arsipkan</span>
                                                            </button>
                                                        </form>
                                                    @endif

                                                    <form
                                                        method="POST"
                                                        action="{{ route('admin.products.destroy', $product) }}"
                                                        data-confirm-title="Pindahkan ke Tempat Sampah"
                                                        data-confirm-message="Produk &quot;{{ $product->name }}&quot; akan dipindahkan ke tempat sampah dan tidak lagi tayang di publik. Lanjutkan?"
                                                        data-confirm-action="Pindahkan"
                                                    >
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="adm-dropdown__item adm-dropdown__item--danger">
                                                            <x-icon name="trash-2" class="h-3.5 w-3.5" />
                                                            <span>Hapus</span>
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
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
