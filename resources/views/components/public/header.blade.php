@php
    $cartItemCount = $cartItemCount ?? 0;
    $showAdminReturn = session('admin_public_preview') === true
        && \App\Http\Middleware\EnsureAdminAuthorized::isAuthorized(auth()->user());
@endphp

<header class="sticky top-0 z-40 border-b border-garis bg-kertas/95 backdrop-blur-md">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <div class="flex h-16 items-center justify-between gap-4 sm:h-[74px]">
            <a href="{{ route('home') }}" class="group inline-flex min-w-0 items-baseline gap-2" aria-label="Dapoer Malika Banyuwangi, beranda">
                <span class="truncate font-display text-lg font-extrabold leading-none tracking-[-0.03em] text-tinta transition-colors group-hover:text-sambal sm:text-2xl">Dapoer Malika</span>
                <span class="hidden text-xs font-semibold uppercase tracking-[0.12em] text-lumut min-[420px]:inline">Banyuwangi</span>
            </a>

            {{-- Desktop Ledger Navigation --}}
            <nav aria-label="Navigasi Utama" class="hidden items-center gap-7 text-sm font-semibold md:flex">
                <a
                    href="{{ route('catalog.index') }}"
                    @if (request()->routeIs('catalog.index')) aria-current="page" @endif
                    class="inline-flex min-h-11 items-center text-tinta/80 decoration-2 underline-offset-8 transition-colors hover:text-sambal aria-[current=page]:text-sambal aria-[current=page]:underline"
                >
                    Katalog
                </a>
                <a
                    href="{{ route('home') }}#cara-pesan"
                    class="inline-flex min-h-11 items-center text-tinta/80 transition-colors hover:text-sambal"
                >
                    Cara pesan
                </a>
                <a
                    href="{{ route('home') }}#tentang"
                    class="inline-flex min-h-11 items-center text-tinta/80 transition-colors hover:text-sambal"
                >
                    Tentang
                </a>
            </nav>

            <div class="hidden items-center gap-2.5 md:flex">
                <a
                    href="{{ route('cart.index') }}"
                    @if (request()->routeIs('cart.index')) aria-current="page" @endif
                    class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-garis bg-kartu px-4 text-sm font-semibold text-tinta transition-colors hover:border-tinta aria-[current=page]:border-daun aria-[current=page]:bg-daun-soft"
                    aria-label="Keranjang belanja ({{ $cartItemCount }} item)"
                >
                    <x-icon name="shopping-bag" class="h-4 w-4 text-daun" />
                    <span>Keranjang</span>
                    @if ($cartItemCount > 0)
                        <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-sambal px-1.5 py-0.5 text-xs font-bold tabular-nums text-white">{{ $cartItemCount }}</span>
                    @endif
                </a>

                <a
                    href="{{ route('home') }}#kontak"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-daun px-5 text-sm font-semibold text-kertas transition-colors hover:bg-tinta"
                >
                    <x-icon name="message-circle" class="h-4 w-4" />
                    <span>Kontak</span>
                </a>

                @if ($showAdminReturn)
                    <a
                        href="{{ route('admin.dashboard') }}"
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-daun/30 bg-kunyit px-4 text-sm font-semibold text-tinta transition-colors hover:bg-tinta hover:text-kertas"
                    >
                        <x-icon name="layout-dashboard" class="h-4 w-4" />
                        <span>Kembali ke Dashboard</span>
                    </a>
                @endif
            </div>

            <div class="flex shrink-0 items-center gap-2 md:hidden">
                <a
                    href="{{ route('cart.index') }}"
                    class="inline-flex h-10 items-center gap-1.5 rounded-xl border border-garis bg-kartu px-3 text-xs font-semibold text-tinta"
                    aria-label="Keranjang belanja ({{ $cartItemCount }} item)"
                >
                    <x-icon name="shopping-bag" class="h-3.5 w-3.5 text-daun" />
                    <span>Keranjang</span>
                    @if ($cartItemCount > 0)
                        <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-sambal px-1.5 py-0.5 text-[11px] font-bold tabular-nums text-white">{{ $cartItemCount }}</span>
                    @endif
                </a>

                <button
                    type="button"
                    data-mobile-menu-toggle
                    aria-expanded="false"
                    aria-controls="mobile-primary-nav"
                    aria-label="Buka menu navigasi"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-garis bg-kartu text-tinta transition-colors hover:border-tinta"
                >
                    <x-icon name="menu" class="h-5 w-5" />
                </button>
            </div>
        </div>
    </div>

    {{-- Mobile Ledger Drawer --}}
    <nav id="mobile-primary-nav" aria-label="Navigasi Seluler" class="hidden border-t border-garis bg-kartu text-tinta md:hidden">
        <div class="mx-auto max-w-7xl px-5 pb-5 pt-2">
            <ul class="divide-y divide-garis">
                <li>
                    <a href="{{ route('catalog.index') }}" @if (request()->routeIs('catalog.index')) aria-current="page" @endif class="flex min-h-12 items-center justify-between font-display text-lg font-bold tracking-[-0.01em] text-tinta transition-colors hover:text-sambal">
                        <span>Katalog</span>
                        <x-icon name="arrow-right" class="h-4 w-4 text-lumut" />
                    </a>
                </li>
                <li>
                    <a href="{{ route('cart.index') }}" @if (request()->routeIs('cart.index')) aria-current="page" @endif class="flex min-h-12 items-center justify-between font-display text-lg font-bold tracking-[-0.01em] text-tinta transition-colors hover:text-sambal">
                        <span>Keranjang</span>
                        @if ($cartItemCount > 0)
                            <span class="rounded-full bg-sambal px-2.5 py-0.5 font-sans text-xs font-bold tabular-nums text-white">{{ $cartItemCount }}</span>
                        @else
                            <x-icon name="arrow-right" class="h-4 w-4 text-lumut" />
                        @endif
                    </a>
                </li>
                <li>
                    <a href="{{ route('home') }}#cara-pesan" class="flex min-h-12 items-center justify-between font-display text-lg font-bold tracking-[-0.01em] text-tinta transition-colors hover:text-sambal">
                        <span>Cara pesan</span>
                        <x-icon name="arrow-right" class="h-4 w-4 text-lumut" />
                    </a>
                </li>
                <li>
                    <a href="{{ route('home') }}#tentang" class="flex min-h-12 items-center justify-between font-display text-lg font-bold tracking-[-0.01em] text-tinta transition-colors hover:text-sambal">
                        <span>Tentang</span>
                        <x-icon name="arrow-right" class="h-4 w-4 text-lumut" />
                    </a>
                </li>
            </ul>
            <a href="{{ route('home') }}#kontak" class="mt-4 flex min-h-12 items-center justify-center gap-2 rounded-xl bg-sambal text-sm font-semibold text-white transition-colors hover:bg-sambal-dark">
                <x-icon name="message-circle" class="h-4 w-4" />
                <span>Hubungi via WhatsApp</span>
            </a>
            @if ($showAdminReturn)
                <a href="{{ route('admin.dashboard') }}" class="mt-2.5 flex min-h-12 items-center justify-center gap-2 rounded-xl border border-daun/30 bg-kunyit text-sm font-semibold text-tinta transition-colors hover:bg-tinta hover:text-kertas">
                    <x-icon name="layout-dashboard" class="h-4 w-4" />
                    <span>Kembali ke Dashboard</span>
                </a>
            @endif
        </div>
    </nav>
</header>
