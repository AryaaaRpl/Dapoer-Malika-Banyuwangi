@props([
    'businessName' => 'Dapoer Malika Banyuwangi',
])

@php
    $slides = [
        [
            'tag' => 'Catering Signature',
            'headline' => 'Sajian Istimewa untuk Setiap Momen.',
            'description' => 'Hadirkan hidangan khas Nusantara dan Banyuwangi yang diracik segar untuk melengkapi berbagai momen spesial Anda.',
            'image' => asset('images/home/hero-catering-signature.jpg'),
            'alt' => 'Sajian catering lengkap khas Banyuwangi dengan nasi kuning, ayam bakar, sambal, dan lauk pelengkap',
        ],
        [
            'tag' => 'Nasi Box',
            'headline' => 'Praktis, Lezat, dan Penuh Kesan.',
            'description' => 'Pilihan nasi box catering dengan tata saji rapi dan cita rasa terjaga untuk kebutuhan rapat, acara kantor, maupun syukuran.',
            'image' => asset('images/home/hero-nasi-box.jpg'),
            'alt' => 'Kemasan nasi box catering rapi berisi nasi putih, ayam bakar, telur balado, sayur, dan sambal',
        ],
        [
            'tag' => 'Prasmanan & Acara',
            'headline' => 'Hidangan Spesial untuk Kebersamaan.',
            'description' => 'Sajian catering prasmanan hangat yang tertata elegan untuk menemani acara keluarga, pertemuan, dan berbagai perayaan.',
            'image' => asset('images/home/hero-prasmanan.jpg'),
            'alt' => 'Meja prasmanan catering Indonesia tertata dengan wadah tembaga dan keramik berisi hidangan hangat',
        ],
        [
            'tag' => 'Tumpeng & Special Menu',
            'headline' => 'Sajian yang Membuat Momen Lebih Berkesan.',
            'description' => 'Pilihan tumpeng dan menu spesial dengan penyajian autentik untuk menandai perayaan yang istimewa.',
            'image' => asset('images/home/hero-tumpeng.jpg'),
            'alt' => 'Nasi tumpeng kuning tradisional di atas tampah bambu lengkap dengan lauk pauk Nusantara',
        ],
    ];
    $totalSlides = count($slides);
@endphp

<section
    aria-label="Sorotan Sajian {{ $businessName }}"
    class="on-dark relative overflow-hidden bg-tinta text-white"
    data-hero-showcase
    data-autoplay-ms="5500"
>
    <div data-hero-stage class="hero-slider-stage min-h-[540px] sm:min-h-[600px] lg:min-h-[640px]">
        @foreach ($slides as $slide)
            @php
                $isFirst = $loop->first;
            @endphp
            <article
                id="hero-slide-{{ $loop->index }}"
                data-hero-slide
                data-slide-title="{{ $slide['tag'] }}"
                aria-hidden="{{ $isFirst ? 'false' : 'true' }}"
                @class([
                    'hero-slide relative flex items-end lg:items-center',
                    'is-active' => $isFirst,
                ])
            >
                {{-- Full-bleed Culinary Photography --}}
                <div class="absolute inset-0 overflow-hidden bg-tinta">
                    <img
                        src="{{ $slide['image'] }}"
                        alt="{{ $slide['alt'] }}"
                        width="1600"
                        height="900"
                        @if ($isFirst) loading="eager" fetchpriority="high" decoding="sync" @else loading="eager" decoding="async" @endif
                        class="hero-slide-img h-full w-full object-cover object-center"
                    >
                    {{-- Selective directional readability scrim: keeps right side food natural & luminous --}}
                    <div
                        class="absolute inset-0 bg-[linear-gradient(to_top,rgba(25,25,25,0.92)_0%,rgba(25,25,25,0.68)_52%,rgba(25,25,25,0.22)_100%)] lg:bg-[linear-gradient(100deg,rgba(25,25,25,0.88)_0%,rgba(25,25,25,0.62)_44%,rgba(25,25,25,0.16)_100%)]"
                        aria-hidden="true"
                    ></div>
                </div>

                {{-- Editorial Text Content --}}
                <div class="relative z-10 mx-auto w-full max-w-7xl px-5 pb-28 pt-16 sm:px-8 sm:pb-32 sm:pt-20 lg:py-24">
                    <div class="max-w-xl">
                        <div class="hero-rise inline-flex items-center gap-2.5 text-[11px] font-bold uppercase tracking-[0.16em] text-white/85">
                            <span class="inline-block h-[2px] w-6 bg-sambal" aria-hidden="true"></span>
                            <span>{{ $slide['tag'] }}</span>
                        </div>

                        @if ($isFirst)
                            <h1 class="hero-rise mt-4 font-display text-[clamp(2.25rem,5vw,4.15rem)] font-bold leading-[1.06] tracking-[-0.02em] text-white text-balance">
                                {{ $slide['headline'] }}
                            </h1>
                        @else
                            <h2 class="hero-rise mt-4 font-display text-[clamp(2.25rem,5vw,4.15rem)] font-bold leading-[1.06] tracking-[-0.02em] text-white text-balance">
                                {{ $slide['headline'] }}
                            </h2>
                        @endif

                        <p class="hero-rise mt-4 max-w-lg text-base leading-relaxed text-white/85 sm:text-lg">
                            {{ $slide['description'] }}
                        </p>

                        <div class="hero-rise mt-7 flex flex-col gap-3 sm:flex-row sm:items-center">
                            <a
                                href="#menu"
                                class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-sambal px-7 text-sm font-semibold text-white transition-colors hover:bg-sambal-dark sm:text-base"
                            >
                                <span>Jelajahi Menu</span>
                                <x-icon name="arrow-right" class="h-4 w-4" />
                            </a>
                            <a
                                href="#katalog-harga"
                                class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl border border-white/40 bg-white/10 px-6 text-sm font-semibold text-white backdrop-blur-xs transition-colors hover:border-white hover:bg-white hover:text-tinta sm:text-base"
                            >
                                <span>Lihat Katalog Harga</span>
                            </a>
                        </div>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    {{-- Bottom Slider Navigation Dock --}}
    <div class="pointer-events-none absolute inset-x-0 bottom-0 z-20 border-t border-white/15 bg-tinta/55 backdrop-blur-sm">
        <div class="pointer-events-auto mx-auto flex max-w-7xl items-center justify-between gap-4 px-5 py-3.5 sm:px-8">
            <div class="flex items-center gap-3 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                <span data-hero-counter class="shrink-0 font-sans text-xs font-bold tabular-nums tracking-[0.08em] text-white/80 sm:hidden">
                    01 / {{ str_pad((string) $totalSlides, 2, '0', STR_PAD_LEFT) }}
                </span>

                <ul data-hero-track role="list" aria-label="Pilih slide sorotan" class="flex items-center gap-2 sm:gap-3">
                    @foreach ($slides as $slide)
                        <li>
                            <button
                                type="button"
                                data-hero-thumb
                                data-slide-index="{{ $loop->index }}"
                                aria-controls="hero-slide-{{ $loop->index }}"
                                aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                                aria-label="Slide {{ $loop->iteration }}: {{ $slide['tag'] }}"
                                class="group inline-flex min-h-9 cursor-pointer items-center gap-2 rounded-full border border-white/20 bg-white/5 px-3 py-1.5 text-xs font-semibold text-white/75 transition-colors hover:border-white/50 hover:text-white aria-pressed:border-sambal aria-pressed:bg-sambal aria-pressed:text-white"
                            >
                                <span class="font-bold tabular-nums">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="hidden whitespace-nowrap md:inline">{{ $slide['tag'] }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                <button
                    type="button"
                    data-hero-prev
                    aria-label="Slide sebelumnya"
                    class="grid h-9 w-9 cursor-pointer place-items-center rounded-full border border-white/25 bg-white/10 text-white transition-colors hover:border-white hover:bg-white hover:text-tinta"
                >
                    <x-icon name="arrow-left" class="h-4 w-4" />
                </button>
                <button
                    type="button"
                    data-hero-next
                    aria-label="Slide berikutnya"
                    class="grid h-9 w-9 cursor-pointer place-items-center rounded-full border border-white/25 bg-white/10 text-white transition-colors hover:border-white hover:bg-white hover:text-tinta"
                >
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </button>
            </div>
        </div>
    </div>

    <p class="sr-only" role="status" data-hero-live></p>
</section>
