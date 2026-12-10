@php
    $title = ($product->meta_title ?: $product->name) . ' — Dapoer Malika Banyuwangi';
    $description = $product->meta_description ?: \Illuminate\Support\Str::limit(strip_tags($product->description), 155);
    $canonical = route('products.show', $product->slug);
    $primaryImage = $images[0] ?? null;
    $schemaData = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->name,
        'description' => strip_tags($product->description),
        'offers' => [
            '@type' => 'Offer',
            'price' => $product->price,
            'priceCurrency' => 'IDR',
            'availability' => 'https://schema.org/InStock',
            'url' => $canonical,
        ],
    ];
    if ($primaryImage !== null) {
        $schemaData['image'] = url($primaryImage['url']);
    }
@endphp

@extends('layouts.public')

@section('content')
    @push('head')
        <x-public.json-ld :data="$schemaData" />
    @endpush

    <section class="bg-kartu py-8 sm:py-12">
        <div class="mx-auto max-w-7xl px-5 sm:px-8">
            <nav aria-label="Breadcrumb" class="mb-6 text-sm text-lumut">
                <ol class="flex flex-wrap items-center gap-2">
                    <li><a href="{{ route('home') }}" class="transition-colors hover:text-tinta hover:underline">Beranda</a></li>
                    <li aria-hidden="true">/</li>
                    <li><a href="{{ route('catalog.index') }}" class="transition-colors hover:text-tinta hover:underline">Menu</a></li>
                    @if ($product->category)
                        <li aria-hidden="true">/</li>
                        <li>
                            <a href="{{ route('catalog.index', ['category' => $product->category->slug]) }}" class="transition-colors hover:text-tinta hover:underline">
                                {{ $product->category->name }}
                            </a>
                        </li>
                    @endif
                    <li aria-hidden="true">/</li>
                    <li class="font-semibold text-tinta" aria-current="page">{{ $product->name }}</li>
                </ol>
            </nav>

            @if (session('cart_status'))
                <div role="status" class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-emerald-border bg-emerald-soft px-4 py-3 text-sm font-medium text-emerald">
                    <span class="flex items-center gap-2">
                        <x-icon name="check-circle-2" class="h-4 w-4 shrink-0" />
                        <span>{{ session('cart_status') }}</span>
                    </span>
                    <a href="{{ route('cart.index') }}" class="font-semibold underline underline-offset-4 hover:text-tinta">Buka keranjang</a>
                </div>
            @endif

            @if (session('cart_error'))
                <div role="alert" class="mb-6 flex items-center gap-2 rounded-xl border border-sambal-border bg-sambal-soft px-4 py-3 text-sm font-medium text-sambal-dark">
                    <x-icon name="alert-circle" class="h-4 w-4 shrink-0" />
                    <span>{{ session('cart_error') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="mb-6 rounded-xl border border-sambal-border bg-sambal-soft px-4 py-3 text-sm font-medium text-sambal-dark">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:gap-14">
                {{-- Image Gallery --}}
                <div class="lg:col-span-7">
                    <div class="overflow-hidden rounded-2xl border border-garis bg-kertas p-3 sm:p-4">
                        <div class="aspect-4/3 w-full overflow-hidden rounded-xl bg-daun-soft">
                            @if ($primaryImage !== null)
                                <img
                                    id="product-main-image"
                                    src="{{ $primaryImage['url'] }}"
                                    alt="{{ $primaryImage['alt'] }}"
                                    width="{{ $primaryImage['width'] }}"
                                    height="{{ $primaryImage['height'] }}"
                                    class="h-full w-full object-cover"
                                >
                            @else
                                <div class="grid h-full w-full place-items-center text-sm font-medium text-lumut">
                                    <div class="flex flex-col items-center gap-2">
                                        <x-icon name="utensils-crossed" class="h-6 w-6 text-lumut/70" />
                                        <span>Foto menu belum tersedia</span>
                                    </div>
                                </div>
                            @endif
                        </div>

                        @if (count($images) > 1)
                            <div class="mt-3 grid grid-cols-4 gap-2.5 sm:grid-cols-5" role="list" aria-label="Galeri foto produk">
                                @foreach ($images as $index => $image)
                                    <button
                                        type="button"
                                        data-gallery-thumb
                                        data-image-src="{{ $image['url'] }}"
                                        data-image-alt="{{ $image['alt'] }}"
                                        aria-pressed="{{ $index === 0 ? 'true' : 'false' }}"
                                        aria-label="Lihat foto {{ $index + 1 }} untuk {{ $product->name }}"
                                        class="aspect-4/3 cursor-pointer overflow-hidden rounded-lg border-2 {{ $index === 0 ? 'border-sambal' : 'border-garis' }} bg-daun-soft transition-colors hover:border-tinta"
                                    >
                                        <img src="{{ $image['url'] }}" alt="{{ $image['alt'] }}" loading="lazy" class="h-full w-full object-cover">
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Product Info & Sticky Order Panel --}}
                <div class="lg:col-span-5 lg:sticky lg:top-24 lg:self-start">
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($product->category)
                            <x-ui.badge variant="neutral" :dot="false">{{ $product->category->name }}</x-ui.badge>
                        @endif
                        <x-ui.badge variant="live">Tersedia</x-ui.badge>
                        @if ($product->is_featured)
                            <x-ui.badge variant="featured" :dot="false">Unggulan</x-ui.badge>
                        @endif
                    </div>

                    <h1 class="mt-4 font-display text-3xl font-bold leading-[1.1] tracking-[-0.02em] text-tinta sm:text-[2.65rem]">
                        {{ $product->name }}
                    </h1>

                    <div class="mt-5 flex flex-wrap items-baseline justify-between gap-4 border-y border-garis py-4">
                        <div>
                            <span class="block text-[11px] font-bold uppercase tracking-[0.1em] text-lumut">Harga resmi</span>
                            <p class="mt-0.5 font-sans text-3xl font-bold tracking-[-0.02em] tabular-nums text-tinta sm:text-4xl">
                                Rp {{ number_format($product->price, 0, ',', '.') }}
                            </p>
                        </div>
                        <span class="text-xs font-medium text-lumut">Min. pemesanan 1 porsi</span>
                    </div>

                    <div class="mt-6 text-base leading-relaxed text-lumut">
                        {!! nl2br(e($product->description)) !!}
                    </div>

                    <form method="POST" action="{{ route('cart.items.store') }}" class="mt-8 rounded-2xl border border-garis bg-kertas p-5 sm:p-6" data-loading-form>
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">

                        <div class="flex flex-col gap-4 sm:flex-row sm:items-end">
                            <div>
                                <label for="quantity" class="block text-sm font-semibold text-tinta">Jumlah</label>
                                <div class="mt-1.5 inline-flex items-center overflow-hidden rounded-xl border border-garis bg-kartu" data-qty-control>
                                    <button
                                        type="button"
                                        data-qty-dec
                                        aria-label="Kurangi jumlah"
                                        class="grid h-11 w-11 cursor-pointer place-items-center text-tinta transition-colors hover:bg-daun-soft"
                                    >
                                        <x-icon name="minus" class="h-4 w-4" />
                                    </button>
                                    <input
                                        id="quantity"
                                        type="number"
                                        name="quantity"
                                        value="{{ old('quantity', 1) }}"
                                        min="1"
                                        required
                                        data-qty-input
                                        class="h-11 w-14 border-x border-garis bg-kartu text-center text-base font-bold tabular-nums text-tinta focus:outline-none"
                                    >
                                    <button
                                        type="button"
                                        data-qty-inc
                                        aria-label="Tambah jumlah"
                                        class="grid h-11 w-11 cursor-pointer place-items-center text-tinta transition-colors hover:bg-daun-soft"
                                    >
                                        <x-icon name="plus" class="h-4 w-4" />
                                    </button>
                                </div>
                            </div>

                            <button type="submit" class="inline-flex min-h-11 flex-1 cursor-pointer items-center justify-center gap-2 rounded-xl bg-sambal px-6 text-sm font-semibold text-white transition-colors hover:bg-sambal-dark disabled:opacity-60">
                                <x-icon name="shopping-bag" class="h-4 w-4" />
                                <span>+ Tambah ke keranjang</span>
                            </button>
                        </div>

                        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-garis pt-4 text-sm">
                            <a href="{{ route('cart.index') }}" class="inline-flex items-center gap-1.5 font-semibold text-tinta underline underline-offset-4 hover:text-sambal">
                                <span>Buka keranjang &amp; checkout</span>
                                <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                            </a>

                            @if ($inquiryUrl !== null)
                                <a href="{{ $inquiryUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 font-semibold text-sambal underline underline-offset-4 hover:text-sambal-dark">
                                    <x-icon name="message-circle" class="h-4 w-4" />
                                    <span>Tanya menu via WhatsApp</span>
                                </a>
                            @elseif (! $whatsappConfigured)
                                <span class="text-xs text-lumut">WhatsApp resmi belum dikonfigurasi</span>
                            @endif
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    @if ($relatedProducts->isNotEmpty())
        <section class="border-t border-garis bg-kertas py-14 sm:py-16">
            <div class="mx-auto max-w-7xl px-5 sm:px-8">
                <div class="flex flex-wrap items-end justify-between gap-4 border-b border-garis pb-5">
                    <div>
                        <span class="dm-eyebrow">Pilihan Serupa</span>
                        <h2 class="mt-2 font-display text-2xl font-bold tracking-[-0.02em] text-tinta sm:text-3xl">
                            Menu lainnya di {{ $product->category?->name ?? 'katalog' }}
                        </h2>
                    </div>
                    <a href="{{ route('catalog.index', $product->category ? ['category' => $product->category->slug] : []) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-sambal hover:text-sambal-dark">
                        <span>Lihat semua</span>
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </div>

                <ul class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3 lg:gap-8">
                    @foreach ($relatedProducts as $related)
                        @php
                            $relImage = $related->primaryImage ?? $related->images->first();
                            $relImageUrl = $related->resolvePrimaryImageUrl();
                        @endphp
                        <li>
                            <x-public.product-card
                                :product-id="$related->id"
                                :name="$related->name"
                                :category-name="$related->category?->name"
                                :description="\Illuminate\Support\Str::limit(strip_tags($related->description), 90)"
                                :price-formatted="'Rp ' . number_format($related->price, 0, ',', '.')"
                                availability-label="Tersedia"
                                :image-url="$relImageUrl"
                                :image-alt="$relImage?->alt_text ?? $related->name"
                                :detail-url="route('products.show', $related->slug)"
                                :is-featured="(bool) $related->is_featured"
                            />
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif
@endsection
