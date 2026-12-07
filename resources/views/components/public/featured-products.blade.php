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
                    <div class="w-full max-w-sm rounded-xl border border-garis bg-white p-4 shadow-sm" aria-hidden="true">
                        <div class="grid aspect-4/3 place-items-center rounded-lg bg-daun-soft text-sm font-medium text-lumut">Foto menu</div>
                        <div class="mt-4 flex items-start justify-between gap-3">
                            <div>
                                <p class="font-display text-lg font-bold tracking-[-0.02em] text-tinta">Nama menu</p>
                                <p class="mt-0.5 text-sm text-lumut">Deskripsi singkat</p>
                            </div>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-daun-soft px-2.5 py-1 text-xs font-semibold text-daun">
                                <span class="h-1.5 w-1.5 rounded-full bg-kunyit ring-1 ring-daun/30"></span>
                                Status stok
                            </span>
                        </div>
                        <div class="mt-4 flex items-center justify-between border-t border-garis pt-4">
                            <p class="font-display text-lg font-bold tracking-[-0.02em] text-tinta">Harga</p>
                            <span class="text-sm font-semibold text-sambal underline underline-offset-4">Lihat detail</span>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <ul class="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:mt-14 lg:grid-cols-3 lg:gap-8">
                @foreach ($products as $product)
                    <li class="group">
                        <article class="flex h-full flex-col rounded-xl border border-garis bg-white p-3 sm:p-4">
                            <div class="aspect-4/3 w-full overflow-hidden rounded-lg bg-daun-soft">
                                @if (! empty($product['image_url']))
                                    <img
                                        src="{{ $product['image_url'] }}"
                                        alt="{{ $product['image_alt'] ?? $product['name'] }}"
                                        width="{{ $product['image_width'] ?? 800 }}"
                                        height="{{ $product['image_height'] ?? 600 }}"
                                        loading="lazy"
                                        class="h-full w-full object-cover"
                                    >
                                @endif
                            </div>

                            <div class="mt-4 flex flex-1 flex-col">
                                <div class="flex items-start justify-between gap-3">
                                    <h3 class="font-display text-xl font-bold leading-tight tracking-[-0.02em] text-tinta">
                                        @if (! empty($product['detail_url']))
                                            <a href="{{ $product['detail_url'] }}" class="hover:text-sambal">{{ $product['name'] }}</a>
                                        @else
                                            {{ $product['name'] }}
                                        @endif
                                    </h3>
                                    @if (! empty($product['availability_label']))
                                        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-daun-soft px-2.5 py-1 text-xs font-semibold text-daun">
                                            <span class="h-1.5 w-1.5 rounded-full bg-daun" aria-hidden="true"></span>
                                            {{ $product['availability_label'] }}
                                        </span>
                                    @endif
                                </div>

                                @if (! empty($product['description']))
                                    <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-lumut">{{ $product['description'] }}</p>
                                @endif

                                <div class="mt-auto flex items-center justify-between gap-4 border-t border-garis pt-4">
                                    @if (! empty($product['price_formatted']))
                                        <p class="font-display text-xl font-bold tracking-[-0.02em] text-tinta">{{ $product['price_formatted'] }}</p>
                                    @endif
                                    @if (! empty($product['detail_url']))
                                        <a href="{{ $product['detail_url'] }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-sambal underline underline-offset-4 hover:text-sambal-dark">Lihat detail</a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>

            <div class="mt-10 flex justify-center">
                <a href="{{ route('catalog.index') }}" class="inline-flex min-h-12 items-center justify-center rounded-lg border border-tinta px-7 text-sm font-semibold text-tinta transition-colors hover:bg-tinta hover:text-kertas">
                    Lihat semua menu di katalog
                </a>
            </div>
        @endif
    </div>
</section>
