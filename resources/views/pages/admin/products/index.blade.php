@extends('layouts.admin')

@section('title', 'Produk')
@section('eyebrow', 'Katalog')
@section('heading', 'Kelola Produk')

@section('header-actions')
    <a
        href="{{ route('admin.products.create') }}"
        class="inline-flex min-h-10 items-center justify-center rounded-md bg-daun px-4 text-xs font-semibold uppercase tracking-[0.12em] text-kertas transition-colors hover:bg-sambal"
    >
        + Tambah Produk
    </a>
@endsection

@section('content')
    <section class="rounded-lg border border-garis bg-white/80 p-5">
        <div class="flex flex-wrap items-center gap-2 border-b border-garis pb-4">
            @foreach ([
                'active' => 'Semua Aktif',
                'published' => 'Tayang',
                'draft' => 'Draf',
                'archived' => 'Diarsipkan',
                'trashed' => 'Tempat Sampah',
            ] as $key => $label)
                <a
                    href="{{ route('admin.products.index', array_filter(['lifecycle' => $key, 'q' => $search, 'category' => $selectedCategory ?: null])) }}"
                    class="rounded-md px-3 py-1.5 text-xs font-semibold transition-colors {{ $lifecycle === $key ? 'bg-daun text-kertas' : 'bg-daun-soft text-lumut hover:text-tinta' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.products.index') }}" class="mt-4 flex flex-col gap-3 lg:flex-row lg:items-center">
            <input type="hidden" name="lifecycle" value="{{ $lifecycle }}">

            <div class="flex-1">
                <label for="search-products" class="sr-only">Cari produk</label>
                <input
                    id="search-products"
                    name="q"
                    type="search"
                    value="{{ $search }}"
                    placeholder="Cari nama atau slug produk..."
                    class="block w-full rounded-md border border-garis bg-kertas px-3.5 py-2 text-sm text-tinta focus:border-daun focus:outline-none"
                >
            </div>

            <div class="sm:w-56">
                <label for="filter-category" class="sr-only">Filter kategori</label>
                <select
                    id="filter-category"
                    name="category"
                    class="block w-full rounded-md border border-garis bg-kertas px-3.5 py-2 text-sm text-tinta focus:border-daun focus:outline-none"
                >
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($selectedCategory === $category->id)>
                            {{ $category->name }}{{ $category->is_active ? '' : ' (Nonaktif)' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="inline-flex min-h-10 items-center justify-center rounded-md bg-daun px-4 text-xs font-semibold uppercase tracking-[0.12em] text-kertas transition-colors hover:bg-sambal"
                >
                    Filter
                </button>
                @if ($search !== '' || $selectedCategory > 0)
                    <a
                        href="{{ route('admin.products.index', ['lifecycle' => $lifecycle]) }}"
                        class="inline-flex min-h-10 items-center justify-center rounded-md border border-garis px-3.5 text-xs font-semibold text-lumut hover:border-daun hover:text-tinta"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>

        @if ($products->count() === 0)
            <p class="mt-6 text-sm text-lumut">Belum ada produk pada filter ini.</p>
        @else
            <div class="mt-5 overflow-x-auto">
                <table class="min-w-full divide-y divide-garis text-left text-sm">
                    <thead>
                        <tr class="text-xs font-semibold uppercase tracking-[0.12em] text-lumut">
                            <th scope="col" class="py-3 pr-4">Produk</th>
                            <th scope="col" class="py-3 pr-4">Kategori</th>
                            <th scope="col" class="py-3 pr-4">Harga</th>
                            <th scope="col" class="py-3 pr-4">Ketersediaan</th>
                            <th scope="col" class="py-3 pr-4">Galeri</th>
                            <th scope="col" class="py-3 pr-4">Lifecycle</th>
                            <th scope="col" class="py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-garis/70">
                        @foreach ($products as $product)
                            <tr>
                                <td class="py-3.5 pr-4">
                                    <p class="font-semibold text-tinta">{{ $product->name }}</p>
                                    <p class="font-mono text-xs text-lumut">{{ $product->slug }}</p>
                                </td>
                                <td class="py-3.5 pr-4 text-lumut">
                                    {{ $product->category?->name ?? '—' }}
                                </td>
                                <td class="py-3.5 pr-4 font-medium text-tinta">
                                    Rp {{ number_format($product->price, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 pr-4">
                                    <span class="rounded bg-daun-soft px-2 py-0.5 text-xs font-medium {{ $product->is_available ? 'text-daun' : 'text-sambal' }}">
                                        {{ $product->is_available ? 'Tersedia' : 'Habis' }}
                                    </span>
                                </td>
                                <td class="py-3.5 pr-4 text-xs text-lumut">
                                    {{ $product->images_count }} foto
                                </td>
                                <td class="py-3.5 pr-4">
                                    @if ($product->trashed())
                                        <span class="rounded bg-sambal/15 px-2.5 py-0.5 text-xs font-semibold text-sambal">Terhapus</span>
                                    @elseif ($product->archived_at !== null)
                                        <span class="rounded bg-daun-soft px-2.5 py-0.5 text-xs font-medium text-lumut">Diarsipkan</span>
                                    @elseif ($product->is_published)
                                        <span class="rounded bg-daun-soft px-2.5 py-0.5 text-xs font-semibold text-daun">Tayang</span>
                                    @else
                                        <span class="rounded bg-daun-soft px-2.5 py-0.5 text-xs font-medium text-lumut">Draf</span>
                                    @endif
                                </td>
                                <td class="py-3.5 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                        <a
                                            href="{{ route('admin.products.edit', $product) }}"
                                            class="rounded border border-garis px-2.5 py-1 text-xs font-semibold text-tinta hover:border-daun hover:bg-daun-soft"
                                        >
                                            Edit
                                        </a>

                                        @if ($product->trashed())
                                            <form method="POST" action="{{ route('admin.products.restore', $product) }}">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="rounded border border-daun px-2.5 py-1 text-xs font-semibold text-daun hover:bg-daun hover:text-kertas"
                                                >
                                                    Pulihkan
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-5">
                {{ $products->links() }}
            </div>
        @endif
    </section>
@endsection
