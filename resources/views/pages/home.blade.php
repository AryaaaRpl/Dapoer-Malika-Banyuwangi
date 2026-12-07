@php
    $businessName = $businessName ?? 'Dapoer Malika Banyuwangi';
    $featuredProducts = $featuredProducts ?? [];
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
        <script type="application/ld+json">{!! json_encode($schemaData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endpush

    {{-- 1. HERO: headline + a "nota" (POS receipt) that summarises how ordering works. No invented food photos. --}}
    <section aria-labelledby="hero-heading" class="on-dark bg-daun text-kertas">
        <div class="mx-auto grid max-w-7xl grid-cols-1 items-center gap-12 px-5 pb-20 pt-12 sm:px-8 sm:pt-16 lg:grid-cols-12 lg:gap-8 lg:pb-28 lg:pt-20">
            <div class="lg:col-span-7">
                <h1 id="hero-heading" class="font-display text-[clamp(2.6rem,9vw,6rem)] font-extrabold leading-[0.98] tracking-[-0.04em] text-balance">
                    <span class="sr-only">{{ $businessName }}: </span>Lihat menu, cek stok, pesan lewat WhatsApp.
                </h1>
                <p class="mt-6 max-w-lg text-lg leading-relaxed text-kertas/80">
                    Etalase resmi {{ $businessName }}. Harga dan ketersediaan dikelola langsung oleh pengelola.
                </p>

                <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('catalog.index') }}" class="inline-flex min-h-12 items-center justify-center rounded-lg bg-sambal px-7 text-base font-semibold text-white transition-colors hover:bg-sambal-dark">
                        Lihat katalog
                    </a>
                    <a href="#cara-pesan" class="inline-flex min-h-12 items-center justify-center rounded-lg border border-kertas/40 px-7 text-base font-semibold text-kertas transition-colors hover:border-kertas hover:bg-kertas/10">
                        Cara pesan
                    </a>
                </div>
            </div>

            <div class="flex justify-center lg:col-span-5 lg:justify-end">
                <div class="nota w-full max-w-sm bg-kertas font-mono text-[13px] leading-relaxed text-tinta">
                    <div class="h-2 bg-kunyit" aria-hidden="true"></div>
                    <div class="px-6 pb-10 pt-6">
                        <p class="text-center font-display text-xl font-extrabold leading-tight tracking-[-0.03em]">{{ $businessName }}</p>
                        <p class="mt-1 text-center text-lumut">Nota alur pesan</p>

                        <div class="my-4 border-t border-dashed border-tinta/40" aria-hidden="true"></div>

                        <dl class="space-y-2">
                            <div class="flex items-baseline gap-2"><dt class="leader-dt">Menu</dt><dd class="text-right">dari katalog</dd></div>
                            <div class="flex items-baseline gap-2"><dt class="leader-dt">Harga</dt><dd class="text-right">dari pengelola</dd></div>
                            <div class="flex items-baseline gap-2"><dt class="leader-dt">Stok</dt><dd class="text-right">dari pengelola</dd></div>
                            <div class="flex items-baseline gap-2"><dt class="leader-dt">Pesan</dt><dd class="text-right">via WhatsApp</dd></div>
                        </dl>

                        <div class="my-4 border-t border-dashed border-tinta/40" aria-hidden="true"></div>

                        <div class="flex items-baseline justify-between gap-3 font-bold">
                            <span>Bayar</span>
                            <span class="text-right">disepakati di WhatsApp</span>
                        </div>

                        <div class="barcode mt-6" aria-hidden="true"></div>
                        <p class="mt-3 text-center text-lumut">Terima kasih sudah mampir</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. KATALOG --}}
    <x-public.featured-products :products="$featuredProducts" />

    {{-- 3. CARA PESAN: a real sequence, so numbered steps are appropriate here --}}
    <section id="cara-pesan" aria-labelledby="cara-pesan-heading" class="bg-daun-soft py-16 sm:py-24 lg:py-28">
        <div class="mx-auto max-w-7xl px-5 sm:px-8">
            <h2 id="cara-pesan-heading" class="max-w-2xl font-display text-4xl font-extrabold leading-[1] tracking-[-0.035em] text-tinta sm:text-6xl">
                Cara pesan
            </h2>

            <ol class="mt-12 grid grid-cols-1 gap-10 md:grid-cols-3 md:gap-8 lg:mt-16">
                <li class="relative border-t-2 border-daun pt-8">
                    <span class="absolute -top-5 left-0 grid h-10 w-10 place-items-center rounded-full bg-daun font-display text-lg font-bold text-kertas" aria-hidden="true">1</span>
                    <h3 class="font-display text-2xl font-bold tracking-[-0.02em] text-tinta">Pilih menu di katalog</h3>
                    <p class="mt-3 max-w-xs text-base leading-relaxed text-lumut">
                        Nama, deskripsi, harga, dan status ketersediaan dikelola langsung oleh tim {{ $businessName }}.
                    </p>
                </li>
                <li class="relative border-t-2 border-daun pt-8">
                    <span class="absolute -top-5 left-0 grid h-10 w-10 place-items-center rounded-full bg-daun font-display text-lg font-bold text-kertas" aria-hidden="true">2</span>
                    <h3 class="font-display text-2xl font-bold tracking-[-0.02em] text-tinta">Kirim pesan lewat WhatsApp</h3>
                    <p class="mt-3 max-w-xs text-base leading-relaxed text-lumut">
                        Pertanyaan stok atau pesanan dikirim dengan format pesan yang jelas ke WhatsApp resmi.
                    </p>
                </li>
                <li class="relative border-t-2 border-daun pt-8">
                    <span class="absolute -top-5 left-0 grid h-10 w-10 place-items-center rounded-full bg-daun font-display text-lg font-bold text-kertas" aria-hidden="true">3</span>
                    <h3 class="font-display text-2xl font-bold tracking-[-0.02em] text-tinta">Konfirmasi dengan pengelola</h3>
                    <p class="mt-3 max-w-xs text-base leading-relaxed text-lumut">
                        Tidak ada pembayaran otomatis di website. Detail pesanan dan pembayaran disepakati langsung.
                    </p>
                </li>
            </ol>
        </div>
    </section>

    {{-- 4. TENTANG --}}
    <section id="tentang" aria-labelledby="tentang-heading" class="bg-kertas py-16 sm:py-24 lg:py-28">
        <div class="mx-auto grid max-w-7xl grid-cols-1 gap-10 px-5 sm:px-8 lg:grid-cols-12 lg:gap-12">
            <h2 id="tentang-heading" class="font-display text-3xl font-extrabold leading-[1.05] tracking-[-0.03em] text-tinta sm:text-5xl lg:col-span-7">
                Etalase resmi agar informasi jelas sebelum Anda memesan.
            </h2>
            <div class="space-y-5 text-base leading-relaxed text-lumut lg:col-span-5">
                <p>
                    Website ini hadir sebagai etalase resmi {{ $businessName }} agar pelanggan dapat melihat daftar produk, deskripsi, harga, dan status ketersediaan secara terbuka sebelum menghubungi kami.
                </p>
                <p>
                    Seluruh komunikasi lanjutan, konfirmasi pesanan, dan kesepakatan pembayaran dilakukan secara langsung bersama pengelola melalui saluran WhatsApp resmi.
                </p>
            </div>
        </div>
    </section>

    {{-- 5. KONTAK: CTA exists only when a verified WhatsApp URL is provided --}}
    <section id="kontak" aria-labelledby="kontak-heading" class="on-dark bg-daun py-16 text-kertas sm:py-24 lg:py-28">
        <div class="mx-auto grid max-w-7xl grid-cols-1 gap-10 px-5 sm:px-8 lg:grid-cols-12 lg:items-end lg:gap-12">
            <div class="lg:col-span-8">
                <h2 id="kontak-heading" class="font-display text-4xl font-extrabold leading-[1] tracking-[-0.04em] sm:text-6xl">
                    Hubungi {{ $businessName }}
                </h2>
                <p class="mt-6 max-w-xl text-base leading-relaxed text-kertas/80 sm:text-lg">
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
                        class="inline-flex min-h-14 w-full items-center justify-center rounded-lg bg-sambal px-9 text-base font-semibold text-white transition-colors hover:bg-sambal-dark sm:w-auto"
                    >
                        Chat via WhatsApp
                    </a>
                @else
                    <p class="inline-flex items-center gap-3 rounded-full border border-kertas/30 px-5 py-2.5 text-sm font-medium text-kertas/90">
                        <span class="h-2 w-2 rounded-full bg-kunyit" aria-hidden="true"></span>
                        WhatsApp segera tersedia
                    </p>
                @endif
            </div>
        </div>
    </section>
@endsection
