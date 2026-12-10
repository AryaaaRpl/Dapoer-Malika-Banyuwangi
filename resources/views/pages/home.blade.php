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

    $categoryImageMap = [
        'nasi-box' => asset('images/home/hero-nasi-box.jpg'),
        'prasmanan' => asset('images/home/hero-prasmanan.jpg'),
        'tumpeng' => asset('images/home/hero-tumpeng.jpg'),
        'snack-dan-minuman' => asset('images/home/menu-snack-minuman.jpg'),
        'snack' => asset('images/home/menu-snack-minuman.jpg'),
        'minuman' => asset('images/home/menu-snack-minuman.jpg'),
    ];

    $categoryDescMap = [
        'nasi-box' => 'Kemasan rapi dan praktis dengan pilihan lauk lengkap untuk rapat, kantor, hingga acara syukuran.',
        'prasmanan' => 'Sajian hangat tertata elegan untuk jamuan keluarga, pertemuan formal, dan perayaan bersama.',
        'tumpeng' => 'Nasi tumpeng tradisional dengan racikan autentik untuk melengkapi momen spesial Anda.',
        'snack-dan-minuman' => 'Aneka kue tradisional, kudapan gurih, dan minuman segar untuk pendamping acara.',
    ];

    if (count($featuredCategories) > 0) {
        $menuCategories = collect($featuredCategories)->map(static function (array $cat) use ($categoryImageMap, $categoryDescMap): array {
            $slug = \Illuminate\Support\Str::slug($cat['name']);
            return [
                'name' => $cat['name'],
                'count' => $cat['count'] ?? null,
                'url' => $cat['url'],
                'image_url' => ! empty($cat['image_url'])
                    ? $cat['image_url']
                    : ($categoryImageMap[$slug] ?? asset('images/home/hero-catering-signature.jpg')),
                'image_alt' => $cat['image_alt'] ?? $cat['name'],
                'description' => $categoryDescMap[$slug] ?? ('Telusuri pilihan menu resmi dalam kategori ' . $cat['name'] . '.'),
            ];
        })->all();
    } else {
        $menuCategories = [
            [
                'name' => 'Nasi Box',
                'count' => null,
                'url' => route('catalog.index'),
                'image_url' => asset('images/home/hero-nasi-box.jpg'),
                'image_alt' => 'Sajian Nasi Box Dapoer Malika Banyuwangi',
                'description' => $categoryDescMap['nasi-box'],
            ],
            [
                'name' => 'Prasmanan',
                'count' => null,
                'url' => route('catalog.index'),
                'image_url' => asset('images/home/hero-prasmanan.jpg'),
                'image_alt' => 'Sajian Prasmanan Dapoer Malika Banyuwangi',
                'description' => $categoryDescMap['prasmanan'],
            ],
            [
                'name' => 'Tumpeng',
                'count' => null,
                'url' => route('catalog.index'),
                'image_url' => asset('images/home/hero-tumpeng.jpg'),
                'image_alt' => 'Sajian Tumpeng Dapoer Malika Banyuwangi',
                'description' => $categoryDescMap['tumpeng'],
            ],
            [
                'name' => 'Snack dan Minuman',
                'count' => null,
                'url' => route('catalog.index'),
                'image_url' => asset('images/home/menu-snack-minuman.jpg'),
                'image_alt' => 'Sajian Snack dan Minuman Dapoer Malika Banyuwangi',
                'description' => $categoryDescMap['snack-dan-minuman'],
            ],
        ];
    }
@endphp

@extends('layouts.public')

@section('content')
    @push('head')
        <x-public.json-ld :data="$schemaData" />
        <link rel="preload" as="image" href="{{ asset('images/home/hero-catering-signature.jpg') }}" fetchpriority="high">
    @endpush

    {{-- 1. HERO SECTION — 4-Slide Automatic Image Slider --}}
    <x-public.hero-showcase :business-name="$businessName" />

    {{-- 2. SECTION MENU — Editorial Category Showcase (Warm Ivory) --}}
    <section id="menu" aria-labelledby="menu-heading" class="bg-kertas py-16 sm:py-24">
        <div class="mx-auto max-w-7xl px-5 sm:px-8">
            <div class="flex flex-wrap items-end justify-between gap-4 border-b border-garis pb-7">
                <div>
                    <span class="dm-eyebrow">Ragam Pilihan Menu</span>
                    <h2 id="menu-heading" class="mt-3 font-display text-3xl font-bold leading-[1.08] tracking-[-0.02em] text-tinta sm:text-5xl">
                        Menu untuk setiap keperluan acara
                    </h2>
                    <p class="mt-3 max-w-2xl text-sm leading-relaxed text-lumut sm:text-base">
                        Mulai dari sajian praktis harian hingga jamuan perayaan keluarga, tersaji rapi dengan cita rasa khas Banyuwangi.
                    </p>
                </div>

                <a href="{{ route('catalog.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-sambal transition-colors hover:text-sambal-dark">
                    <span>Jelajahi seluruh menu</span>
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>

            {{-- Asymmetric Editorial Category Composition --}}
            <ul class="mt-10 grid grid-cols-1 gap-8 md:grid-cols-12 lg:gap-10">
                @foreach ($menuCategories as $cat)
                    @php
                        $totalCats = count($menuCategories);
                        if ($totalCats === 1) {
                            $colClass = 'md:col-span-12';
                            $aspectClass = 'aspect-[16/9] md:aspect-[21/9]';
                        } elseif ($totalCats === 2) {
                            $colClass = 'md:col-span-6';
                            $aspectClass = 'aspect-[4/3]';
                        } elseif ($totalCats === 3) {
                            $colClass = $loop->first ? 'md:col-span-12 lg:col-span-6' : 'md:col-span-6 lg:col-span-3';
                            $aspectClass = $loop->first ? 'aspect-[16/10]' : 'aspect-[4/3]';
                        } else {
                            // 4+ items: Asymmetric editorial magazine rhythm (7/5 then 5/7)
                            $posInPair = $loop->index % 4;
                            $isWide = ($posInPair === 0 || $posInPair === 3);
                            $colClass = $isWide ? 'md:col-span-7' : 'md:col-span-5';
                            $aspectClass = $isWide ? 'aspect-[16/10]' : 'aspect-[4/3]';
                        }
                    @endphp
                    <li class="{{ $colClass }}">
                        <a href="{{ $cat['url'] }}" class="group block h-full">
                            <div class="{{ $aspectClass }} w-full overflow-hidden rounded-2xl border border-garis bg-daun-soft">
                                <img
                                    src="{{ $cat['image_url'] }}"
                                    alt="{{ $cat['image_alt'] }}"
                                    loading="lazy"
                                    decoding="async"
                                    class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.04] motion-reduce:transition-none motion-reduce:group-hover:scale-100"
                                >
                            </div>

                            <div class="border-b border-garis pb-4 pt-4 transition-colors group-hover:border-sambal">
                                <div class="flex items-baseline justify-between gap-3">
                                    <h3 class="font-display text-2xl font-bold text-tinta transition-colors group-hover:text-sambal">
                                        {{ $cat['name'] }}
                                    </h3>
                                    <span class="inline-flex shrink-0 items-center gap-1 text-xs font-semibold text-sambal">
                                        @if ($cat['count'] !== null)
                                            <span class="tabular-nums text-lumut mr-1">{{ $cat['count'] }} menu</span>
                                        @endif
                                        <span>Lihat menu</span>
                                        <x-icon name="arrow-right" class="h-3.5 w-3.5 transition-transform group-hover:translate-x-0.5" />
                                    </span>
                                </div>
                                <p class="mt-1.5 text-sm leading-relaxed text-lumut">
                                    {{ $cat['description'] }}
                                </p>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- 3. SECTION KATALOG HARGA (Pure White) --}}
    <x-public.featured-products :products="$featuredProducts" />

    {{-- 4. SECTION TENTANG DAPOER MALIKA (Warm Ivory, directly below Katalog Harga) --}}
    <section id="tentang" aria-labelledby="tentang-heading" class="bg-kertas py-16 sm:py-24">
        <div class="mx-auto max-w-7xl px-5 sm:px-8">
            <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-12 lg:gap-16">
                <div class="lg:col-span-6">
                    <div class="overflow-hidden rounded-2xl border border-garis bg-kartu p-3">
                        <div class="aspect-4/3 w-full overflow-hidden rounded-xl bg-daun-soft">
                            <img
                                src="{{ asset('images/home/about-catering-kitchen.jpg') }}"
                                alt="Proses penyajian hidangan catering {{ $businessName }}"
                                width="1200"
                                height="900"
                                loading="lazy"
                                decoding="async"
                                class="h-full w-full object-cover"
                            >
                        </div>
                        <p class="px-1 pb-1 pt-3 text-xs font-medium text-lumut">
                            Penyajian langsung dari dapur {{ $businessName }} dengan perhatian pada kebersihan dan kesegaran bahan.
                        </p>
                    </div>
                </div>

                <div class="lg:col-span-6">
                    <span class="dm-eyebrow">Tentang Dapoer Malika</span>
                    <h2 id="tentang-heading" class="mt-3 font-display text-3xl font-bold leading-[1.1] tracking-[-0.02em] text-tinta text-balance sm:text-5xl">
                        Dapur dari Banyuwangi dengan penyajian yang jujur dan terukur.
                    </h2>
                    <div class="mt-5 space-y-4 text-base leading-relaxed text-lumut sm:text-[17px]">
                        <p>
                            {{ $businessName }} menghadirkan layanan kuliner dan katering untuk berbagai kebutuhan—mulai dari sajian harian, nasi kotak kegiatan, hingga hidangan prasmanan dan tumpeng acara keluarga.
                        </p>
                        <p>
                            Setiap daftar menu, rincian harga resmi, dan ketersediaan produk dikelola secara terbuka di website ini agar Anda dapat memilih sajian dengan tenang sebelum melakukan konfirmasi langsung melalui WhatsApp resmi.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 5. SECTION CARA PEMESANAN (Pure White, 4 Connected Stages + WhatsApp CTA) --}}
    <section id="cara-pesan" aria-labelledby="cara-pesan-heading" class="border-t border-garis bg-kartu py-16 sm:py-24">
        <div class="mx-auto max-w-7xl px-5 sm:px-8">
            <div class="max-w-2xl">
                <span class="dm-eyebrow">Alur Pemesanan</span>
                <h2 id="cara-pesan-heading" class="mt-3 font-display text-3xl font-bold leading-[1.08] tracking-[-0.02em] text-tinta sm:text-5xl">
                    Cara pemesanan yang mudah dan jelas
                </h2>
                <p class="mt-3 text-base leading-relaxed text-lumut">
                    Empat langkah sederhana dari memilih hidangan di katalog hingga konfirmasi langsung bersama pengelola.
                </p>
            </div>

            {{-- 4 Visual Connected Steps --}}
            <ol class="relative mt-12 grid grid-cols-1 gap-8 md:grid-cols-4 md:gap-6">
                <li class="relative flex flex-col">
                    <div class="flex items-center gap-3">
                        <span class="relative z-10 inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-sambal font-sans text-sm font-bold tabular-nums text-white">01</span>
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-garis bg-kertas text-tinta">
                            <x-icon name="utensils-crossed" class="h-4 w-4" />
                        </span>
                        <span class="hidden h-[1px] flex-1 bg-garis md:block" aria-hidden="true"></span>
                    </div>
                    <h3 class="mt-5 font-display text-xl font-bold text-tinta">Pilih Menu</h3>
                    <p class="mt-2 text-sm leading-relaxed text-lumut">
                        Jelajahi kategori dan detail menu untuk memilih hidangan serta harga resmi yang Anda inginkan.
                    </p>
                </li>

                <li class="relative flex flex-col">
                    <div class="flex items-center gap-3">
                        <span class="relative z-10 inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-sambal font-sans text-sm font-bold tabular-nums text-white">02</span>
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-garis bg-kertas text-tinta">
                            <x-icon name="shopping-bag" class="h-4 w-4" />
                        </span>
                        <span class="hidden h-[1px] flex-1 bg-garis md:block" aria-hidden="true"></span>
                    </div>
                    <h3 class="mt-5 font-display text-xl font-bold text-tinta">Masukkan ke Keranjang</h3>
                    <p class="mt-2 text-sm leading-relaxed text-lumut">
                        Tentukan pilihan produk dan jumlah porsi pesanan Anda langsung dari katalog atau halaman detail.
                    </p>
                </li>

                <li class="relative flex flex-col">
                    <div class="flex items-center gap-3">
                        <span class="relative z-10 inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-sambal font-sans text-sm font-bold tabular-nums text-white">03</span>
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-garis bg-kertas text-tinta">
                            <x-icon name="clipboard-check" class="h-4 w-4" />
                        </span>
                        <span class="hidden h-[1px] flex-1 bg-garis md:block" aria-hidden="true"></span>
                    </div>
                    <h3 class="mt-5 font-display text-xl font-bold text-tinta">Periksa Pesanan</h3>
                    <p class="mt-2 text-sm leading-relaxed text-lumut">
                        Tinjau kembali daftar menu, kuantitas, dan perkiraan total harga di halaman keranjang sebelum dikirim.
                    </p>
                </li>

                <li class="relative flex flex-col">
                    <div class="flex items-center gap-3">
                        <span class="relative z-10 inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-tinta font-sans text-sm font-bold tabular-nums text-white">04</span>
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-garis bg-kertas text-sambal">
                            <x-icon name="message-circle" class="h-4 w-4" />
                        </span>
                    </div>
                    <h3 class="mt-5 font-display text-xl font-bold text-tinta">Kirim Pesanan</h3>
                    <p class="mt-2 text-sm leading-relaxed text-lumut">
                        Lanjutkan pemesanan melalui WhatsApp resmi dengan format pesan otomatis untuk konfirmasi bersama pengelola.
                    </p>
                </li>
            </ol>

            {{-- Refined WhatsApp & Order Conversion Strip --}}
            <div id="kontak" class="mt-14 flex flex-col items-start justify-between gap-6 rounded-2xl border border-garis bg-kertas p-6 sm:p-10 lg:flex-row lg:items-center">
                <div class="max-w-xl">
                    <h3 class="font-display text-2xl font-bold tracking-[-0.02em] text-tinta sm:text-3xl">
                        Siap menyusun pesanan bersama {{ $businessName }}?
                    </h3>
                    <p class="mt-2 text-sm leading-relaxed text-lumut sm:text-base">
                        @if ($whatsappContactUrl !== null)
                            Pilih menu dari katalog kami atau hubungi pengelola langsung melalui saluran WhatsApp resmi untuk konsultasi acara.
                        @else
                            Saluran kontak WhatsApp resmi sedang dalam tahap aktivasi dan akan segera tersedia pada halaman ini.
                        @endif
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <a
                        href="{{ route('catalog.index') }}"
                        class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl border border-tinta bg-kartu px-6 text-sm font-semibold text-tinta transition-colors hover:bg-tinta hover:text-white"
                    >
                        <span>Buka Katalog Menu</span>
                    </a>

                    @if ($whatsappContactUrl !== null)
                        <a
                            href="{{ $whatsappContactUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-sambal px-7 text-sm font-semibold text-white transition-colors hover:bg-sambal-dark"
                        >
                            <x-icon name="message-circle" class="h-4 w-4" />
                            <span>Chat via WhatsApp</span>
                        </a>
                    @else
                        <span class="inline-flex min-h-12 items-center gap-2.5 rounded-xl border border-garis bg-kartu px-5 text-sm font-medium text-lumut">
                            <span class="h-2 w-2 rounded-full bg-sambal" aria-hidden="true"></span>
                            <span>WhatsApp segera tersedia</span>
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
