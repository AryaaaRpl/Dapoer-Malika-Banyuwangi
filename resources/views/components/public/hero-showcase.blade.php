@props([
    'products' => [],
    'businessName' => 'Dapoer Malika Banyuwangi',
])

@php
    $count = count($products);
@endphp

<section
    aria-labelledby="hero-heading"
    class="border-b border-garis bg-kertas text-tinta"
    @if ($count > 0) data-hero-showcase @endif
    data-parallax-scene
>
    <div class="mx-auto max-w-7xl px-5 py-8 sm:px-8 sm:py-12 lg:py-14">
        @if ($count === 0)
            {{-- Graceful empty state: no featured products to show yet. --}}
            <div class="grid grid-cols-1 gap-8 rounded-2xl border border-garis bg-kartu p-6 sm:p-10 lg:grid-cols-12 lg:items-center lg:p-14">
                <div class="lg:col-span-8">
                    <h1 id="hero-heading" class="font-display text-[clamp(2.25rem,5.8vw,4.35rem)] font-extrabold leading-[1.02] tracking-[-0.03em] text-tinta text-balance">
                        <span class="sr-only">{{ $businessName }}: </span>Lihat menu, cek stok, pesan lewat WhatsApp.
                    </h1>
                    <p class="mt-5 max-w-xl text-base leading-relaxed text-lumut sm:text-lg">
                        Katalog {{ $businessName }}. Harga dan ketersediaan dikelola langsung oleh pengelola.
                    </p>
                    <p class="mt-4 inline-flex items-center gap-2 rounded-full border border-garis bg-kertas px-3.5 py-1.5 text-xs font-semibold text-daun">
                        <x-icon name="sparkles" class="h-3.5 w-3.5 text-sambal" />
                        <span>Katalog &middot; Kuliner Banyuwangi</span>
                    </p>
                </div>

                <div class="flex flex-col gap-3 lg:col-span-4 lg:justify-self-end">
                    <a href="{{ route('catalog.index') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-sambal px-7 text-base font-semibold text-white transition-colors hover:bg-sambal-dark">
                        <x-icon name="book-open" class="h-4 w-4" />
                        <span>Lihat katalog</span>
                    </a>
                    <a href="#cara-pesan" class="inline-flex min-h-12 items-center justify-center rounded-xl border border-tinta bg-kartu px-7 text-base font-semibold text-tinta transition-colors hover:bg-tinta hover:text-kartu">
                        Cara pesan
                    </a>
                </div>
            </div>
        @else
            <h1 id="hero-heading" class="sr-only">{{ $businessName }}: menu pilihan dan pemesanan lewat WhatsApp</h1>

            <div data-hero-stage>
                @foreach ($products as $product)
                    @php
                        $nextProduct = $products[($loop->index + 1) % $count] ?? $product;
                    @endphp
                    <article
                        id="hero-slide-{{ $loop->index }}"
                        data-hero-slide
                        data-product-name="{{ $product['name'] }}"
                        aria-label="Menu {{ $loop->iteration }} dari {{ $count }}"
                        @unless ($loop->first) hidden @endunless
                        class="grid grid-cols-1 items-center gap-8 lg:grid-cols-12 lg:gap-12"
                    >
                        {{-- Left Column: Product Title, Price Ledger & Actions --}}
                        <div class="flex flex-col lg:col-span-6">
                            <h2 class="overflow-hidden pb-1 font-display text-[clamp(2.25rem,5.2vw,4.15rem)] font-extrabold leading-[1.03] tracking-[-0.03em] text-tinta text-balance break-words">
                                <span class="hero-name block">{{ $product['name'] }}</span>
                            </h2>

                            <div class="hero-rise mt-3 flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-daun px-3 py-1 text-xs font-semibold text-kertas">
                                    <span class="h-1.5 w-1.5 rounded-full bg-kunyit" aria-hidden="true"></span>
                                    <span>{{ $product['availability_label'] }}</span>
                                </span>
                                @if (! empty($product['category_name']))
                                    <span class="inline-flex items-center rounded-full border border-garis bg-daun-soft px-3 py-1 text-xs font-semibold text-tinta">
                                        {{ $product['category_name'] }}
                                    </span>
                                @endif
                                <span class="inline-flex items-center gap-1.5 px-1 text-xs font-semibold text-lumut">
                                    <x-icon name="sparkles" class="h-3.5 w-3.5 text-sambal" />
                                    <span>Katalog &middot; Kuliner Banyuwangi</span>
                                </span>
                            </div>

                            @if (! empty($product['description']))
                                <p class="hero-rise mt-5 max-w-xl text-base leading-relaxed text-lumut sm:text-lg">{{ $product['description'] }}</p>
                            @endif

                            {{-- Besek Price Seal Row --}}
                            <div class="hero-rise mt-6 flex flex-wrap items-center justify-between gap-4 border-y border-garis py-4">
                                <div>
                                    <span class="block text-xs font-semibold uppercase tracking-[0.08em] text-lumut">Harga menu</span>
                                    <p class="mt-0.5 font-display text-3xl font-extrabold tracking-[-0.02em] tabular-nums text-tinta sm:text-4xl">
                                        {{ $product['price_formatted'] }}
                                    </p>
                                </div>
                                <span class="inline-flex items-center gap-2 rounded-xl border border-daun/25 bg-daun-soft px-3.5 py-2 text-xs font-bold text-daun">
                                    <x-icon name="shield-check" class="h-4 w-4 text-daun" />
                                    <span>Harga Resmi Pengelola</span>
                                </span>
                            </div>

                            <div class="hero-rise mt-6 flex flex-col gap-3 sm:flex-row sm:items-center">
                                @if (! empty($product['inquiry_url']))
                                    <a
                                        href="{{ $product['inquiry_url'] }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-sambal px-6 text-base font-semibold text-white transition-colors hover:bg-sambal-dark"
                                    >
                                        <x-icon name="message-circle" class="h-5 w-5" />
                                        <span>Tanya &amp; pesan via WhatsApp</span>
                                        <span class="sr-only"> untuk {{ $product['name'] }} (tab baru)</span>
                                    </a>
                                    <a href="{{ route('catalog.index') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl border border-tinta bg-kartu px-6 text-base font-semibold text-tinta transition-colors hover:bg-tinta hover:text-kartu">
                                        <x-icon name="book-open" class="h-4 w-4" />
                                        <span>Jelajahi katalog</span>
                                    </a>
                                @else
                                    <a href="{{ $product['detail_url'] }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-sambal px-6 text-base font-semibold text-white transition-colors hover:bg-sambal-dark">
                                        <x-icon name="utensils-crossed" class="h-4 w-4" />
                                        <span>Lihat detail menu</span>
                                        <span class="sr-only"> {{ $product['name'] }}</span>
                                    </a>
                                    <a href="{{ route('catalog.index') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl border border-tinta bg-kartu px-6 text-base font-semibold text-tinta transition-colors hover:bg-tinta hover:text-kartu">
                                        <x-icon name="book-open" class="h-4 w-4" />
                                        <span>Jelajahi katalog</span>
                                    </a>
                                @endif
                            </div>
                        </div>

                        {{-- Right Column: Precision Besek Compartment Photo & Info Strip --}}
                        <div class="lg:col-span-6" data-parallax="0.06">
                            <div class="rounded-2xl border border-garis bg-kartu p-3 sm:p-4">
                                <div class="hero-photo aspect-[5/4] w-full overflow-hidden rounded-xl bg-daun-soft">
                                    @if (! empty($product['image_url']))
                                        <img
                                            src="{{ $product['image_url'] }}"
                                            alt="{{ $product['image_alt'] }}"
                                            width="{{ $product['image_width'] }}"
                                            height="{{ $product['image_height'] }}"
                                            @if ($loop->first) loading="eager" fetchpriority="high" decoding="sync" @else loading="lazy" decoding="async" @endif
                                            class="h-full w-full object-cover"
                                        >
                                    @else
                                        <div class="grid h-full w-full place-items-center px-8 text-center text-sm font-medium text-lumut">
                                            Foto belum tersedia
                                        </div>
                                    @endif
                                </div>

                                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-12">
                                    <div @class([
                                        'rounded-xl bg-daun px-4 py-3 text-kertas',
                                        'sm:col-span-7' => $count > 1 && ! empty($nextProduct['image_url']),
                                        'sm:col-span-12' => $count <= 1 || empty($nextProduct['image_url']),
                                    ])>
                                        <p class="font-display text-sm font-bold text-kunyit">Konfirmasi langsung via WhatsApp</p>
                                        <p class="mt-0.5 text-xs leading-relaxed text-kertas/85">
                                            Tanpa biaya tersembunyi &middot; Stok real-time
                                        </p>
                                    </div>

                                    @if ($count > 1 && ! empty($nextProduct['image_url']))
                                        <div class="flex items-center gap-3 rounded-xl border border-garis bg-kertas p-2.5 sm:col-span-5">
                                            <div class="h-12 w-12 shrink-0 overflow-hidden rounded-lg bg-daun-soft">
                                                <img
                                                    src="{{ $nextProduct['image_url'] }}"
                                                    alt=""
                                                    width="96"
                                                    height="96"
                                                    loading="lazy"
                                                    decoding="async"
                                                    class="h-full w-full object-cover"
                                                >
                                            </div>
                                            <div class="min-w-0">
                                                <span class="block text-[11px] font-semibold uppercase tracking-[0.06em] text-lumut">Menu berikutnya</span>
                                                <span class="block truncate font-display text-sm font-bold text-tinta">{{ $nextProduct['name'] }}</span>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($count > 1)
                <div class="mt-8 border-t border-garis pt-5">
                    <ul
                        data-hero-track
                        role="list"
                        aria-label="Pilih menu unggulan"
                        class="flex snap-x items-center gap-2.5 overflow-x-auto pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden sm:flex-wrap sm:overflow-visible"
                    >
                        @foreach ($products as $tabProduct)
                            <li class="shrink-0 snap-start">
                                <button
                                    type="button"
                                    data-hero-thumb
                                    data-slide-index="{{ $loop->index }}"
                                    aria-controls="hero-slide-{{ $loop->index }}"
                                    aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                                    aria-label="Tampilkan {{ $tabProduct['name'] }}"
                                    class="group inline-flex min-h-11 cursor-pointer items-center gap-2.5 rounded-xl border border-garis bg-kartu px-4 py-2 text-xs font-semibold text-tinta transition-colors hover:border-tinta aria-pressed:border-daun aria-pressed:bg-daun aria-pressed:text-kertas"
                                >
                                    <span class="font-display font-bold tabular-nums text-sambal group-aria-pressed:text-kunyit">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                    <span class="max-w-[10rem] truncate">{{ $tabProduct['name'] }}</span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <p class="sr-only" role="status" data-hero-live></p>
        @endif
    </div>
</section>
