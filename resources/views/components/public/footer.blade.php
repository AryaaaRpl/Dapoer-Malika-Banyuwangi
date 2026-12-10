<footer class="on-dark bg-tinta text-kertas">
    <div class="mx-auto max-w-7xl px-5 pb-10 pt-12 sm:px-8 sm:pt-16">
        <div class="grid grid-cols-1 gap-8 border-b border-kertas/15 pb-10 md:grid-cols-12 md:items-end">
            <div class="md:col-span-7">
                <p class="font-display text-[clamp(2.25rem,6vw,4rem)] font-extrabold leading-[0.98] tracking-[-0.03em] text-kertas">Dapoer Malika</p>
                <p class="mt-3 max-w-sm text-sm leading-relaxed text-kertas/75">
                    Etalase produk resmi dari Banyuwangi. Pemesanan melalui WhatsApp.
                </p>
            </div>

            <nav aria-label="Navigasi Footer" class="md:col-span-5 md:justify-self-end">
                <ul class="flex flex-wrap gap-x-7 gap-y-1 text-sm font-medium text-kertas/85">
                    <li><a href="{{ route('catalog.index') }}" class="inline-flex min-h-11 items-center transition-colors hover:text-kunyit">Katalog</a></li>
                    <li><a href="{{ route('cart.index') }}" class="inline-flex min-h-11 items-center transition-colors hover:text-kunyit">Keranjang</a></li>
                    <li><a href="{{ route('home') }}#cara-pesan" class="inline-flex min-h-11 items-center transition-colors hover:text-kunyit">Cara pesan</a></li>
                    <li><a href="{{ route('home') }}#tentang" class="inline-flex min-h-11 items-center transition-colors hover:text-kunyit">Tentang</a></li>
                    <li><a href="{{ route('home') }}#kontak" class="inline-flex min-h-11 items-center transition-colors hover:text-kunyit">Kontak</a></li>
                </ul>
            </nav>
        </div>

        <p class="mt-6 text-xs text-kertas/65">&copy; {{ date('Y') }} Dapoer Malika Banyuwangi. Seluruh hak cipta dilindungi.</p>
    </div>
</footer>
