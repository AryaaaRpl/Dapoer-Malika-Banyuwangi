@props([
    'products' => [],
])

<section id="produk" aria-labelledby="produk-heading" class="border-y border-garis bg-kartu py-16 sm:py-24">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 lg:items-end lg:gap-12">
            <h2 id="produk-heading" class="font-display text-4xl font-extrabold leading-[1] tracking-[-0.03em] text-tinta sm:text-5xl lg:col-span-7">
                Katalog menu
            </h2>
            <p class="max-w-md text-base leading-relaxed text-lumut lg:col-span-5 lg:justify-self-end">
                Daftar produk, harga resmi, dan status ketersediaan ditampilkan langsung dari pengelolaan internal Dapoer Malika Banyuwangi.
            </p>
        </div>

        @if (empty($products))
            {{-- Empty state: explains what each menu card will contain. No dummy products. --}}
            <div class="mt-10 grid grid-cols-1 items-center gap-10 rounded-2xl border border-garis bg-kertas p-6 sm:p-10 lg:mt-12 lg:grid-cols-12 lg:gap-14 lg:p-12">
                <div class="lg:col-span-6">
                    <h3 class="font-display text-3xl font-extrabold leading-[1.08] tracking-[-0.025em] text-tinta sm:text-4xl">
                        Katalog Produk Sedang Dipersiapkan
                    </h3>
                    <p class="mt-4 max-w-md text-base leading-relaxed text-lumut">
                        Foto, deskripsi, harga, dan status stok setiap menu akan tampil di sini setelah katalog selesai disusun. Contoh di samping menunjukkan isi tiap kartu menu.
                    </p>
                    <span class="mt-5 inline-flex items-center gap-2 rounded-full bg-kunyit px-3.5 py-1.5 text-xs font-bold text-tinta">
                        <span class="h-2 w-2 rounded-full bg-tinta" aria-hidden="true"></span>
                        Katalog sedang disusun
                    </span>
                </div>

                <div class="lg:col-span-6 lg:justify-self-end">
                    <div class="w-full max-w-sm overflow-hidden rounded-2xl border border-garis bg-kartu p-3" aria-hidden="true">
                        <div class="relative grid aspect-4/3 place-items-center overflow-hidden rounded-xl bg-daun-soft text-sm font-medium text-lumut">
                            <span>Foto menu</span>
                            <span class="absolute right-3 top-3 inline-flex items-center gap-1.5 rounded-full border border-garis bg-kartu px-3 py-1 text-xs font-semibold text-daun">
                                <span class="h-1.5 w-1.5 rounded-full bg-daun"></span>
                                Status stok
                            </span>
                        </div>
                        <div class="px-2 pb-2 pt-4">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-lumut">Kategori menu</p>
                            <p class="mt-1 font-display text-xl font-extrabold tracking-[-0.02em] text-tinta">Nama menu</p>
                            <p class="mt-1.5 text-sm text-lumut">Deskripsi singkat menu kuliner pilihan.</p>
                            <div class="mt-4 flex items-center justify-between border-t border-garis pt-4">
                                <div>
                                    <p class="text-[11px] font-medium uppercase tracking-[0.08em] text-lumut">Harga</p>
                                    <p class="font-display text-xl font-extrabold tracking-[-0.02em] tabular-nums text-tinta">Rp 25.000</p>
                                </div>
                                <span class="inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-sambal px-4 text-sm font-semibold text-white">
                                    Lihat detail
                                    <x-icon name="arrow-right" class="h-4 w-4" />
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <ul class="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:mt-12 lg:grid-cols-3 lg:gap-7">
                @foreach (array_slice($products, 0, 6) as $product)
                    <li class="group">
                        <article class="flex h-full flex-col overflow-hidden rounded-2xl border border-garis bg-kertas p-3 transition-colors duration-200 hover:border-tinta/45">
                            <div class="relative aspect-4/3 w-full overflow-hidden rounded-xl bg-daun-soft">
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
                                            class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03] motion-reduce:transition-none motion-reduce:group-hover:scale-100"
                                        >
                                    @else
                                        <div class="grid h-full w-full place-items-center text-sm font-medium text-lumut">
                                            Foto belum tersedia
                                        </div>
                                    @endif
                                @if (! empty($product['detail_url']))
                                    </a>
                                @endif
                            </div>

                            <div class="flex flex-1 flex-col px-2 pb-2 pt-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    @if (! empty($product['category_name']))
                                        <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-lumut">
                                            {{ $product['category_name'] }}
                                        </p>
                                    @endif
                                    @if (! empty($product['availability_label']))
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-daun-soft px-2.5 py-0.5 text-xs font-semibold text-daun">
                                            <span class="h-1.5 w-1.5 rounded-full bg-daun" aria-hidden="true"></span>
                                            {{ $product['availability_label'] }}
                                        </span>
                                    @endif
                                </div>

                                <h3 class="mt-2 font-display text-xl font-extrabold leading-snug tracking-[-0.02em] text-tinta sm:text-[1.35rem]">
                                    @if (! empty($product['detail_url']))
                                        <a href="{{ $product['detail_url'] }}" class="transition-colors hover:text-sambal">{{ $product['name'] }}</a>
                                    @else
                                        {{ $product['name'] }}
                                    @endif
                                </h3>

                                @if (! empty($product['description']))
                                    <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-lumut">{{ $product['description'] }}</p>
                                @endif

                                <div class="mt-auto pt-4">
                                    <div class="flex items-center justify-between gap-3 border-t border-garis pt-4">
                                        @if (! empty($product['price_formatted']))
                                            <div>
                                                <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-lumut">Harga</p>
                                                <p class="font-display text-xl font-extrabold tracking-[-0.02em] tabular-nums text-tinta">{{ $product['price_formatted'] }}</p>
                                            </div>
                                        @endif
                                        @if (! empty($product['detail_url']))
                                            <a
                                                href="{{ $product['detail_url'] }}"
                                                class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-xl bg-sambal px-4 text-sm font-semibold text-white transition-colors hover:bg-sambal-dark"
                                            >
                                                <span>Lihat detail</span>
                                                <x-icon name="arrow-right" class="h-4 w-4" />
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
                <a href="{{ route('catalog.index') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl border border-tinta bg-kertas px-7 text-sm font-semibold text-tinta transition-colors hover:bg-tinta hover:text-kartu">
                    <x-icon name="utensils-crossed" class="h-4 w-4" />
                    <span>Lihat semua menu di katalog</span>
                </a>
            </div>
        @endif
    </div>
</section>
