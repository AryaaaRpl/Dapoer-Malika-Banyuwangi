@props([
    'products' => [],
    'businessName' => 'Dapoer Malika Banyuwangi',
])

@php
    $count = count($products);
@endphp

<section
    aria-labelledby="hero-heading"
    class="on-dark relative isolate -mt-[76px] overflow-hidden bg-daun pt-[98px] text-kertas sm:-mt-[106px] sm:pt-[134px]"
    @if ($count > 0) data-hero-showcase @endif
    data-parallax-scene
>
    {{-- Mobile-clean radial backdrop glow (no harsh circle seams on narrow screens) --}}
    <div
        aria-hidden="true"
        class="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(ellipse_80%_55%_at_50%_18%,rgba(11,36,24,0.75),transparent_70%),radial-gradient(circle_at_85%_82%,rgba(242,183,5,0.07),transparent_55%)] lg:hidden"
    ></div>

    {{-- Desktop Parallax Layer 0: Ghost watermark typography + concentric pandan rings --}}
    <p
        aria-hidden="true"
        data-parallax="0.14"
        class="pointer-events-none absolute -left-5 bottom-4 -z-10 hidden select-none font-display text-[clamp(6.5rem,16vw,13.5rem)] font-extrabold leading-none tracking-[-0.04em] text-kertas/[0.04] will-change-transform lg:block"
    >
        BANYUWANGI
    </p>

    <div
        aria-hidden="true"
        data-parallax="0.1"
        class="pointer-events-none absolute right-0 top-8 -z-10 hidden h-[780px] w-[780px] rounded-full border border-kertas/10 will-change-transform lg:block"
    ></div>
    <div
        aria-hidden="true"
        data-parallax="0.16"
        class="pointer-events-none absolute right-20 top-28 -z-10 hidden h-[620px] w-[620px] rounded-full border-2 border-kunyit/20 bg-[#0b2418]/55 will-change-transform lg:block"
    ></div>

    <div class="mx-auto max-w-7xl px-5 pb-16 pt-6 sm:px-8 sm:pb-20 lg:pb-24 lg:pt-8">
        @if ($count === 0)
            {{-- Graceful empty state: no featured products to show yet. --}}
            <div class="max-w-3xl py-10 sm:py-16 lg:py-24">
                <span class="inline-flex items-center rounded-full border border-kertas/20 bg-kertas/10 px-3.5 py-1.5 text-xs font-semibold text-kertas">
                    Katalog &middot; Kuliner Banyuwangi
                </span>
                <h1 id="hero-heading" class="mt-6 font-display text-[clamp(2.6rem,7vw,5rem)] font-extrabold leading-[0.98] tracking-[-0.04em] text-balance">
                    <span class="sr-only">{{ $businessName }}: </span>Lihat menu, cek stok, pesan lewat WhatsApp.
                </h1>
                <p class="mt-6 max-w-lg text-lg leading-relaxed text-kertas/80">
                    Katalog {{ $businessName }}. Harga dan ketersediaan dikelola langsung oleh pengelola.
                </p>
                <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('catalog.index') }}" class="inline-flex min-h-12 items-center justify-center rounded-xl border border-white/15 bg-[rgba(215,38,30,0.78)] px-7 text-base font-semibold text-white backdrop-blur-sm transition-colors hover:bg-sambal">
                        Lihat katalog
                    </a>
                    <a href="#cara-pesan" class="inline-flex min-h-12 items-center justify-center rounded-xl border border-kertas/40 px-7 text-base font-semibold text-kertas transition-colors hover:border-kertas hover:bg-kertas/10">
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
                        class="grid grid-cols-1 items-center gap-12 lg:min-h-[38rem] lg:grid-cols-12 lg:gap-8"
                    >
                        {{-- Left Editorial Column --}}
                        <div class="relative z-10 lg:col-span-6">
                            <span class="inline-flex items-center gap-2 rounded-full border border-kertas/20 bg-kertas/10 px-3.5 py-1.5 text-xs font-semibold tracking-wide text-kertas">
                                <x-icon name="sparkles" class="h-3.5 w-3.5 text-kunyit" />
                                <span>Katalog &middot; Kuliner Banyuwangi</span>
                            </span>

                            <h2 class="mt-5 overflow-hidden pb-[0.08em] font-display text-[clamp(2.35rem,8vw,4.75rem)] font-extrabold leading-[0.98] tracking-[-0.04em] text-balance break-words sm:mt-6">
                                <span class="hero-name block">{{ $product['name'] }}</span>
                            </h2>

                            @if (! empty($product['description']))
                                <p class="hero-rise mt-5 max-w-lg text-base leading-relaxed text-kertas/80 sm:text-lg">{{ $product['description'] }}</p>
                            @endif

                            <div class="hero-rise mt-7 flex flex-wrap items-center gap-x-6 gap-y-3">
                                <p class="font-display text-4xl font-extrabold tracking-[-0.03em] sm:text-5xl">{{ $product['price_formatted'] }}</p>
                                <span class="inline-flex items-center gap-2 rounded-full bg-kertas/12 px-4 py-2 text-xs font-semibold text-kertas sm:text-sm">
                                    @if (! empty($product['category_name']))
                                        <span>{{ $product['category_name'] }} &middot;</span>
                                    @endif
                                    <span>{{ $product['availability_label'] }}</span>
                                </span>
                            </div>

                            <div class="hero-rise mt-8 flex flex-col gap-3 sm:flex-row">
                                @if (! empty($product['inquiry_url']))
                                    <a
                                        href="{{ $product['inquiry_url'] }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex min-h-13 items-center justify-center gap-2 rounded-xl border border-white/15 bg-[rgba(215,38,30,0.78)] px-7 text-base font-semibold text-white shadow-[0_14px_32px_-8px_rgba(18,53,36,0.35)] backdrop-blur-sm transition-colors hover:bg-sambal"
                                    >
                                        <x-icon name="message-circle" class="h-5 w-5" />
                                        <span>Tanya &amp; pesan via WhatsApp</span>
                                        <span class="sr-only"> untuk {{ $product['name'] }} (tab baru)</span>
                                    </a>
                                    <a href="{{ route('catalog.index') }}" class="inline-flex min-h-13 items-center justify-center gap-2 rounded-xl border border-kertas/40 px-7 text-base font-semibold text-kertas transition-colors hover:border-kertas hover:bg-kertas/10">
                                        <x-icon name="book-open" class="h-4 w-4" />
                                        <span>Jelajahi katalog</span>
                                    </a>
                                @else
                                    <a href="{{ $product['detail_url'] }}" class="inline-flex min-h-13 items-center justify-center gap-2 rounded-xl border border-white/15 bg-[rgba(215,38,30,0.78)] px-7 text-base font-semibold text-white shadow-[0_14px_32px_-8px_rgba(18,53,36,0.35)] backdrop-blur-sm transition-colors hover:bg-sambal">
                                        <x-icon name="utensils-crossed" class="h-4 w-4" />
                                        <span>Lihat detail menu</span>
                                        <span class="sr-only"> {{ $product['name'] }}</span>
                                    </a>
                                    <a href="{{ route('catalog.index') }}" class="inline-flex min-h-13 items-center justify-center gap-2 rounded-xl border border-kertas/40 px-7 text-base font-semibold text-kertas transition-colors hover:border-kertas hover:bg-kertas/10">
                                        <x-icon name="book-open" class="h-4 w-4" />
                                        <span>Jelajahi katalog</span>
                                    </a>
                                @endif
                            </div>
                        </div>

                        {{-- Right Column: Masked Arch Photo + Parallax Floating Layers --}}
                        <div class="relative mx-auto w-full max-w-[420px] lg:col-span-6 lg:ml-auto lg:mr-0 lg:max-w-[520px]">
                            {{-- Tight Arch Photo + Offset Outline Wrapper so outline NEVER drifts below photo --}}
                            <div class="relative" data-parallax="0.24">
                                {{-- Offset Kunyit Arch Outline --}}
                                <div
                                    aria-hidden="true"
                                    class="pointer-events-none absolute -bottom-2.5 -right-2.5 left-2.5 top-2.5 rounded-b-[28px] rounded-t-[220px] border-2 border-kunyit/55 sm:-bottom-3 sm:-right-3 sm:left-4 sm:top-4 sm:rounded-b-[32px] sm:rounded-t-[244px]"
                                ></div>

                                {{-- Parallax Layer 2: Arch-Masked Food Photography --}}
                                <div
                                    class="hero-photo relative aspect-[4/5] w-full overflow-hidden rounded-b-[28px] rounded-t-[220px] bg-kertas/10 shadow-[0_24px_60px_-20px_rgba(0,0,0,0.45)] sm:rounded-b-[32px] sm:rounded-t-[244px]"
                                >
                                    @if (! empty($product['image_url']))
                                        <img
                                            src="{{ $product['image_url'] }}"
                                            alt="{{ $product['image_alt'] }}"
                                            width="{{ $product['image_width'] }}"
                                            height="{{ $product['image_height'] }}"
                                            @if ($loop->first) loading="eager" fetchpriority="high" decoding="sync" @else loading="lazy" decoding="async" @endif
                                            class="h-full w-full scale-[1.05] object-cover"
                                        >
                                        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-44 bg-gradient-to-b from-transparent to-[#0b2418]/80" aria-hidden="true"></div>
                                    @else
                                        <div class="grid h-full w-full place-items-center px-8 text-center text-sm font-medium text-kertas/70">
                                            Foto belum tersedia
                                        </div>
                                    @endif
                                </div>
                            </div>

                            {{-- Parallax Layer 3A: Floating Circular Masked Dish (Top-Right) --}}
                            @if (! empty($nextProduct['image_url']))
                                <div
                                    aria-hidden="true"
                                    data-parallax="-0.2"
                                    class="pointer-events-none absolute right-0 top-2 h-22 w-22 overflow-hidden rounded-full ring-[3px] ring-kertas/95 shadow-[0_18px_36px_rgba(0,0,0,0.35)] will-change-transform sm:-right-3 sm:top-6 sm:h-32 sm:w-32 sm:ring-4 lg:-right-6 lg:h-40 lg:w-40"
                                >
                                    <img
                                        src="{{ $nextProduct['image_url'] }}"
                                        alt=""
                                        width="168"
                                        height="168"
                                        loading="lazy"
                                        fetchpriority="low"
                                        decoding="async"
                                        class="h-full w-full object-cover"
                                    >
                                </div>
                            @endif

                            {{-- Parallax Layer 3B: Dark Glassmorphic Info Card (Bottom-Left) --}}
                            <div
                                data-parallax="-0.14"
                                class="relative mx-auto -mt-12 w-[90%] max-w-[300px] rounded-[20px] border border-garis/75 bg-[rgba(11,28,19,0.82)] px-4 py-3.5 shadow-[0_14px_24px_rgba(18,53,36,0.36)] backdrop-blur-md will-change-transform sm:absolute sm:-left-10 sm:bottom-8 sm:mx-0 sm:mt-0 sm:w-auto sm:max-w-[290px] sm:px-5 sm:py-4"
                            >
                                <div class="flex items-center gap-2">
                                    <x-icon name="shield-check" class="h-4 w-4 text-[#0bcb6d]" />
                                    <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-[#0bcb6d]">
                                        Harga Resmi Pengelola
                                    </p>
                                </div>
                                <p class="mt-1.5 font-display text-base font-bold text-[#effbf5]">
                                    Konfirmasi langsung via WhatsApp
                                </p>
                                <p class="mt-1 text-xs text-[#dee8e2]">
                                    Tanpa biaya tersembunyi &middot; Stok real-time
                                </p>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($count > 1)
                <div class="mt-8 border-t border-kertas/15 pt-5 lg:mt-6">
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
                                    class="inline-flex min-h-10 cursor-pointer items-center gap-2 rounded-full border border-kertas/20 bg-kertas/[0.04] px-3.5 py-2 text-xs font-semibold text-kertas/75 transition-all hover:border-kertas/50 hover:text-kertas aria-pressed:border-kunyit/90 aria-pressed:bg-kertas/15 aria-pressed:text-kertas"
                                >
                                    <span class="font-display font-bold text-kunyit">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                    <span class="max-w-[9rem] truncate">{{ $tabProduct['name'] }}</span>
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
