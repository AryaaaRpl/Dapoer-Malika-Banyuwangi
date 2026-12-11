@php
    $mapsUrl = 'https://maps.app.goo.gl/2Gwn7VtTb2xL79jr6?g_st=aw';
    $mapsEmbedUrl = 'https://maps.google.com/maps?q=Dapur+Malika,+Jl.+Kuntulan+No.298,+Lingkungan+Karang+Ase,+Bakungan,+Kec.+Glagah,+Kabupaten+Banyuwangi,+Jawa+Timur+68431&hl=id&z=16&output=embed';
@endphp

<footer class="on-dark bg-tinta text-white">
    <div class="mx-auto max-w-7xl px-5 pb-10 pt-14 sm:px-8 sm:pt-16">
        <div class="grid grid-cols-1 gap-10 border-b border-white/15 pb-10 lg:grid-cols-12 lg:items-start">
            <div class="lg:col-span-5">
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

                <div class="mt-5 flex items-start gap-2.5 text-sm leading-relaxed text-white/75">
                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-sambal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7-4.35-7-10a7 7 0 1 1 14 0c0 5.65-7 10-7 10Z" />
                        <circle cx="12" cy="11" r="2.5" />
                    </svg>
                    <p>Jl. Kuntulan No. 298, Lingkungan Karang Ase, Bakungan, Kec. Glagah, Kabupaten Banyuwangi, Jawa Timur 68431</p>
                </div>
            </div>

            <nav aria-label="Navigasi Footer" class="lg:col-span-3">
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-white/50">Navigasi</p>
                <ul class="mt-3 flex flex-wrap gap-x-7 gap-y-1 text-sm font-medium text-white/80 lg:flex-col lg:gap-x-0">
                    <li><a href="{{ route('home') }}" class="inline-flex min-h-11 items-center transition-colors hover:text-white">Beranda</a></li>
                    <li><a href="{{ route('catalog.index') }}" class="inline-flex min-h-11 items-center transition-colors hover:text-white">Menu</a></li>
                    <li><a href="{{ route('home') }}#katalog-harga" class="inline-flex min-h-11 items-center transition-colors hover:text-white">Katalog Harga</a></li>
                    <li><a href="{{ route('cart.index') }}" class="inline-flex min-h-11 items-center transition-colors hover:text-white">Keranjang</a></li>
                </ul>
            </nav>

            <div class="lg:col-span-4">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-white/50">Lokasi Kami</p>
                    <a
                        href="{{ $mapsUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-9 items-center gap-1.5 text-xs font-semibold text-white/85 transition-colors hover:text-white"
                    >
                        <span>Buka di Google Maps</span>
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 17 17 7M9 7h8v8" />
                        </svg>
                    </a>
                </div>
                <div class="mt-2 overflow-hidden rounded-xl border border-white/15 bg-white/5">
                    <iframe
                        src="{{ $mapsEmbedUrl }}"
                        title="Peta Lokasi Dapoer Malika Banyuwangi"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        allowfullscreen
                        class="block h-48 w-full border-0 sm:h-52"
                    ></iframe>
                </div>
            </div>
        </div>

        <div class="mt-6 flex flex-col gap-2 text-xs text-white/55 sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ date('Y') }} Dapoer Malika Banyuwangi. Seluruh hak cipta dilindungi.</p>
            <p>Harga &amp; ketersediaan dikelola langsung oleh pengelola.</p>
        </div>
    </div>
</footer>
