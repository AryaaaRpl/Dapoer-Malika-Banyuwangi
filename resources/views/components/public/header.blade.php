@php
    $showAdminReturn = session('admin_public_preview') === true
        && \App\Http\Middleware\EnsureAdminAuthorized::isAuthorized(auth()->user());
@endphp

@if ($showAdminReturn)
    <div class="on-dark bg-tinta text-white border-b border-white/10">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-5 py-2 text-xs sm:px-8">
            <span class="font-medium text-white/80">Mode pratinjau tampilan publik dari panel pengelola</span>
            <a
                href="{{ route('admin.dashboard') }}"
                class="inline-flex items-center gap-1.5 rounded-full bg-sambal px-3 py-1 font-semibold text-white transition-colors hover:bg-sambal-dark"
            >
                <x-icon name="layout-dashboard" class="h-3.5 w-3.5" />
                <span>Kembali ke Dashboard</span>
            </a>
        </div>
    </div>
@endif

<header class="sticky top-0 z-40 border-b border-garis bg-kartu/95 backdrop-blur-md">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <div class="flex h-16 items-center justify-between gap-6 sm:h-[76px]">
            <a href="{{ route('home') }}" class="group inline-flex min-w-0 items-center gap-3" aria-label="Dapoer Malika Banyuwangi, beranda">
                <img
                    src="{{ asset('images/logo-dapoer-malika.png') }}"
                    alt=""
                    width="36"
                    height="36"
                    class="h-8 w-8 shrink-0 rounded-lg object-contain sm:h-9 sm:w-9"
                >
                <span class="min-w-0">
                    <span class="block truncate font-display text-xl font-bold leading-none tracking-[-0.02em] text-tinta transition-colors group-hover:text-sambal sm:text-[1.45rem]">Dapoer Malika</span>
                    <span class="hidden text-[10px] font-semibold uppercase tracking-[0.16em] text-lumut sm:block sm:mt-1">Banyuwangi</span>
                </span>
            </a>

            {{-- Desktop Navigation: Strictly 3 links (Beranda, Menu, Katalog Harga) --}}
            <nav aria-label="Navigasi Utama" class="hidden items-center gap-9 text-sm font-semibold md:flex">
                <a
                    href="{{ route('home') }}"
                    @if (request()->routeIs('home')) aria-current="page" @endif
                    class="relative inline-flex min-h-11 items-center text-tinta/75 transition-colors hover:text-tinta aria-[current=page]:text-sambal aria-[current=page]:after:absolute aria-[current=page]:after:inset-x-0 aria-[current=page]:after:bottom-2 aria-[current=page]:after:h-[2px] aria-[current=page]:after:rounded-full aria-[current=page]:after:bg-sambal"
                >
                    Beranda
                </a>
                <a
                    href="{{ route('catalog.index') }}"
                    @if (request()->routeIs('catalog.index') || request()->routeIs('products.show')) aria-current="page" @endif
                    class="relative inline-flex min-h-11 items-center text-tinta/75 transition-colors hover:text-tinta aria-[current=page]:text-sambal aria-[current=page]:after:absolute aria-[current=page]:after:inset-x-0 aria-[current=page]:after:bottom-2 aria-[current=page]:after:h-[2px] aria-[current=page]:after:rounded-full aria-[current=page]:after:bg-sambal"
                >
                    Menu
                </a>
                <a
                    href="{{ route('home') }}#katalog-harga"
                    class="relative inline-flex min-h-11 items-center text-tinta/75 transition-colors hover:text-tinta"
                >
                    Katalog Harga
                </a>
            </nav>

            <button
                type="button"
                data-mobile-menu-toggle
                aria-expanded="false"
                aria-controls="mobile-primary-nav"
                aria-label="Buka menu navigasi"
                class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-garis bg-kartu text-tinta transition-colors hover:border-tinta md:hidden"
            >
                <x-icon name="menu" class="h-5 w-5" />
            </button>
        </div>
    </div>

    {{-- Mobile Navigation Drawer --}}
    <nav id="mobile-primary-nav" aria-label="Navigasi Seluler" class="hidden border-t border-garis bg-kartu text-tinta md:hidden">
        <div class="mx-auto max-w-7xl px-5 py-3">
            <ul class="divide-y divide-garis">
                <li>
                    <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif class="flex min-h-12 items-center justify-between font-display text-lg font-bold text-tinta transition-colors hover:text-sambal aria-[current=page]:text-sambal">
                        <span>Beranda</span>
                        <x-icon name="arrow-right" class="h-4 w-4 text-lumut" />
                    </a>
                </li>
                <li>
                    <a href="{{ route('catalog.index') }}" @if (request()->routeIs('catalog.index') || request()->routeIs('products.show')) aria-current="page" @endif class="flex min-h-12 items-center justify-between font-display text-lg font-bold text-tinta transition-colors hover:text-sambal aria-[current=page]:text-sambal">
                        <span>Menu</span>
                        <x-icon name="arrow-right" class="h-4 w-4 text-lumut" />
                    </a>
                </li>
                <li>
                    <a href="{{ route('home') }}#katalog-harga" class="flex min-h-12 items-center justify-between font-display text-lg font-bold text-tinta transition-colors hover:text-sambal">
                        <span>Katalog Harga</span>
                        <x-icon name="arrow-right" class="h-4 w-4 text-lumut" />
                    </a>
                </li>
            </ul>
        </div>
    </nav>
</header>
