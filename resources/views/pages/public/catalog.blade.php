@php
    $title = ($activeCategory ? $activeCategory->name . ' — ' : '') . 'Menu & Katalog Harga — Dapoer Malika Banyuwangi';
    $description = 'Jelajahi menu dan daftar harga resmi Dapoer Malika Banyuwangi. Filter berdasarkan kategori atau cari sajian favorit Anda.';
    $canonical = route('catalog.index', array_filter([
        'category' => $activeCategory?->slug,
        'page' => $products->currentPage() > 1 ? $products->currentPage() : null,
    ]));
@endphp

@extends('layouts.public')

@section('content')
    {{-- Catalog Header & Filter Controls (White Editorial Canvas) --}}
    <section class="border-b border-garis bg-kartu py-10 sm:py-14">
        <div class="mx-auto max-w-7xl px-5 sm:px-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <span class="dm-eyebrow">Direktori Sajian Resmi</span>
                    <h1 class="mt-3 font-display text-4xl font-bold leading-[1.06] tracking-[-0.02em] text-tinta sm:text-5xl">
                        {{ $activeCategory ? $activeCategory->name : 'Menu & Katalog' }}
                    </h1>
                    <p class="mt-2.5 text-sm font-medium text-lumut sm:text-base">
                        <span class="font-semibold tabular-nums text-tinta">{{ $products->total() }}</span> pilihan tersedia &middot; Harga resmi dikelola langsung oleh pengelola
                    </p>
                </div>

                <a href="{{ route('cart.index') }}" class="inline-flex min-h-11 items-center gap-2 rounded-full border border-garis bg-kertas px-4 text-sm font-semibold text-tinta transition-colors hover:border-sambal hover:text-sambal">
                    <x-icon name="shopping-bag" class="h-4 w-4 text-sambal" />
                    <span>Keranjang Pesanan</span>
                    <x-icon name="arrow-right" class="h-3.5 w-3.5 text-lumut" />
                </a>
            </div>

            {{-- Search Bar --}}
            <form method="GET" action="{{ route('catalog.index') }}" class="mt-7 flex flex-col gap-2.5 sm:flex-row sm:items-center" role="search">
                @if ($selectedCategorySlug !== '')
                    <input type="hidden" name="category" value="{{ $selectedCategorySlug }}">
                @endif
                <div class="relative flex-1">
                    <label for="catalog-search" class="sr-only">Cari menu</label>
                    <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-lumut" aria-hidden="true">
                        <x-icon name="search" class="h-4 w-4" />
                    </span>
                    <input
                        id="catalog-search"
                        type="search"
                        name="q"
                        value="{{ $searchQuery }}"
                        maxlength="100"
                        placeholder="Cari nama hidangan, bahan, atau deskripsi..."
                        class="min-h-12 w-full rounded-full border border-garis bg-kertas pl-11 pr-4 text-sm text-tinta placeholder:text-lumut transition-colors focus:border-tinta focus:bg-kartu focus:outline-none"
                    >
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="inline-flex min-h-12 flex-1 cursor-pointer items-center justify-center rounded-full bg-tinta px-6 text-sm font-semibold text-white transition-colors hover:bg-sambal sm:flex-none">
                        Cari menu
                    </button>
                    @if ($searchQuery !== '')
                        <a href="{{ route('catalog.index', array_filter(['category' => $selectedCategorySlug !== '' ? $selectedCategorySlug : null])) }}" class="inline-flex min-h-12 items-center justify-center rounded-full border border-garis bg-kartu px-5 text-sm font-semibold text-tinta transition-colors hover:border-tinta">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            {{-- Category Pills --}}
            <nav aria-label="Filter Kategori" class="mt-5 flex flex-wrap gap-2">
                <a
                    href="{{ route('catalog.index', array_filter(['q' => $searchQuery !== '' ? $searchQuery : null])) }}"
                    @if ($selectedCategorySlug === '') aria-current="page" @endif
                    @class([
                        'inline-flex min-h-10 items-center rounded-full px-4 text-sm font-semibold transition-colors',
                        'bg-sambal text-white' => $selectedCategorySlug === '',
                        'border border-garis bg-kartu text-tinta hover:border-tinta' => $selectedCategorySlug !== '',
                    ])
                >
                    Semua Menu
                </a>

                @foreach ($categories as $category)
                    <a
                        href="{{ route('catalog.index', array_filter(['category' => $category->slug, 'q' => $searchQuery !== '' ? $searchQuery : null])) }}"
                        @if ($selectedCategorySlug === $category->slug) aria-current="page" @endif
                        @class([
                            'inline-flex min-h-10 items-center rounded-full px-4 text-sm font-semibold transition-colors',
                            'bg-sambal text-white' => $selectedCategorySlug === $category->slug,
                            'border border-garis bg-kartu text-tinta hover:border-tinta' => $selectedCategorySlug !== $category->slug,
                        ])
                    >
                        {{ $category->name }}
                    </a>
                @endforeach
            </nav>
        </div>
    </section>

    {{-- Product Grid (Warm Ivory Canvas) --}}
    <section class="bg-kertas py-10 sm:py-14">
        <div class="mx-auto max-w-7xl px-5 sm:px-8">
            @if (session('cart_status'))
                <div role="status" class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-emerald-border bg-emerald-soft px-4 py-3 text-sm font-medium text-emerald">
                    <span class="flex items-center gap-2">
                        <x-icon name="check-circle-2" class="h-4 w-4 shrink-0" />
                        <span>{{ session('cart_status') }}</span>
                    </span>
                    <a href="{{ route('cart.index') }}" class="font-semibold underline underline-offset-4 hover:text-tinta">Lihat keranjang</a>
                </div>
            @endif

            @if (session('cart_error'))
                <div role="alert" class="mb-6 flex items-center gap-2 rounded-xl border border-sambal-border bg-sambal-soft px-4 py-3 text-sm font-medium text-sambal-dark">
                    <x-icon name="alert-circle" class="h-4 w-4 shrink-0" />
                    <span>{{ session('cart_error') }}</span>
                </div>
            @endif

            @if ($products->isEmpty())
                <x-ui.empty-state
                    icon="search"
                    title="Menu tidak ditemukan"
                    description="Belum ada menu yang sesuai dengan pencarian atau kategori yang dipilih."
                >
                    @if ($selectedCategorySlug !== '' || $searchQuery !== '')
                        <a href="{{ route('catalog.index') }}" class="dm-btn dm-btn-primary">
                            Tampilkan semua menu
                        </a>
                    @endif
                </x-ui.empty-state>
            @else
                <ul class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3 lg:gap-8">
                    @foreach ($products as $product)
                        @php
                            $image = $product->primaryImage ?? $product->images->first();
                            $imageUrl = $product->resolvePrimaryImageUrl();
                        @endphp
                        <li>
                            <x-public.product-card
                                :product-id="$product->id"
                                :name="$product->name"
                                :category-name="$product->category?->name"
                                :description="\Illuminate\Support\Str::limit(strip_tags($product->description), 100)"
                                :price-formatted="'Rp ' . number_format($product->price, 0, ',', '.')"
                                availability-label="Tersedia"
                                :image-url="$imageUrl"
                                :image-alt="$image?->alt_text ?? $product->name"
                                :image-width="$image?->width ?? 800"
                                :image-height="$image?->height ?? 600"
                                :detail-url="route('products.show', $product->slug)"
                                :is-featured="(bool) $product->is_featured"
                                :show-add-to-cart="true"
                            />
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

    {{-- Scannable Price Ledger Section (White Canvas) --}}
    @if ($products->isNotEmpty())
        <section id="katalog-harga" aria-labelledby="catalog-price-sheet-heading" class="border-t border-garis bg-kartu py-14 sm:py-16">
            <div class="mx-auto max-w-5xl px-5 sm:px-8">
                <div class="flex flex-wrap items-end justify-between gap-4 border-b border-garis pb-5">
                    <div>
                        <span class="dm-eyebrow">Ringkasan Harga</span>
                        <h2 id="catalog-price-sheet-heading" class="mt-2 font-display text-2xl font-bold tracking-[-0.02em] text-tinta sm:text-3xl">
                            Daftar Harga Cepat
                        </h2>
                    </div>
                    <p class="text-xs font-medium text-lumut">Seluruh harga berlaku per porsi/item (min. 1 porsi)</p>
                </div>

                <ul class="divide-y divide-garis">
                    @foreach ($products as $product)
                        <li class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 py-3.5">
                            <div class="flex min-w-0 items-baseline gap-2.5">
                                <a href="{{ route('products.show', $product->slug) }}" class="font-display text-base font-bold text-tinta transition-colors hover:text-sambal sm:text-lg">
                                    {{ $product->name }}
                                </a>
                                @if ($product->category)
                                    <span class="text-xs text-lumut">{{ $product->category->name }}</span>
                                @endif
                            </div>
                            <span class="dm-ledger-dots hidden sm:block" aria-hidden="true"></span>
                            <div class="flex items-baseline gap-4">
                                <span class="font-sans text-base font-bold tabular-nums text-tinta">
                                    Rp {{ number_format($product->price, 0, ',', '.') }}
                                </span>
                                <a href="{{ route('products.show', $product->slug) }}" class="text-xs font-semibold text-sambal hover:underline">
                                    Detail
                                </a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- Bottom Conversion Band --}}
    <section class="on-red bg-sambal py-14 text-white sm:py-16">
        <div class="mx-auto max-w-4xl px-5 text-center sm:px-8">
            <h2 class="font-display text-3xl font-bold tracking-[-0.02em] sm:text-4xl">
                Sudah pilih menunya?
            </h2>
            <p class="mx-auto mt-3 max-w-lg text-sm leading-relaxed text-white/90 sm:text-base">
                Periksa daftar menu yang telah Anda pilih di keranjang belanja, lalu kirim rincian pesanan lewat WhatsApp resmi kami.
            </p>
            <div class="mt-6 flex justify-center">
                <a href="{{ route('cart.index') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-full bg-kartu px-8 text-sm font-bold text-sambal transition-colors hover:bg-tinta hover:text-white">
                    <x-icon name="shopping-bag" class="h-4 w-4" />
                    <span>Buka Keranjang &amp; Pesan</span>
                </a>
            </div>
        </div>
    </section>
@endsection
