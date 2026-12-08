@php
    $businessName = $businessName ?? 'Dapoer Malika Banyuwangi';
    $featuredProducts = $featuredProducts ?? [];
    $featuredCategories = $featuredCategories ?? [];
    $whatsappContactUrl = $whatsappContactUrl ?? null;
    $title = $businessName . ' — Etalase Produk & Pemesanan WhatsApp';
    $description = 'Website resmi ' . $businessName . '. Temukan informasi produk resmi dan pemesanan praktis langsung melalui WhatsApp.';
    $canonical = route('home');
    $schemaData = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => $businessName,
        'url' => url('/'),
    ];
@endphp

@extends('layouts.public')

@section('content')
    @push('head')
        <x-public.json-ld :data="$schemaData" />
        @if (! empty($featuredProducts[0]['image_url']))
            <link rel="preload" as="image" href="{{ $featuredProducts[0]['image_url'] }}" fetchpriority="high">
        @endif
    @endpush

    {{-- 1. HERO: masked arch & multi-layer parallax showcase --}}
    <x-public.hero-showcase :products="$featuredProducts" :business-name="$businessName" />

    {{-- 2. PERKENALAN BRAND (Asymmetric Bento Split) --}}
    <section id="tentang" aria-labelledby="tentang-heading" class="bg-kertas py-14 sm:py-24 lg:py-28">
        <div class="mx-auto grid max-w-7xl grid-cols-1 items-center gap-8 px-5 sm:gap-10 sm:px-8 lg:grid-cols-12 lg:gap-16">
            <div class="lg:col-span-5">
                <div class="aspect-[8/7] w-full overflow-hidden rounded-b-[24px] rounded-tl-[110px] rounded-tr-[24px] bg-daun-soft shadow-[0_18px_40px_-24px_rgba(18,53,36,0.28)] sm:rounded-b-[28px] sm:rounded-tl-[220px] sm:rounded-tr-[28px]">
                    <img
                        src="{{ asset('images/tentang-banyuwangi.png') }}"
                        alt="Hidangan kuliner tradisional {{ $businessName }}"
                        width="480"
                        height="420"
                        loading="lazy"
                        decoding="async"
                        class="h-full w-full object-cover"
                    >
                </div>
            </div>

            <div class="space-y-5 lg:col-span-7">
                <p class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.14em] text-daun">
                    <x-icon name="chef-hat" class="h-4 w-4 text-daun" />
                    <span>Tentang Dapoer Malika</span>
                </p>
                <h2 id="tentang-heading" class="font-display text-3xl font-extrabold leading-[1.06] tracking-[-0.03em] text-tinta text-balance sm:text-5xl">
                    Dapur dari Banyuwangi, dengan etalase yang jelas sebelum Anda memesan.
                </h2>
                <p class="max-w-2xl text-base leading-relaxed text-lumut sm:text-[17px]">
                    Website ini adalah Katalog {{ $businessName }}. Anda dapat melihat daftar menu, deskripsi, harga, dan status ketersediaan secara terbuka sebelum menghubungi kami.
                </p>
                <p class="max-w-2xl text-base leading-relaxed text-lumut sm:text-[17px]">
                    Konfirmasi pesanan dan kesepakatan pembayaran dilakukan langsung bersama pengelola melalui saluran WhatsApp resmi.
                </p>
            </div>
        </div>
    </section>

    {{-- 3. KATEGORI: Editorial Overlay Cards --}}
    @if (count($featuredCategories) > 0)
        <section id="kategori" aria-labelledby="kategori-heading" class="bg-daun-soft py-16 sm:py-24 lg:py-28">
            <div class="mx-auto max-w-7xl px-5 sm:px-8">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <h2 id="kategori-heading" class="font-display text-4xl font-extrabold leading-[1] tracking-[-0.035em] text-tinta sm:text-5xl">
                        Pilih dari kategori
                    </h2>
                    <a href="{{ route('catalog.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-daun transition-colors hover:text-sambal">
                        <span>Lihat semua kategori</span>
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </div>

                <ul class="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-2 md:grid-cols-12 lg:mt-12">
                    @foreach ($featuredCategories as $category)
                        @php
                            $colSpan = ($loop->first && count($featuredCategories) >= 3) ? 'md:col-span-6 lg:col-span-5' : 'md:col-span-6 lg:col-span-3';
                            if (count($featuredCategories) === 1) {
                                $colSpan = 'md:col-span-12';
                            } elseif (count($featuredCategories) === 2) {
                                $colSpan = 'md:col-span-6';
                            } elseif (count($featuredCategories) === 3) {
                                $colSpan = $loop->first ? 'md:col-span-12 lg:col-span-5' : 'md:col-span-6 lg:col-span-3.5';
                            }
                        @endphp
                        <li class="{{ count($featuredCategories) === 3 ? ($loop->first ? 'md:col-span-12 lg:col-span-6' : 'md:col-span-6 lg:col-span-3') : $colSpan }}">
                            <a href="{{ $category['url'] }}" class="group relative block h-72 overflow-hidden rounded-[28px] bg-daun/15 shadow-[0_14px_30px_-18px_rgba(18,53,36,0.28)] sm:h-80">
                                @if (! empty($category['image_url']))
                                    <img
                                        src="{{ $category['image_url'] }}"
                                        alt="{{ $category['image_alt'] }}"
                                        width="{{ $category['image_width'] }}"
                                        height="{{ $category['image_height'] }}"
                                        loading="lazy"
                                        decoding="async"
                                        class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.04] motion-reduce:transition-none motion-reduce:group-hover:scale-100"
                                    >
                                @else
                                    <span class="grid h-full w-full place-items-center bg-daun/20 px-4 text-center text-sm font-medium text-lumut">Foto belum tersedia</span>
                                @endif
                                <span class="pointer-events-none absolute inset-x-0 bottom-0 h-44 bg-gradient-to-b from-transparent to-tinta/85" aria-hidden="true"></span>
                                <span class="absolute inset-x-6 bottom-6 flex flex-col gap-1">
                                    <span class="font-display text-2xl font-bold tracking-[-0.02em] text-white transition-colors group-hover:text-kunyit">{{ $category['name'] }}</span>
                                    <span class="text-sm font-medium text-kunyit">{{ $category['count'] }} menu</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- 4. PRATINJAU KATALOG --}}
    <x-public.featured-products :products="$featuredProducts" />

    {{-- 5. KENAPA DAPOER MALIKA: Dark-Glass Bento Cards --}}
    <section id="keunggulan" aria-labelledby="keunggulan-heading" class="on-dark bg-daun py-16 text-kertas sm:py-24 lg:py-28">
        <div class="mx-auto max-w-7xl px-5 sm:px-8">
            <h2 id="keunggulan-heading" class="max-w-2xl font-display text-4xl font-extrabold leading-[1] tracking-[-0.035em] sm:text-5xl">
                Kenapa memesan di sini
            </h2>

            <dl class="mt-12 grid grid-cols-1 gap-6 md:grid-cols-3 lg:mt-14">
                <div class="rounded-3xl border border-kertas/15 bg-kertas/[0.06] p-7">
                    <div class="flex items-center justify-between">
                        <span class="font-display text-base font-extrabold text-kunyit" aria-hidden="true">01</span>
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-2xl bg-kertas/10 text-kunyit"><x-icon name="badge-check" class="h-5 w-5" /></span>
                    </div>
                    <dt class="mt-4 font-display text-2xl font-bold tracking-[-0.02em]">Harga resmi</dt>
                    <dd class="mt-3 text-[15px] leading-relaxed text-kertas/80">
                        Harga yang tampil diambil langsung dari data pengelola, bukan angka perkiraan.
                    </dd>
                </div>
                <div class="rounded-3xl border border-kertas/15 bg-kertas/[0.06] p-7">
                    <div class="flex items-center justify-between">
                        <span class="font-display text-base font-extrabold text-kunyit" aria-hidden="true">02</span>
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-2xl bg-kertas/10 text-kunyit"><x-icon name="check-circle-2" class="h-5 w-5" /></span>
                    </div>
                    <dt class="mt-4 font-display text-2xl font-bold tracking-[-0.02em]">Hanya menu yang tersedia</dt>
                    <dd class="mt-3 text-[15px] leading-relaxed text-kertas/80">
                        Menu yang belum dipublikasikan atau sedang tidak tersedia tidak ditampilkan di etalase.
                    </dd>
                </div>
                <div class="rounded-3xl border border-kertas/15 bg-kertas/[0.06] p-7">
                    <div class="flex items-center justify-between">
                        <span class="font-display text-base font-extrabold text-kunyit" aria-hidden="true">03</span>
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-2xl bg-kertas/10 text-kunyit"><x-icon name="message-circle" class="h-5 w-5" /></span>
                    </div>
                    <dt class="mt-4 font-display text-2xl font-bold tracking-[-0.02em]">Bicara langsung dengan pengelola</dt>
                    <dd class="mt-3 text-[15px] leading-relaxed text-kertas/80">
                        Tidak ada pembayaran otomatis di website. Detail pesanan disepakati lewat WhatsApp resmi.
                    </dd>
                </div>
            </dl>
        </div>
    </section>

    {{-- 6. CARA PESAN: White Step Cards --}}
    <section id="cara-pesan" aria-labelledby="cara-pesan-heading" class="bg-daun-soft py-16 sm:py-24 lg:py-28">
        <div class="mx-auto max-w-7xl px-5 sm:px-8">
            <h2 id="cara-pesan-heading" class="max-w-2xl font-display text-4xl font-extrabold leading-[1] tracking-[-0.035em] text-tinta sm:text-5xl">
                Cara pesan
            </h2>

            <ol class="mt-12 grid grid-cols-1 gap-6 md:grid-cols-3 lg:mt-14">
                <li class="rounded-3xl border border-garis bg-white p-7 shadow-[0_10px_28px_-18px_rgba(18,53,36,0.16)]">
                    <div class="flex items-center justify-between">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-daun font-display text-base font-bold text-kertas" aria-hidden="true">1</span>
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-2xl bg-daun-soft text-daun"><x-icon name="utensils-crossed" class="h-5 w-5" /></span>
                    </div>
                    <h3 class="mt-4 font-display text-[22px] font-bold tracking-[-0.02em] text-tinta">Pilih menu di katalog</h3>
                    <p class="mt-3 text-[15px] leading-relaxed text-lumut">
                        Nama, deskripsi, harga, dan status ketersediaan dikelola langsung oleh tim {{ $businessName }}.
                    </p>
                </li>
                <li class="rounded-3xl border border-garis bg-white p-7 shadow-[0_10px_28px_-18px_rgba(18,53,36,0.16)]">
                    <div class="flex items-center justify-between">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-daun font-display text-base font-bold text-kertas" aria-hidden="true">2</span>
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-2xl bg-daun-soft text-daun"><x-icon name="send" class="h-5 w-5" /></span>
                    </div>
                    <h3 class="mt-4 font-display text-[22px] font-bold tracking-[-0.02em] text-tinta">Kirim pesan lewat WhatsApp</h3>
                    <p class="mt-3 text-[15px] leading-relaxed text-lumut">
                        Pertanyaan stok atau pesanan dikirim dengan format pesan yang jelas ke WhatsApp resmi.
                    </p>
                </li>
                <li class="rounded-3xl border border-garis bg-white p-7 shadow-[0_10px_28px_-18px_rgba(18,53,36,0.16)]">
                    <div class="flex items-center justify-between">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-daun font-display text-base font-bold text-kertas" aria-hidden="true">3</span>
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-2xl bg-daun-soft text-daun"><x-icon name="handshake" class="h-5 w-5" /></span>
                    </div>
                    <h3 class="mt-4 font-display text-[22px] font-bold tracking-[-0.02em] text-tinta">Konfirmasi dengan pengelola</h3>
                    <p class="mt-3 text-[15px] leading-relaxed text-lumut">
                        Tidak ada pembayaran otomatis di website. Detail pesanan dan pembayaran disepakati langsung.
                    </p>
                </li>
            </ol>
        </div>
    </section>

    {{-- 7. KONTAK: Elevated Dark Banner Card --}}
    <section id="kontak" aria-labelledby="kontak-heading" class="on-dark bg-daun pt-14 text-kertas sm:pt-24">
        <div class="mx-auto max-w-7xl px-5 pb-10 sm:px-8 sm:pb-14">
            <div class="grid grid-cols-1 items-center gap-6 rounded-[24px] border border-kertas/15 bg-[#0b2418] p-6 sm:gap-8 sm:rounded-[32px] sm:p-12 lg:grid-cols-12 lg:gap-12">
                <div class="lg:col-span-8">
                    <h2 id="kontak-heading" class="font-display text-3xl font-extrabold leading-[1.05] tracking-[-0.035em] sm:text-5xl">
                        Hubungi {{ $businessName }}
                    </h2>
                    <p class="mt-4 max-w-xl text-base leading-relaxed text-kertas/80">
                        @if ($whatsappContactUrl !== null)
                            Ingin menanyakan detail produk atau ketersediaan pesanan? Hubungi pengelola kami langsung melalui saluran WhatsApp resmi.
                        @else
                            Saluran kontak WhatsApp resmi sedang dalam tahap aktivasi dan akan segera tersedia pada halaman ini.
                        @endif
                    </p>
                </div>

                <div class="lg:col-span-4 lg:justify-self-end">
                    @if ($whatsappContactUrl !== null)
                        <a
                            href="{{ $whatsappContactUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-14 w-full items-center justify-center gap-2 rounded-xl border border-white/15 bg-[rgba(215,38,30,0.72)] px-8 text-base font-semibold text-white backdrop-blur-sm transition-colors hover:bg-sambal sm:w-auto"
                        >
                            <x-icon name="message-circle" class="h-5 w-5" />
                            <span>Chat via WhatsApp</span>
                        </a>
                    @else
                        <p class="inline-flex items-center gap-3 rounded-full border border-kertas/30 px-5 py-2.5 text-sm font-medium text-kertas/90">
                            <span class="h-2 w-2 rounded-full bg-kunyit" aria-hidden="true"></span>
                            WhatsApp segera tersedia
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
