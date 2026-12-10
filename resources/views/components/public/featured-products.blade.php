@props([
    'products' => [],
])

<section id="katalog-harga" aria-labelledby="katalog-harga-heading" class="border-y border-garis bg-kartu py-16 sm:py-24">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <div class="grid grid-cols-1 gap-4 border-b border-garis pb-8 lg:grid-cols-12 lg:items-end lg:gap-10">
            <div class="lg:col-span-7">
                <span class="dm-eyebrow">Harga Resmi &amp; Transparan</span>
                <h2 id="katalog-harga-heading" class="mt-3 font-display text-3xl font-bold leading-[1.08] tracking-[-0.02em] text-tinta sm:text-5xl">
                    Katalog Harga
                </h2>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-4 lg:col-span-5 lg:justify-end">
                <p class="max-w-sm text-sm leading-relaxed text-lumut sm:text-base">
                    Daftar produk, harga resmi, dan status ketersediaan ditampilkan langsung dari pengelolaan internal Dapoer Malika Banyuwangi.
                </p>
                <a href="{{ route('catalog.index') }}" class="inline-flex min-h-10 shrink-0 items-center gap-1.5 text-sm font-semibold text-sambal transition-colors hover:text-sambal-dark">
                    <span>Katalog lengkap</span>
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>
        </div>

        @if (empty($products))
            {{-- Empty state: explains what each menu card will contain. No dummy products. --}}
            <div class="mt-10 grid grid-cols-1 items-center gap-10 rounded-2xl border border-garis bg-kertas p-6 sm:p-10 lg:mt-12 lg:grid-cols-12 lg:gap-14 lg:p-12">
                <div class="lg:col-span-6">
                    <h3 class="font-display text-2xl font-bold leading-[1.15] tracking-[-0.02em] text-tinta sm:text-4xl">
                        Katalog Produk Sedang Dipersiapkan
                    </h3>
                    <p class="mt-4 max-w-md text-base leading-relaxed text-lumut">
                        Foto, deskripsi, harga, dan status stok setiap menu akan tampil di sini setelah katalog selesai disusun. Contoh di samping menunjukkan isi tiap kartu menu.
                    </p>
                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <span class="inline-flex items-center gap-2 rounded-full border border-amber-200 bg-amber-50 px-3.5 py-1.5 text-xs font-bold text-amber-800">
                            <span class="h-2 w-2 rounded-full bg-amber-600" aria-hidden="true"></span>
                            Katalog sedang disusun
                        </span>
                        <a href="{{ route('catalog.index') }}" class="inline-flex min-h-10 items-center gap-1.5 text-sm font-semibold text-sambal hover:underline">
                            <span>Buka halaman menu</span>
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-6 lg:justify-self-end">
                    <div class="w-full max-w-sm overflow-hidden rounded-2xl border border-garis bg-kartu" aria-hidden="true">
                        <div class="relative grid aspect-4/3 place-items-center overflow-hidden bg-daun-soft text-sm font-medium text-lumut">
                            <span>Foto menu</span>
                            <span class="absolute right-3 top-3 inline-flex items-center gap-1.5 rounded-full border border-emerald-border bg-emerald-soft px-3 py-1 text-xs font-semibold text-emerald">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald"></span>
                                Status stok
                            </span>
                        </div>
                        <div class="p-5">
                            <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-lumut">Kategori menu</p>
                            <p class="mt-1 font-display text-xl font-bold text-tinta">Nama menu</p>
                            <p class="mt-1.5 text-sm text-lumut">Deskripsi singkat menu kuliner pilihan.</p>
                            <div class="mt-4 flex items-center justify-between border-t border-garis pt-4">
                                <div>
                                    <p class="font-sans text-xl font-bold tabular-nums text-tinta">Rp 25.000</p>
                                    <p class="text-[11px] text-lumut">Min. 1 porsi</p>
                                </div>
                                <span class="inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-sambal px-4 text-sm font-semibold text-white">
                                    Detail
                                    <x-icon name="arrow-right" class="h-4 w-4" />
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <ul class="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:mt-12 lg:grid-cols-3 lg:gap-8">
                @foreach (array_slice($products, 0, 6) as $product)
                    <li>
                        <x-public.product-card
                            :product-id="$product['id'] ?? null"
                            :name="$product['name']"
                            :category-name="$product['category_name'] ?? null"
                            :description="$product['description'] ?? null"
                            :price-formatted="$product['price_formatted'] ?? ''"
                            :availability-label="$product['availability_label'] ?? 'Tersedia'"
                            :image-url="$product['image_url'] ?? null"
                            :image-alt="$product['image_alt'] ?? $product['name']"
                            :image-width="$product['image_width'] ?? 800"
                            :image-height="$product['image_height'] ?? 600"
                            :detail-url="$product['detail_url'] ?? null"
                            :show-add-to-cart="! empty($product['id'])"
                        />
                    </li>
                @endforeach
            </ul>

            {{-- Compact Editorial Price Ledger --}}
            <div class="mt-12 rounded-2xl border border-garis bg-kertas p-6 sm:p-8">
                <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-garis pb-3.5">
                    <h3 class="font-display text-xl font-bold text-tinta">Ringkasan Daftar Harga</h3>
                    <span class="text-xs font-medium text-lumut">Harga per porsi / item &middot; Min. 1 porsi</span>
                </div>
                <ul class="divide-y divide-garis">
                    @foreach ($products as $item)
                        <li class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 py-3">
                            <div class="flex min-w-0 items-baseline gap-2.5">
                                <a href="{{ $item['detail_url'] }}" class="font-display text-base font-bold text-tinta transition-colors hover:text-sambal sm:text-lg">
                                    {{ $item['name'] }}
                                </a>
                                @if (! empty($item['category_name']))
                                    <span class="text-xs text-lumut">{{ $item['category_name'] }}</span>
                                @endif
                            </div>
                            <span class="dm-ledger-dots hidden sm:block" aria-hidden="true"></span>
                            <div class="flex items-baseline gap-4">
                                <span class="font-sans text-base font-bold tabular-nums text-tinta">{{ $item['price_formatted'] }}</span>
                                <a href="{{ $item['detail_url'] }}" class="text-xs font-semibold text-sambal hover:underline">Pilih</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="mt-10 flex flex-wrap items-center justify-center gap-4">
                <a href="{{ route('catalog.index') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl border border-tinta bg-kartu px-7 text-sm font-semibold text-tinta transition-colors hover:bg-tinta hover:text-white">
                    <x-icon name="utensils-crossed" class="h-4 w-4" />
                    <span>Lihat Semua Menu di Katalog</span>
                </a>
                <a href="{{ route('cart.index') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-sambal px-7 text-sm font-semibold text-white transition-colors hover:bg-sambal-dark">
                    <x-icon name="shopping-bag" class="h-4 w-4" />
                    <span>Buka Keranjang Pesanan</span>
                </a>
            </div>
        @endif
    </div>
</section>
