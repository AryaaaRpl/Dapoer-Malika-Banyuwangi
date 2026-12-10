<footer class="on-dark bg-tinta text-white">
    <div class="mx-auto max-w-7xl px-5 pb-10 pt-14 sm:px-8 sm:pt-16">
        <div class="grid grid-cols-1 gap-10 border-b border-white/15 pb-10 md:grid-cols-12 md:items-end">
            <div class="md:col-span-6">
                <div class="flex items-center gap-3">
                    <img
                        src="{{ asset('images/logo-dapoer-malika.png') }}"
                        alt=""
                        width="40"
                        height="40"
                        class="h-10 w-10 rounded-xl bg-white object-contain p-1"
                    >
                    <div>
                        <p class="font-display text-2xl font-bold leading-tight tracking-[-0.02em] text-white sm:text-3xl">Dapoer Malika</p>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-white/60">Banyuwangi</p>
                    </div>
                </div>
                <p class="mt-4 max-w-md text-sm leading-relaxed text-white/70">
                    Kuliner &amp; katering khas Banyuwangi. Pilihan menu harian, nasi kotak, prasmanan, hingga tumpeng dengan harga resmi dan konfirmasi langsung melalui WhatsApp.
                </p>
            </div>

            <nav aria-label="Navigasi Footer" class="md:col-span-6 md:justify-self-end">
                <ul class="flex flex-wrap gap-x-7 gap-y-1 text-sm font-medium text-white/80">
                    <li><a href="{{ route('home') }}" class="inline-flex min-h-11 items-center transition-colors hover:text-white">Beranda</a></li>
                    <li><a href="{{ route('catalog.index') }}" class="inline-flex min-h-11 items-center transition-colors hover:text-white">Menu</a></li>
                    <li><a href="{{ route('home') }}#katalog-harga" class="inline-flex min-h-11 items-center transition-colors hover:text-white">Katalog Harga</a></li>
                    <li><a href="{{ route('cart.index') }}" class="inline-flex min-h-11 items-center transition-colors hover:text-white">Keranjang</a></li>
                </ul>
            </nav>
        </div>

        <div class="mt-6 flex flex-col gap-2 text-xs text-white/55 sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ date('Y') }} Dapoer Malika Banyuwangi. Seluruh hak cipta dilindungi.</p>
            <p>Harga &amp; ketersediaan dikelola langsung oleh pengelola.</p>
        </div>
    </div>
</footer>
