<header class="sticky top-0 z-40 border-b border-garis bg-kertas/95">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <div class="flex h-16 items-center justify-between gap-6 sm:h-20">
            <a href="{{ route('home') }}" class="group inline-flex items-baseline gap-2" aria-label="Dapoer Malika Banyuwangi, beranda">
                <span class="font-display text-xl font-extrabold leading-none tracking-[-0.03em] text-daun sm:text-2xl">Dapoer Malika</span>
                <span class="hidden text-sm font-medium leading-none text-lumut min-[400px]:inline">Banyuwangi</span>
            </a>

            <nav aria-label="Navigasi Utama" class="hidden items-center gap-8 md:flex">
                <a href="#produk" class="py-2 text-sm font-medium text-lumut transition-colors hover:text-tinta">Katalog</a>
                <a href="#cara-pesan" class="py-2 text-sm font-medium text-lumut transition-colors hover:text-tinta">Cara pesan</a>
                <a href="#tentang" class="py-2 text-sm font-medium text-lumut transition-colors hover:text-tinta">Tentang</a>
                <a href="#kontak" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-tinta px-5 text-sm font-semibold text-kertas transition-colors hover:bg-daun">Kontak</a>
            </nav>

            <button
                type="button"
                data-mobile-menu-toggle
                aria-expanded="false"
                aria-controls="mobile-primary-nav"
                aria-label="Buka menu navigasi"
                class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-garis text-tinta transition-colors hover:border-tinta md:hidden"
            >
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 7.5h16.5M3.75 12h16.5m-16.5 4.5h16.5" />
                </svg>
            </button>
        </div>
    </div>

    <nav id="mobile-primary-nav" aria-label="Navigasi Seluler" class="hidden border-t border-garis bg-kertas md:hidden">
        <div class="mx-auto max-w-7xl px-5 pb-6 pt-2 sm:px-8">
            <ul class="divide-y divide-garis">
                <li><a href="#produk" class="flex min-h-14 items-center font-display text-2xl font-bold tracking-[-0.02em] text-tinta">Katalog</a></li>
                <li><a href="#cara-pesan" class="flex min-h-14 items-center font-display text-2xl font-bold tracking-[-0.02em] text-tinta">Cara pesan</a></li>
                <li><a href="#tentang" class="flex min-h-14 items-center font-display text-2xl font-bold tracking-[-0.02em] text-tinta">Tentang</a></li>
            </ul>
            <a href="#kontak" class="mt-4 flex min-h-12 items-center justify-center rounded-lg bg-tinta text-sm font-semibold text-kertas">Kontak</a>
        </div>
    </nav>
</header>
