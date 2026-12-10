@props([
    'name',
    'priceFormatted',
    'detailUrl' => null,
    'productId' => null,
    'categoryName' => null,
    'description' => null,
    'imageUrl' => null,
    'imageAlt' => null,
    'imageWidth' => 800,
    'imageHeight' => 600,
    'availabilityLabel' => 'Tersedia',
    'isFeatured' => false,
    'showAddToCart' => false,
])

<article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-garis bg-kartu transition-colors duration-200 hover:border-tinta/35">
    <div class="relative aspect-4/3 w-full overflow-hidden bg-daun-soft">
        @if ($detailUrl)
            <a href="{{ $detailUrl }}" class="block h-full w-full" tabindex="-1" aria-hidden="true">
        @endif
            @if ($imageUrl)
                <img
                    src="{{ $imageUrl }}"
                    alt="{{ $imageAlt ?? $name }}"
                    width="{{ $imageWidth }}"
                    height="{{ $imageHeight }}"
                    loading="lazy"
                    decoding="async"
                    class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.04] motion-reduce:transition-none motion-reduce:group-hover:scale-100"
                >
            @else
                <div class="grid h-full w-full place-items-center px-4 text-center text-xs font-medium text-lumut">
                    <div class="flex flex-col items-center gap-1.5">
                        <x-icon name="utensils-crossed" class="h-5 w-5 text-lumut/70" />
                        <span>Foto belum tersedia</span>
                    </div>
                </div>
            @endif
        @if ($detailUrl)
            </a>
        @endif

        @if ($isFeatured)
            <span class="pointer-events-none absolute left-3 top-3 inline-flex items-center gap-1 rounded-full bg-sambal px-2.5 py-1 text-[10px] font-bold uppercase tracking-[0.08em] text-white">
                <x-icon name="sparkles" class="h-3 w-3" />
                <span>Unggulan</span>
            </span>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            @if ($categoryName)
                <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-lumut">
                    {{ $categoryName }}
                </p>
            @endif
            @if ($availabilityLabel)
                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald" aria-hidden="true"></span>
                    <span>{{ $availabilityLabel }}</span>
                </span>
            @endif
        </div>

        <h3 class="mt-2 font-display text-xl font-bold leading-snug tracking-[-0.015em] text-tinta">
            @if ($detailUrl)
                <a href="{{ $detailUrl }}" class="transition-colors hover:text-sambal">{{ $name }}</a>
            @else
                {{ $name }}
            @endif
        </h3>

        @if ($description)
            <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-lumut">{{ $description }}</p>
        @endif

        <div class="mt-auto pt-4">
            <div class="flex items-end justify-between gap-3 border-t border-garis pt-4">
                @if ($priceFormatted)
                    <div>
                        <p class="font-sans text-lg font-bold tracking-[-0.02em] tabular-nums text-tinta sm:text-xl">{{ $priceFormatted }}</p>
                        <p class="text-[11px] font-medium text-lumut">Min. 1 porsi</p>
                    </div>
                @endif

                <div class="flex items-center gap-2">
                    @if ($detailUrl)
                        <a
                            href="{{ $detailUrl }}"
                            class="inline-flex min-h-10 items-center gap-1 rounded-xl border border-garis bg-kertas px-3.5 text-xs font-semibold text-tinta transition-colors hover:border-tinta hover:bg-tinta hover:text-white"
                        >
                            <span>Detail</span>
                        </a>
                    @endif

                    @if ($showAddToCart && $productId)
                        <form method="POST" action="{{ route('cart.items.store') }}" data-loading-form>
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $productId }}">
                            <input type="hidden" name="quantity" value="1">
                            <button
                                type="submit"
                                aria-label="Tambah {{ $name }} ke keranjang"
                                class="inline-flex min-h-10 cursor-pointer items-center justify-center gap-1.5 rounded-xl bg-sambal px-3.5 text-xs font-semibold text-white transition-colors hover:bg-sambal-dark disabled:opacity-60"
                            >
                                <x-icon name="plus" class="h-3.5 w-3.5" />
                                <span>Tambah</span>
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</article>
