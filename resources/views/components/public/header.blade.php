@php
    $cartItemCount = $cartItemCount ?? 0;
@endphp

<header class="sticky top-0 z-40 border-b border-garis bg-kertas/95">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <div class="flex h-16 items-center justify-between gap-6 sm:h-20">
            <a href="{{ route('home') }}" class="group inline-flex items-baseline gap-2" aria-label="Dapoer Malika Banyuwangi, beranda">
                <span class="font-display text-xl font-extrabold leading-none tracking-[-0.03em] text-daun sm:text-2xl">Dapoer Malika</span>
                <span class="hidden text-sm font-medium leading-none text-lumut min-[400px]:inline">Banyuwangi</span>
            </a>

            <nav aria-label="Navigasi Utama" class="hidden items-center gap-7 md:flex">
                <a href="{{ route('catalog.index') }}" class="py-2 text-sm font-medium text-lumut transition-colors hover:text-tinta">Katalog</a>
                <a href="{{ route('home') }}#cara-pesan" class="py-2 text-sm font-medium text-lumut transition-colors hover:text-tinta">Cara pesan</a>
                <a href="{{ route('home') }}#tentang" class="py-2 text-sm font-medium text-lumut transition-colors hover:text-tinta">Tentang</a>
                <a href="{{ route('cart.index') }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-garis bg-white px-4 text-sm font-semibold text-tinta transition-colors hover:border-tinta" aria-label="Keranjang belanja ({{ $cartItemCount }} item)">
                    <span>Keranjang</span>
                    @if ($cartItemCount > 0)
                        <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-sambal px-1.5 py-0.5 text-xs font-bold text-white">{{ $cartItemCount }}</span>
                    @endif
                </a>
                <a href="{{ route('home') }}#kontak" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-tinta px-5 text-sm font-semibold text-kertas transition-colors hover:bg-daun">Kontak</a>
            </nav>

            <div class="flex items-center gap-2 md:hidden">
                <a href="{{ route('cart.index') }}" class="inline-flex h-11 items-center gap-1.5 rounded-lg border border-garis bg-white px-3 text-sm font-semibold text-tinta" aria-label="Keranjang belanja ({{ $cartItemCount }} item)">
                    <span>Keranjang</span>
                    @if ($cartItemCount > 0)
                        <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-sambal px-1.5 py-0.5 text-xs font-bold text-white">{{ $cartItemCount }}</span>
                    @endif
                </a>

                <button
                    type="button"
                    data-mobile-menu-toggle
                    aria-expanded="false"
                    aria-controls="mobile-primary-nav"
                    aria-label="Buka menu navigasi"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-garis text-tinta transition-colors hover:border-tinta"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 7.5h16.5M3.75 12h16.5m-16.5 4.5h16.5" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <nav id="mobile-primary-nav" aria-label="Navigasi Seluler" class="hidden border-t border-garis bg-kertas md:hidden">
        <div class="mx-auto max-w-7xl px-5 pb-6 pt-2 sm:px-8">
            <ul class="divide-y divide-garis">
                <li><a href="{{ route('catalog.index') }}" class="flex min-h-14 items-center font-display text-2xl font-bold tracking-[-0.02em] text-tinta">Katalog</a></li>
                <li><a href="{{ route('cart.index') }}" class="flex min-h-14 items-center justify-between font-display text-2xl font-bold tracking-[-0.02em] text-tinta">
                    <span>Keranjang</span>
                    @if ($cartItemCount > 0)
                        <span class="rounded-full bg-sambal px-2.5 py-0.5 font-sans text-sm font-bold text-white">{{ $cartItemCount }}</span>
                    @endif
                </a></li>
                <li><a href="{{ route('home') }}#cara-pesan" class="flex min-h-14 items-center font-display text-2xl font-bold tracking-[-0.02em] text-tinta">Cara pesan</a></li>
                <li><a href="{{ route('home') }}#tentang" class="flex min-h-14 items-center font-display text-2xl font-bold tracking-[-0.02em] text-tinta">Tentang</a></li>
            </ul>
            <a href="{{ route('home') }}#kontak" class="mt-4 flex min-h-12 items-center justify-center rounded-lg bg-tinta text-sm font-semibold text-kertas">Kontak</a>
        </div>
    </nav>
</header>
