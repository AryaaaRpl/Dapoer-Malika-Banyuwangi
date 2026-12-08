@php
    $title = ($activeCategory ? $activeCategory->name . ' — ' : '') . 'Katalog Menu — Dapoer Malika Banyuwangi';
    $description = 'Jelajahi katalog menu resmi Dapoer Malika Banyuwangi. Filter berdasarkan kategori atau cari menu favorit Anda.';
    $canonical = route('catalog.index', array_filter([
        'category' => $activeCategory?->slug,
        'page' => $products->currentPage() > 1 ? $products->currentPage() : null,
    ]));
@endphp

@extends('layouts.public')

@section('content')
    <section class="on-dark bg-daun py-12 text-kertas sm:py-16">
        <div class="mx-auto max-w-7xl px-5 sm:px-8">
            <p class="text-sm font-semibold uppercase tracking-widest text-kunyit">Katalog</p>
            <h1 class="mt-2 font-display text-4xl font-extrabold leading-[1.02] tracking-[-0.035em] sm:text-5xl">
                {{ $activeCategory ? $activeCategory->name : 'Katalog Menu' }}
            </h1>
            <p class="mt-3 max-w-2xl text-base leading-relaxed text-kertas/80">
                Harga dan ketersediaan menu dikelola langsung oleh pengelola Dapoer Malika Banyuwangi. Tambahkan menu ke keranjang lalu kirim pesanan lewat WhatsApp.
            </p>
        </div>
    </section>

    <section class="bg-kertas py-10 sm:py-14">
        <div class="mx-auto max-w-7xl px-5 sm:px-8">
            @if (session('cart_status'))
                <div role="status" class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-daun/30 bg-daun-soft px-4 py-3 text-sm font-medium text-daun">
                    <span>{{ session('cart_status') }}</span>
                    <a href="{{ route('cart.index') }}" class="font-semibold underline underline-offset-4 hover:text-tinta">Lihat keranjang</a>
                </div>
            @endif

            @if (session('cart_error'))
                <div role="alert" class="mb-6 rounded-xl border border-sambal/40 bg-sambal/10 px-4 py-3 text-sm font-medium text-sambal-dark">
                    {{ session('cart_error') }}
                </div>
            @endif

            {{-- Search & Category Filter --}}
            <div class="flex flex-col gap-6 border-b border-garis pb-8 lg:flex-row lg:items-end lg:justify-between">
                <nav aria-label="Filter Kategori" class="flex flex-wrap gap-2">
                    <a
                        href="{{ route('catalog.index', array_filter(['q' => $searchQuery !== '' ? $searchQuery : null])) }}"
                        @if ($selectedCategorySlug === '') aria-current="page" @endif
                        @class([
                            'inline-flex min-h-11 items-center rounded-full px-4 text-sm font-semibold transition-colors',
                            'bg-daun text-kertas' => $selectedCategorySlug === '',
                            'border border-garis bg-white text-tinta hover:border-tinta' => $selectedCategorySlug !== '',
                        ])
                    >
                        Semua Menu
                    </a>

                    @foreach ($categories as $category)
                        <a
                            href="{{ route('catalog.index', array_filter(['category' => $category->slug, 'q' => $searchQuery !== '' ? $searchQuery : null])) }}"
                            @if ($selectedCategorySlug === $category->slug) aria-current="page" @endif
                            @class([
                                'inline-flex min-h-11 items-center rounded-full px-4 text-sm font-semibold transition-colors',
                                'bg-daun text-kertas' => $selectedCategorySlug === $category->slug,
                                'border border-garis bg-white text-tinta hover:border-tinta' => $selectedCategorySlug !== $category->slug,
                            ])
                        >
                            {{ $category->name }}
                        </a>
                    @endforeach
                </nav>

                <form method="GET" action="{{ route('catalog.index') }}" class="flex w-full max-w-md items-center gap-2" role="search">
                    @if ($selectedCategorySlug !== '')
                        <input type="hidden" name="category" value="{{ $selectedCategorySlug }}">
                    @endif
                    <label for="catalog-search" class="sr-only">Cari menu</label>
                    <input
                        id="catalog-search"
                        type="search"
                        name="q"
                        value="{{ $searchQuery }}"
                        maxlength="100"
                        placeholder="Cari nama atau deskripsi menu..."
                        class="min-h-11 w-full rounded-lg border border-garis bg-white px-4 text-sm text-tinta placeholder:text-lumut focus:border-daun focus:outline-none"
                    >
                    <button type="submit" class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-lg bg-tinta px-5 text-sm font-semibold text-kertas transition-colors hover:bg-daun">
                        Cari
                    </button>
                </form>
            </div>

            {{-- Product Grid --}}
            @if ($products->isEmpty())
                <div class="mt-10 rounded-2xl border border-garis bg-white p-8 text-center sm:p-12">
                    <h2 class="font-display text-2xl font-bold tracking-[-0.02em] text-tinta">
                        Menu tidak ditemukan
                    </h2>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-lumut">
                        Belum ada menu yang sesuai dengan pencarian atau kategori yang dipilih.
                    </p>
                    @if ($selectedCategorySlug !== '' || $searchQuery !== '')
                        <a href="{{ route('catalog.index') }}" class="mt-6 inline-flex min-h-11 items-center justify-center rounded-lg bg-sambal px-6 text-sm font-semibold text-white transition-colors hover:bg-sambal-dark">
                            Tampilkan semua menu
                        </a>
                    @endif
                </div>
            @else
                <ul class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3 lg:gap-8">
                    @foreach ($products as $product)
                        @php
                            $image = $product->primaryImage ?? $product->images->first();
                            $imageUrl = $product->resolvePrimaryImageUrl();
                        @endphp
                        <li class="group">
                            <article class="flex h-full flex-col rounded-xl border border-garis bg-white p-3 sm:p-4">
                                <a href="{{ route('products.show', $product->slug) }}" class="block aspect-4/3 w-full overflow-hidden rounded-lg bg-daun-soft">
                                    @if ($imageUrl !== null)
                                        <img
                                            src="{{ $imageUrl }}"
                                            alt="{{ $image?->alt_text ?? $product->name }}"
                                            width="{{ $image?->width ?? 800 }}"
                                            height="{{ $image?->height ?? 600 }}"
                                            loading="lazy"
                                            class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.02] motion-reduce:transition-none motion-reduce:group-hover:scale-100"
                                        >
                                    @else
                                        <div class="grid h-full w-full place-items-center text-sm font-medium text-lumut">
                                            Foto belum tersedia
                                        </div>
                                    @endif
                                </a>

                                <div class="mt-4 flex flex-1 flex-col">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            @if ($product->category)
                                                <p class="text-xs font-semibold uppercase tracking-wide text-lumut">{{ $product->category->name }}</p>
                                            @endif
                                            <h2 class="mt-0.5 font-display text-xl font-bold leading-tight tracking-[-0.02em] text-tinta">
                                                <a href="{{ route('products.show', $product->slug) }}" class="hover:text-sambal">{{ $product->name }}</a>
                                            </h2>
                                        </div>

                                        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-daun-soft px-2.5 py-1 text-xs font-semibold text-daun">
                                            <span class="h-1.5 w-1.5 rounded-full bg-daun" aria-hidden="true"></span>
                                            Tersedia
                                        </span>
                                    </div>

                                    <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-lumut">
                                        {{ \Illuminate\Support\Str::limit(strip_tags($product->description), 100) }}
                                    </p>

                                    <div class="mt-auto pt-4">
                                        <div class="flex items-center justify-between gap-4 border-t border-garis pt-4">
                                            <p class="font-display text-xl font-bold tracking-[-0.02em] text-tinta">
                                                Rp {{ number_format($product->price, 0, ',', '.') }}
                                            </p>
                                            <a href="{{ route('products.show', $product->slug) }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-sambal underline underline-offset-4 hover:text-sambal-dark">
                                                Lihat detail
                                            </a>
                                        </div>

                                        <form method="POST" action="{{ route('cart.items.store') }}" class="mt-3">
                                            @csrf
                                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                                            <input type="hidden" name="quantity" value="1">
                                            <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-sambal px-4 text-sm font-semibold text-white transition-colors hover:bg-sambal-dark">
                                                + Tambah ke keranjang
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </article>
                        </li>
                    @endforeach
                </ul>

                @if ($products->hasPages())
                    <div class="mt-10">
                        {{ $products->links() }}
                    </div>
                @endif
            @endif
        </div>
    </section>
@endsection
