@props([
    'products' => [],
])

<section id="produk" aria-labelledby="produk-heading" class="bg-kertas py-16 sm:py-24 lg:py-28">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 lg:items-end lg:gap-12">
            <h2 id="produk-heading" class="font-display text-4xl font-extrabold leading-[1] tracking-[-0.035em] text-tinta sm:text-6xl lg:col-span-7">
                Katalog menu
            </h2>
            <p class="max-w-md text-base leading-relaxed text-lumut lg:col-span-5 lg:justify-self-end">
                Daftar produk, harga resmi, dan status ketersediaan ditampilkan langsung dari pengelolaan internal Dapoer Malika Banyuwangi.
            </p>
        </div>

        @if (empty($products))
            {{-- Empty state: explains what each menu card will contain. No dummy products. --}}
            <div class="mt-10 grid grid-cols-1 items-center gap-10 rounded-2xl bg-daun-soft p-6 sm:p-10 lg:mt-14 lg:grid-cols-12 lg:gap-14 lg:p-14">
                <div class="lg:col-span-6">
                    <span class="inline-flex items-center gap-2 rounded-full bg-kunyit px-3.5 py-1.5 text-sm font-semibold text-tinta">
                        <span class="h-2 w-2 rounded-full bg-tinta" aria-hidden="true"></span>
                        Katalog sedang disusun
                    </span>
                    <h3 class="mt-5 font-display text-3xl font-extrabold leading-[1.05] tracking-[-0.03em] text-tinta sm:text-4xl">
                        Katalog Produk Sedang Dipersiapkan
                    </h3>
                    <p class="mt-4 max-w-md text-base leading-relaxed text-lumut">
                        Foto, deskripsi, harga, dan status stok setiap menu akan tampil di sini setelah katalog selesai disusun. Contoh di samping menunjukkan isi tiap kartu menu.
                    </p>
                </div>

                <div class="lg:col-span-6 lg:justify-self-end">
                    <div class="w-full max-w-sm overflow-hidden rounded-3xl border border-garis/90 bg-white shadow-[0_12px_32px_-18px_rgba(18,53,36,0.22)]" aria-hidden="true">
                        <div class="p-2.5 pb-0">
                            <div class="relative grid aspect-4/3 place-items-center overflow-hidden rounded-[1.25rem] bg-daun-soft text-sm font-medium text-lumut">
                                <span>Foto menu</span>
                                <span class="absolute right-3 top-3 inline-flex items-center gap-1.5 rounded-full border border-daun/15 bg-kertas/95 px-3 py-1 text-xs font-semibold text-daun shadow-sm">
                                    <span class="h-1.5 w-1.5 rounded-full bg-kunyit ring-1 ring-daun/30"></span>
                                    Status stok
                                </span>
                            </div>
                        </div>
                        <div class="p-5">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-lumut">Kategori menu</p>
                            <p class="mt-1 font-display text-xl font-extrabold tracking-[-0.02em] text-tinta">Nama menu</p>
                            <p class="mt-1.5 text-sm text-lumut">Deskripsi singkat menu kuliner pilihan.</p>
                            <div class="mt-5 flex items-center justify-between border-t border-dashed border-garis pt-4">
                                <div>
                                    <p class="text-[11px] font-medium uppercase tracking-[0.1em] text-lumut">Harga</p>
                                    <p class="font-display text-xl font-extrabold tracking-[-0.02em] text-tinta">Rp 25.000</p>
                                </div>
                                <span class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-sambal/30 bg-sambal/[0.06] px-4 text-sm font-semibold text-sambal">
                                    Lihat detail
                                    <span aria-hidden="true">&rarr;</span>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <ul class="mt-10 grid grid-cols-1 gap-7 sm:grid-cols-2 lg:mt-14 lg:grid-cols-3 lg:gap-8">
                @foreach (array_slice($products, 0, 6) as $product)
                    <li class="group">
                        <article class="flex h-full flex-col overflow-hidden rounded-3xl border border-garis/90 bg-white shadow-[0_10px_30px_-18px_rgba(18,53,36,0.22)] transition-all duration-300 hover:-translate-y-1 hover:border-daun/35 hover:shadow-[0_20px_42px_-20px_rgba(18,53,36,0.32)] motion-reduce:transition-none motion-reduce:hover:translate-y-0">
                            <div class="p-2.5 pb-0">
                                <div class="relative aspect-4/3 w-full overflow-hidden rounded-[1.25rem] bg-daun-soft">
                                    @if (! empty($product['detail_url']))
                                        <a href="{{ $product['detail_url'] }}" class="block h-full w-full" tabindex="-1" aria-hidden="true">
                                    @endif
                                        @if (! empty($product['image_url']))
                                            <img
                                                src="{{ $product['image_url'] }}"
                                                alt="{{ $product['image_alt'] ?? $product['name'] }}"
                                                width="{{ $product['image_width'] ?? 800 }}"
                                                height="{{ $product['image_height'] ?? 600 }}"
                                                loading="lazy"
                                                decoding="async"
                                                class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.04] motion-reduce:transition-none motion-reduce:group-hover:scale-100"
                                            >
                                            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-tinta/20 via-transparent to-transparent opacity-60 transition-opacity duration-300 group-hover:opacity-80" aria-hidden="true"></div>
                                        @else
                                            <div class="grid h-full w-full place-items-center text-sm font-medium text-lumut">
                                                Foto belum tersedia
                                            </div>
                                        @endif
                                    @if (! empty($product['detail_url']))
                                        </a>
                                    @endif

                                    @if (! empty($product['availability_label']))
                                        <span class="absolute right-3 top-3 inline-flex items-center gap-1.5 rounded-full border border-daun/15 bg-kertas/95 px-3 py-1 text-xs font-semibold text-daun shadow-sm backdrop-blur-sm">
                                            <span class="h-1.5 w-1.5 rounded-full bg-daun" aria-hidden="true"></span>
                                            {{ $product['availability_label'] }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-1 flex-col p-5 pt-4 sm:p-6 sm:pt-5">
                                @if (! empty($product['category_name']))
                                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-lumut">
                                        {{ $product['category_name'] }}
                                    </p>
                                @endif

                                <h3 class="mt-1.5 font-display text-xl font-extrabold leading-snug tracking-[-0.02em] text-tinta sm:text-[1.35rem]">
                                    @if (! empty($product['detail_url']))
                                        <a href="{{ $product['detail_url'] }}" class="transition-colors hover:text-sambal">{{ $product['name'] }}</a>
                                    @else
                                        {{ $product['name'] }}
                                    @endif
                                </h3>

                                @if (! empty($product['description']))
                                    <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-lumut">{{ $product['description'] }}</p>
                                @endif

                                <div class="mt-auto pt-5">
                                    <div class="flex items-center justify-between gap-3 border-t border-dashed border-garis pt-4">
                                        @if (! empty($product['price_formatted']))
                                            <div>
                                                <p class="text-[11px] font-medium uppercase tracking-[0.1em] text-lumut">Harga</p>
                                                <p class="font-display text-xl font-extrabold tracking-[-0.02em] text-tinta">{{ $product['price_formatted'] }}</p>
                                            </div>
                                        @endif
                                        @if (! empty($product['detail_url']))
                                            <a
                                                href="{{ $product['detail_url'] }}"
                                                class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-xl border border-sambal/30 bg-sambal/[0.06] px-4 text-sm font-semibold text-sambal transition-all duration-200 hover:border-sambal hover:bg-sambal hover:text-kertas"
                                            >
                                                <span>Lihat detail</span>
                                                <x-icon name="arrow-right" class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-0.5 motion-reduce:transition-none motion-reduce:group-hover:translate-x-0" />
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>

            <div class="mt-10 flex justify-center">
                <a href="{{ route('catalog.index') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-lg border border-tinta px-7 text-sm font-semibold text-tinta transition-colors hover:bg-tinta hover:text-kertas">
                    <x-icon name="utensils-crossed" class="h-4 w-4" />
                    <span>Lihat semua menu di katalog</span>
                </a>
            </div>
        @endif
    </div>
</section>
