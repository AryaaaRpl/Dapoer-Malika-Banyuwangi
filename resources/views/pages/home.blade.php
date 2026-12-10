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

    {{-- 1. HERO: Besek Bambu showcase --}}
    <x-public.hero-showcase :products="$featuredProducts" :business-name="$businessName" />

    {{-- 2. PERKENALAN BRAND (Split Copy Left + Photo Right) --}}
    <section id="tentang" aria-labelledby="tentang-heading" class="bg-daun-soft py-14 sm:py-20 lg:py-24">
        <div class="mx-auto grid max-w-7xl grid-cols-1 items-center gap-8 px-5 sm:gap-10 sm:px-8 lg:grid-cols-12 lg:gap-14">
            <div class="space-y-5 lg:col-span-7">
                <h2 id="tentang-heading" class="font-display text-3xl font-extrabold leading-[1.08] tracking-[-0.03em] text-tinta text-balance sm:text-5xl">
                    Dapur dari Banyuwangi, dengan etalase yang jelas sebelum Anda memesan.
                </h2>
                <p class="max-w-2xl text-base leading-relaxed text-lumut sm:text-[17px]">
                    Website ini adalah Katalog {{ $businessName }}. Anda dapat melihat daftar menu, deskripsi, harga, dan status ketersediaan secara terbuka sebelum menghubungi kami.
                </p>
                <p class="max-w-2xl text-base leading-relaxed text-lumut sm:text-[17px]">
                    Konfirmasi pesanan dan kesepakatan pembayaran dilakukan langsung bersama pengelola melalui saluran WhatsApp resmi.
                </p>
                <div class="pt-1">
                    <span class="inline-flex items-center gap-2 rounded-full border border-garis bg-kartu px-3.5 py-1.5 text-xs font-bold uppercase tracking-[0.08em] text-daun">
                        <x-icon name="chef-hat" class="h-4 w-4 text-daun" />
                        <span>Tentang Dapoer Malika</span>
                    </span>
                </div>
            </div>

            <div class="lg:col-span-5">
                <div class="overflow-hidden rounded-2xl border border-garis bg-kartu p-2.5">
                    <div class="aspect-[8/7] w-full overflow-hidden rounded-xl bg-kertas">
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
            </div>
        </div>
    </section>

    {{-- 3. KATEGORI: Bento Compartment Grid --}}
    @if (count($featuredCategories) > 0)
        <section id="kategori" aria-labelledby="kategori-heading" class="bg-kertas py-14 sm:py-20 lg:py-24">
            <div class="mx-auto max-w-7xl px-5 sm:px-8">
                <div class="flex flex-wrap items-end justify-between gap-4 border-b border-garis pb-6">
                    <h2 id="kategori-heading" class="font-display text-3xl font-extrabold leading-[1.05] tracking-[-0.03em] text-tinta sm:text-5xl">
                        Pilih dari kategori
                    </h2>
                    <a href="{{ route('catalog.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-sambal transition-colors hover:text-sambal-dark">
                        <span>Lihat semua kategori</span>
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </div>

                <ul class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 md:grid-cols-12 lg:mt-10">
                    @foreach ($featuredCategories as $category)
                        @php
                            $isSingle = count($featuredCategories) === 1;
                            $colSpan = 'md:col-span-6 lg:col-span-3';
                            if ($isSingle) {
                                $colSpan = 'md:col-span-12';
                            } elseif (count($featuredCategories) === 2) {
                                $colSpan = 'md:col-span-6';
                            } elseif (count($featuredCategories) === 3) {
                                $colSpan = $loop->first ? 'md:col-span-12 lg:col-span-6' : 'md:col-span-6 lg:col-span-3';
                            }
                        @endphp
                        <li class="{{ $colSpan }}">
                            <a href="{{ $category['url'] }}" @class([
                                'group flex h-full overflow-hidden rounded-2xl border border-garis bg-kartu p-2.5 transition-colors hover:border-sambal',
                                'flex-col md:grid md:grid-cols-12 md:items-center md:gap-6 md:p-4' => $isSingle,
                                'flex-col' => ! $isSingle,
                            ])>
                                <div @class([
                                    'overflow-hidden rounded-xl bg-daun-soft',
                                    'aspect-4/3 w-full md:col-span-5' => $isSingle,
                                    'h-56 w-full sm:h-64' => ! $isSingle,
                                ])>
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
                                        <span class="grid h-full w-full place-items-center bg-daun-soft px-4 text-center text-sm font-medium text-lumut">Foto belum tersedia</span>
                                    @endif
                                </div>
                                <div @class([
                                    'px-2 pb-1.5 pt-3.5',
                                    'flex items-baseline justify-between gap-3' => ! $isSingle,
                                    'flex flex-wrap items-center justify-between gap-4 md:col-span-7 md:px-4 md:py-2' => $isSingle,
                                ])>
                                    <div>
                                        <span class="font-display text-xl font-bold tracking-[-0.02em] text-tinta transition-colors group-hover:text-sambal sm:text-2xl">{{ $category['name'] }}</span>
                                        @if ($isSingle)
                                            <p class="mt-1.5 text-sm text-lumut">Telusuri seluruh menu resmi dalam kategori {{ $category['name'] }}.</p>
                                        @endif
                                    </div>
                                    <span class="shrink-0 rounded-full bg-daun-soft px-3 py-1 text-xs font-semibold tabular-nums text-daun">{{ $category['count'] }} menu</span>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- 4. PRATINJAU KATALOG --}}
    <x-public.featured-products :products="$featuredProducts" />

    {{-- 5. KENAPA DAPOER MALIKA: Deep Jade Editorial Ledger --}}
    <section id="keunggulan" aria-labelledby="keunggulan-heading" class="on-dark bg-daun py-16 text-kertas sm:py-24">
        <div class="mx-auto grid max-w-7xl grid-cols-1 gap-10 px-5 sm:px-8 lg:grid-cols-12 lg:gap-12">
            <div class="lg:col-span-4">
                <h2 id="keunggulan-heading" class="font-display text-4xl font-extrabold leading-[1.04] tracking-[-0.03em] sm:text-5xl">
                    Kenapa memesan di sini
                </h2>
                <p class="mt-4 max-w-sm text-sm leading-relaxed text-kertas/80 sm:text-base">
                    Setiap informasi harga dan status stok dikelola terbuka agar pemesanan harian maupun acara terasa pasti sejak awal.
                </p>
            </div>

            <dl class="divide-y divide-kertas/20 border-y border-kertas/20 lg:col-span-8">
                <div class="grid grid-cols-1 gap-3 py-6 sm:grid-cols-12 sm:items-baseline sm:gap-6 sm:py-7">
                    <dt class="flex items-center gap-3 font-display text-xl font-bold tracking-[-0.015em] text-kertas sm:col-span-5">
                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-kertas/12 text-kunyit">
                            <x-icon name="badge-check" class="h-5 w-5" />
                        </span>
                        <span>Harga resmi</span>
                    </dt>
                    <dd class="text-[15px] leading-relaxed text-kertas/85 sm:col-span-7">
                        Harga yang tampil diambil langsung dari data pengelola, bukan angka perkiraan.
                    </dd>
                </div>
                <div class="grid grid-cols-1 gap-3 py-6 sm:grid-cols-12 sm:items-baseline sm:gap-6 sm:py-7">
                    <dt class="flex items-center gap-3 font-display text-xl font-bold tracking-[-0.015em] text-kertas sm:col-span-5">
                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-kertas/12 text-kunyit">
                            <x-icon name="check-circle-2" class="h-5 w-5" />
                        </span>
                        <span>Hanya menu yang tersedia</span>
                    </dt>
                    <dd class="text-[15px] leading-relaxed text-kertas/85 sm:col-span-7">
                        Menu yang belum dipublikasikan atau sedang tidak tersedia tidak ditampilkan di etalase.
                    </dd>
                </div>
                <div class="grid grid-cols-1 gap-3 py-6 sm:grid-cols-12 sm:items-baseline sm:gap-6 sm:py-7">
                    <dt class="flex items-center gap-3 font-display text-xl font-bold tracking-[-0.015em] text-kertas sm:col-span-5">
                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-kertas/12 text-kunyit">
                            <x-icon name="message-circle" class="h-5 w-5" />
                        </span>
                        <span>Bicara langsung dengan pengelola</span>
                    </dt>
                    <dd class="text-[15px] leading-relaxed text-kertas/85 sm:col-span-7">
                        Tidak ada pembayaran otomatis di website. Detail pesanan disepakati lewat WhatsApp resmi.
                    </dd>
                </div>
            </dl>
        </div>
    </section>

    {{-- 6. CARA PESAN: Ruled 3-Step Ticket Strip --}}
    <section id="cara-pesan" aria-labelledby="cara-pesan-heading" class="bg-kertas py-16 sm:py-24">
        <div class="mx-auto max-w-7xl px-5 sm:px-8">
            <h2 id="cara-pesan-heading" class="font-display text-4xl font-extrabold leading-[1] tracking-[-0.03em] text-tinta sm:text-5xl">
                Cara pesan
            </h2>

            <ol class="mt-10 grid grid-cols-1 divide-y divide-garis overflow-hidden rounded-2xl border border-garis bg-kartu md:grid-cols-3 md:divide-x md:divide-y-0 lg:mt-12">
                <li class="p-6 sm:p-8">
                    <div class="flex items-center justify-between">
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-daun font-display text-sm font-bold tabular-nums text-kertas" aria-hidden="true">1</span>
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-daun-soft text-daun"><x-icon name="utensils-crossed" class="h-4 w-4" /></span>
                    </div>
                    <h3 class="mt-5 font-display text-[21px] font-bold tracking-[-0.02em] text-tinta">Pilih menu di katalog</h3>
                    <p class="mt-2.5 text-[15px] leading-relaxed text-lumut">
                        Nama, deskripsi, harga, dan status ketersediaan dikelola langsung oleh tim {{ $businessName }}.
                    </p>
                </li>
                <li class="p-6 sm:p-8">
                    <div class="flex items-center justify-between">
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-daun font-display text-sm font-bold tabular-nums text-kertas" aria-hidden="true">2</span>
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-daun-soft text-daun"><x-icon name="send" class="h-4 w-4" /></span>
                    </div>
                    <h3 class="mt-5 font-display text-[21px] font-bold tracking-[-0.02em] text-tinta">Kirim pesan lewat WhatsApp</h3>
                    <p class="mt-2.5 text-[15px] leading-relaxed text-lumut">
                        Pertanyaan stok atau pesanan dikirim dengan format pesan yang jelas ke WhatsApp resmi.
                    </p>
                </li>
                <li class="p-6 sm:p-8">
                    <div class="flex items-center justify-between">
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-daun font-display text-sm font-bold tabular-nums text-kertas" aria-hidden="true">3</span>
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-daun-soft text-daun"><x-icon name="handshake" class="h-4 w-4" /></span>
                    </div>
                    <h3 class="mt-5 font-display text-[21px] font-bold tracking-[-0.02em] text-tinta">Konfirmasi dengan pengelola</h3>
                    <p class="mt-2.5 text-[15px] leading-relaxed text-lumut">
                        Tidak ada pembayaran otomatis di website. Detail pesanan dan pembayaran disepakati langsung.
                    </p>
                </li>
            </ol>
        </div>
    </section>

    {{-- 7. KONTAK: Besek Seal Callout Banner --}}
    <section id="kontak" aria-labelledby="kontak-heading" class="border-t border-garis bg-daun-soft py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-5 sm:px-8">
            <div class="on-dark grid grid-cols-1 items-center gap-6 rounded-2xl bg-daun p-6 text-kertas sm:gap-8 sm:p-12 lg:grid-cols-12 lg:gap-12">
                <div class="lg:col-span-8">
                    <h2 id="kontak-heading" class="font-display text-3xl font-extrabold leading-[1.06] tracking-[-0.03em] sm:text-5xl">
                        Hubungi {{ $businessName }}
                    </h2>
                    <p class="mt-4 max-w-xl text-base leading-relaxed text-kertas/85">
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
                            class="inline-flex min-h-14 w-full items-center justify-center gap-2 rounded-xl bg-sambal px-8 text-base font-semibold text-white transition-colors hover:bg-sambal-dark sm:w-auto"
                        >
                            <x-icon name="message-circle" class="h-5 w-5" />
                            <span>Chat via WhatsApp</span>
                        </a>
                    @else
                        <p class="inline-flex items-center gap-3 rounded-full border border-kertas/35 px-5 py-2.5 text-sm font-medium text-kertas">
                            <span class="h-2 w-2 rounded-full bg-kunyit" aria-hidden="true"></span>
                            WhatsApp segera tersedia
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
