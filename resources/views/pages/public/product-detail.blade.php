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

    <section class="bg-kertas py-8 sm:py-12">
        <div class="mx-auto max-w-7xl px-5 sm:px-8">
            <nav aria-label="Breadcrumb" class="mb-6 text-sm text-lumut">
                <ol class="flex flex-wrap items-center gap-2">
                    <li><a href="{{ route('home') }}" class="hover:text-tinta hover:underline">Beranda</a></li>
                    <li aria-hidden="true">/</li>
                    <li><a href="{{ route('catalog.index') }}" class="hover:text-tinta hover:underline">Katalog</a></li>
                    @if ($product->category)
                        <li aria-hidden="true">/</li>
                        <li>
                            <a href="{{ route('catalog.index', ['category' => $product->category->slug]) }}" class="hover:text-tinta hover:underline">
                                {{ $product->category->name }}
                            </a>
                        </li>
                    @endif
                    <li aria-hidden="true">/</li>
                    <li class="font-semibold text-tinta" aria-current="page">{{ $product->name }}</li>
                </ol>
            </nav>

            @if (session('cart_status'))
                <div role="status" class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-daun/30 bg-daun-soft px-4 py-3 text-sm font-medium text-daun">
                    <span>{{ session('cart_status') }}</span>
                    <a href="{{ route('cart.index') }}" class="font-semibold underline underline-offset-4 hover:text-tinta">Buka keranjang</a>
                </div>
            @endif

            @if (session('cart_error'))
                <div role="alert" class="mb-6 rounded-xl border border-sambal/40 bg-sambal/10 px-4 py-3 text-sm font-medium text-sambal-dark">
                    {{ session('cart_error') }}
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="mb-6 rounded-xl border border-sambal/40 bg-sambal/10 px-4 py-3 text-sm font-medium text-sambal-dark">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:gap-12">
                {{-- Image Gallery --}}
                <div class="lg:col-span-6">
                    <div class="rounded-2xl border border-garis bg-kartu p-2.5 sm:p-3">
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
                                Foto menu belum tersedia
                            </div>
                        @endif
                        </div>
                    </div>

                    @if (count($images) > 1)
                        <div class="mt-4 grid grid-cols-4 gap-3 sm:grid-cols-5" role="list" aria-label="Galeri foto produk">
                            @foreach ($images as $index => $image)
                                <button
                                    type="button"
                                    data-gallery-thumb
                                    data-image-src="{{ $image['url'] }}"
                                    data-image-alt="{{ $image['alt'] }}"
                                    aria-pressed="{{ $index === 0 ? 'true' : 'false' }}"
                                    aria-label="Lihat foto {{ $index + 1 }} untuk {{ $product->name }}"
                                    class="aspect-4/3 overflow-hidden rounded-lg border-2 {{ $index === 0 ? 'border-sambal' : 'border-garis' }} bg-daun-soft transition-colors hover:border-tinta"
                                >
                                    <img src="{{ $image['url'] }}" alt="{{ $image['alt'] }}" loading="lazy" class="h-full w-full object-cover">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Product Info & Actions --}}
                <div class="lg:col-span-6">
                    <div class="flex flex-wrap items-center gap-3">
                        @if ($product->category)
                            <span class="rounded-full bg-daun-soft px-3 py-1 text-xs font-semibold uppercase tracking-wide text-daun">
                                {{ $product->category->name }}
                            </span>
                        @endif
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-daun-soft px-3 py-1 text-xs font-semibold text-daun">
                            <span class="h-1.5 w-1.5 rounded-full bg-daun" aria-hidden="true"></span>
                            Tersedia
                        </span>
                    </div>

                    <h1 class="mt-4 font-display text-3xl font-extrabold leading-[1.08] tracking-[-0.03em] text-tinta sm:text-5xl">
                        {{ $product->name }}
                    </h1>

                    <p class="mt-4 font-display text-3xl font-extrabold tracking-[-0.02em] tabular-nums text-daun">
                        Rp {{ number_format($product->price, 0, ',', '.') }}
                    </p>

                    <div class="mt-6 border-t border-garis pt-6 text-base leading-relaxed text-lumut">
                        {!! nl2br(e($product->description)) !!}
                    </div>

                    <form method="POST" action="{{ route('cart.items.store') }}" class="mt-8 rounded-2xl border border-garis bg-kartu p-5">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">

                        <div class="flex flex-col gap-4 sm:flex-row sm:items-end">
                            <div class="w-full sm:w-32">
                                <label for="quantity" class="block text-sm font-semibold text-tinta">Jumlah</label>
                                <input
                                    id="quantity"
                                    type="number"
                                    name="quantity"
                                    value="{{ old('quantity', 1) }}"
                                    min="1"
                                    required
                                    class="mt-1.5 min-h-11 w-full rounded-lg border border-garis bg-kertas px-3 text-base font-semibold text-tinta focus:border-daun focus:outline-none"
                                >
                            </div>

                            <button type="submit" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-xl bg-sambal px-6 text-sm font-semibold text-white transition-colors hover:bg-sambal-dark">
                                + Tambah ke keranjang
                            </button>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-garis pt-4 text-sm">
                            <a href="{{ route('cart.index') }}" class="font-semibold text-tinta underline underline-offset-4 hover:text-sambal">
                                Buka keranjang & checkout
                            </a>

                            @if ($inquiryUrl !== null)
                                <a href="{{ $inquiryUrl }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-daun underline underline-offset-4 hover:text-tinta">
                                    Tanya menu via WhatsApp
                                </a>
                            @elseif (! $whatsappConfigured)
                                <span class="text-xs text-lumut">WhatsApp resmi belum dikonfigurasi</span>
                            @endif
                        </div>
                    </form>
                </div>
            </div>

            @if ($relatedProducts->isNotEmpty())
                <div class="mt-16 border-t border-garis pt-12">
                    <h2 class="font-display text-2xl font-extrabold tracking-[-0.025em] text-tinta sm:text-3xl">
                        Menu lainnya di {{ $product->category?->name ?? 'katalog' }}
                    </h2>
                    <ul class="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($relatedProducts as $related)
                            @php
                                $relImage = $related->primaryImage ?? $related->images->first();
                                $relImageUrl = $related->resolvePrimaryImageUrl();
                            @endphp
                            <li>
                                <article class="flex h-full flex-col rounded-2xl border border-garis bg-kartu p-4 transition-colors hover:border-tinta/45">
                                    <a href="{{ route('products.show', $related->slug) }}" class="block aspect-4/3 overflow-hidden rounded-xl bg-daun-soft">
                                        @if ($relImageUrl !== null)
                                            <img src="{{ $relImageUrl }}" alt="{{ $relImage?->alt_text ?? $related->name }}" loading="lazy" class="h-full w-full object-cover">
                                        @endif
                                    </a>
                                    <h3 class="mt-3 font-display text-lg font-bold text-tinta">
                                        <a href="{{ route('products.show', $related->slug) }}" class="hover:text-sambal">{{ $related->name }}</a>
                                    </h3>
                                    <p class="mt-2 font-display text-lg font-bold tabular-nums text-daun">
                                        Rp {{ number_format($related->price, 0, ',', '.') }}
                                    </p>
                                </article>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </section>
@endsection
