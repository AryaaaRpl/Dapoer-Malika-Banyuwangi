@php
    $cartItemCount = $cartItemCount ?? 0;
    $showAdminReturn = session('admin_public_preview') === true
        && \App\Http\Middleware\EnsureAdminAuthorized::isAuthorized(auth()->user());
@endphp

<header class="pointer-events-none sticky top-0 z-40 px-3 py-2.5 sm:px-8 sm:py-4">
    <div class="pointer-events-auto mx-auto max-w-7xl rounded-[42px] border border-white/25 bg-[rgba(11,28,19,0.72)] px-4 shadow-[0_12px_30px_rgba(0,13,6,0.24)] backdrop-blur-xl sm:px-8">
        <div class="flex h-14 items-center justify-between gap-3 sm:h-[74px] sm:gap-4">
            <a href="{{ route('home') }}" class="group inline-flex min-w-0 items-baseline gap-1.5 sm:gap-2" aria-label="Dapoer Malika Banyuwangi, beranda">
                <span class="truncate font-display text-lg font-extrabold leading-none tracking-[-0.03em] text-white sm:text-2xl">Dapoer Malika</span>
                <span class="hidden text-sm font-medium leading-none text-white/75 min-[420px]:inline">Banyuwangi</span>
            </a>

            {{-- Center Glass Nav Pill Bar (white text on translucent glass) --}}
            <nav aria-label="Navigasi Utama" class="hidden items-center md:flex">
                <div class="inline-flex items-center gap-1 rounded-full border border-white/20 bg-white/10 p-1.5 text-sm font-medium text-white shadow-[inset_0_1px_0_rgba(255,255,255,0.18)] backdrop-blur-md">
                    <a
                        href="{{ route('catalog.index') }}"
                        @if (request()->routeIs('catalog.index')) aria-current="page" @endif
                        class="rounded-full px-4 py-1.5 text-white/90 transition-colors hover:bg-white/15 hover:text-white aria-[current=page]:bg-white/20 aria-[current=page]:text-white"
                    >
                        Katalog
                    </a>
                    <a
                        href="{{ route('home') }}#cara-pesan"
                        class="rounded-full px-4 py-1.5 text-white/90 transition-colors hover:bg-white/15 hover:text-white"
                    >
                        Cara pesan
                    </a>
                    <a
                        href="{{ route('home') }}#tentang"
                        class="rounded-full px-4 py-1.5 text-white/90 transition-colors hover:bg-white/15 hover:text-white"
                    >
                        Tentang
                    </a>
                </div>
            </nav>

            <div class="hidden items-center gap-2.5 md:flex">
                <a href="{{ route('cart.index') }}" @if (request()->routeIs('cart.index')) aria-current="page" @endif class="inline-flex min-h-11 items-center gap-2 rounded-full border border-white/20 bg-white px-4 text-sm font-semibold text-tinta transition-colors hover:bg-kertas" aria-label="Keranjang belanja ({{ $cartItemCount }} item)">
                    <x-icon name="shopping-bag" class="h-4 w-4 text-daun" />
                    <span>Keranjang</span>
                    @if ($cartItemCount > 0)
                        <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-sambal px-1.5 py-0.5 text-xs font-bold text-white">{{ $cartItemCount }}</span>
                    @endif
                </a>
                <a href="{{ route('home') }}#kontak" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-full border border-white/20 bg-tinta/90 px-5 text-sm font-semibold text-kertas transition-colors hover:border-white/40 hover:bg-daun">
                    <x-icon name="message-circle" class="h-4 w-4" />
                    <span>Kontak</span>
                </a>
                @if ($showAdminReturn)
                    <a href="{{ route('admin.dashboard') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-full border border-kunyit/60 bg-kunyit/15 px-4 text-sm font-semibold text-kunyit transition-colors hover:bg-kunyit hover:text-tinta">
                        <x-icon name="layout-dashboard" class="h-4 w-4" />
                        <span>Kembali ke Dashboard</span>
                    </a>
                @endif
            </div>

            <div class="flex shrink-0 items-center gap-2 md:hidden">
                <a href="{{ route('cart.index') }}" class="inline-flex h-10 items-center gap-1.5 rounded-full border border-white/20 bg-white/95 px-3.5 text-xs font-semibold text-tinta shadow-sm" aria-label="Keranjang belanja ({{ $cartItemCount }} item)">
                    <x-icon name="shopping-bag" class="h-3.5 w-3.5 text-daun" />
                    <span>Keranjang</span>
                    @if ($cartItemCount > 0)
                        <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-sambal px-1.5 py-0.5 text-[11px] font-bold text-white">{{ $cartItemCount }}</span>
                    @endif
                </a>

                <button
                    type="button"
                    data-mobile-menu-toggle
                    aria-expanded="false"
                    aria-controls="mobile-primary-nav"
                    aria-label="Buka menu navigasi"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-white/25 bg-white/10 text-white backdrop-blur-md transition-colors hover:bg-white/20"
                >
                    <x-icon name="menu" class="h-5 w-5" />
                </button>
            </div>
        </div>
    </div>

    {{-- Mobile Dark-Glass Floating Drawer --}}
    <nav id="mobile-primary-nav" aria-label="Navigasi Seluler" class="pointer-events-auto mx-auto mt-2.5 hidden max-w-7xl rounded-[28px] border border-white/20 bg-[rgba(11,28,19,0.92)] text-white shadow-[0_20px_48px_rgba(0,13,6,0.42)] backdrop-blur-xl md:hidden">
        <div class="px-5 pb-5 pt-2">
            <ul class="divide-y divide-white/10">
                <li>
                    <a href="{{ route('catalog.index') }}" @if (request()->routeIs('catalog.index')) aria-current="page" @endif class="flex min-h-13 items-center justify-between font-display text-xl font-bold tracking-[-0.02em] text-white transition-colors hover:text-kunyit">
                        <span>Katalog</span>
                        <span class="text-sm font-sans text-white/50" aria-hidden="true">&rarr;</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('cart.index') }}" @if (request()->routeIs('cart.index')) aria-current="page" @endif class="flex min-h-13 items-center justify-between font-display text-xl font-bold tracking-[-0.02em] text-white transition-colors hover:text-kunyit">
                        <span>Keranjang</span>
                        @if ($cartItemCount > 0)
                            <span class="rounded-full bg-sambal px-2.5 py-0.5 font-sans text-xs font-bold text-white">{{ $cartItemCount }}</span>
                        @else
                            <span class="text-sm font-sans text-white/50" aria-hidden="true">&rarr;</span>
                        @endif
                    </a>
                </li>
                <li>
                    <a href="{{ route('home') }}#cara-pesan" class="flex min-h-13 items-center justify-between font-display text-xl font-bold tracking-[-0.02em] text-white transition-colors hover:text-kunyit">
                        <span>Cara pesan</span>
                        <span class="text-sm font-sans text-white/50" aria-hidden="true">&rarr;</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('home') }}#tentang" class="flex min-h-13 items-center justify-between font-display text-xl font-bold tracking-[-0.02em] text-white transition-colors hover:text-kunyit">
                        <span>Tentang</span>
                        <span class="text-sm font-sans text-white/50" aria-hidden="true">&rarr;</span>
                    </a>
                </li>
            </ul>
            <a href="{{ route('home') }}#kontak" class="mt-4 flex min-h-12 items-center justify-center gap-2 rounded-full border border-white/15 bg-[rgba(215,38,30,0.82)] text-sm font-semibold text-white transition-colors hover:bg-sambal">
                <x-icon name="message-circle" class="h-4 w-4" />
                <span>Hubungi via WhatsApp</span>
            </a>
            @if ($showAdminReturn)
                <a href="{{ route('admin.dashboard') }}" class="mt-2.5 flex min-h-12 items-center justify-center gap-2 rounded-full border border-kunyit/60 bg-kunyit/15 text-sm font-semibold text-kunyit transition-colors hover:bg-kunyit hover:text-tinta">
                    <x-icon name="layout-dashboard" class="h-4 w-4" />
                    <span>Kembali ke Dashboard</span>
                </a>
            @endif
        </div>
    </nav>
</header>
