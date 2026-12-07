<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') — Dapoer Malika Banyuwangi</title>
    <meta name="robots" content="noindex, nofollow">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-kertas font-sans text-tinta antialiased">
    <a
        href="#admin-main"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded focus:bg-daun focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-kertas"
    >
        Lewati ke konten utama
    </a>

    <div class="min-h-screen lg:grid lg:grid-cols-[16rem_1fr]">
        <aside class="border-b border-garis bg-daun text-kertas lg:border-b-0 lg:border-r lg:border-daun-soft/20">
            <div class="flex h-full flex-col justify-between p-5 sm:p-6">
                <div>
                    <div class="flex items-center justify-between gap-3 border-b border-kertas/15 pb-4">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-kunyit">Panel Admin</p>
                            <p class="mt-0.5 font-display text-lg font-extrabold tracking-[-0.02em] text-kertas">Dapoer Malika</p>
                        </div>
                        @if (app()->environment('local'))
                            <span class="rounded bg-kunyit px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-tinta">
                                Lokal
                            </span>
                        @endif
                    </div>

                    <nav aria-label="Navigasi Admin" class="mt-6 space-y-1.5">
                        @php
                            $isOverview = request()->routeIs('admin.dashboard');
                            $isProducts = request()->routeIs('admin.products.*');
                            $isCategories = request()->routeIs('admin.categories.*');
                        @endphp

                        <a
                            href="{{ route('admin.dashboard') }}"
                            @if ($isOverview) aria-current="page" @endif
                            class="flex items-center justify-between rounded-md px-3.5 py-2.5 text-sm font-semibold transition-colors focus-visible:outline-kunyit {{ $isOverview ? 'bg-kertas text-daun' : 'text-kertas/85 hover:bg-kertas/10 hover:text-kertas' }}"
                        >
                            <span>Ringkasan</span>
                        </a>

                        <a
                            href="{{ route('admin.products.index') }}"
                            @if ($isProducts) aria-current="page" @endif
                            class="flex items-center justify-between rounded-md px-3.5 py-2.5 text-sm font-semibold transition-colors focus-visible:outline-kunyit {{ $isProducts ? 'bg-kertas text-daun' : 'text-kertas/85 hover:bg-kertas/10 hover:text-kertas' }}"
                        >
                            <span>Produk</span>
                        </a>

                        <a
                            href="{{ route('admin.categories.index') }}"
                            @if ($isCategories) aria-current="page" @endif
                            class="flex items-center justify-between rounded-md px-3.5 py-2.5 text-sm font-semibold transition-colors focus-visible:outline-kunyit {{ $isCategories ? 'bg-kertas text-daun' : 'text-kertas/85 hover:bg-kertas/10 hover:text-kertas' }}"
                        >
                            <span>Kategori</span>
                        </a>

                        @foreach (['Template WhatsApp', 'Pengaturan'] as $pendingNav)
                            <span
                                aria-disabled="true"
                                class="flex items-center justify-between rounded-md px-3.5 py-2.5 text-sm font-medium text-kertas/65"
                            >
                                <span>{{ $pendingNav }}</span>
                                <span class="rounded border border-kertas/20 px-1.5 py-0.5 text-[10px] uppercase tracking-wider text-kertas/75">
                                    Segera
                                </span>
                            </span>
                        @endforeach
                    </nav>
                </div>

                <div class="mt-8 border-t border-kertas/15 pt-4">
                    <p class="text-xs text-kertas/75">Masuk sebagai</p>
                    <p class="mt-0.5 truncate text-sm font-semibold text-kertas">{{ auth()->user()?->name ?? 'Admin' }}</p>

                    <form method="POST" action="{{ route('admin.logout') }}" class="mt-3">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex min-h-10 w-full items-center justify-center rounded-md border border-kertas/30 bg-kertas/10 px-4 text-xs font-semibold uppercase tracking-[0.14em] text-kertas transition-colors hover:border-sambal hover:bg-sambal focus-visible:outline-kunyit"
                        >
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="flex min-w-0 flex-col">
            <header class="border-b border-garis bg-daun-soft/50 px-5 py-4 sm:px-8">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-lumut">@yield('eyebrow', 'Dasbor Operasional')</p>
                        <h1 class="mt-0.5 font-display text-2xl font-extrabold tracking-[-0.03em] text-tinta sm:text-3xl">
                            @yield('heading', 'Dasbor Admin')
                        </h1>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        @yield('header-actions')
                        <a
                            href="{{ route('home') }}"
                            class="inline-flex min-h-10 items-center justify-center rounded-md border border-garis bg-kertas px-4 text-xs font-semibold uppercase tracking-[0.12em] text-tinta transition-colors hover:border-daun hover:bg-daun-soft"
                        >
                            Lihat Halaman Publik
                        </a>
                    </div>
                </div>
            </header>

            <main id="admin-main" class="flex-1 space-y-6 px-5 py-8 sm:px-8">
                @if (session('status'))
                    <div role="status" class="rounded-lg border border-daun/30 bg-daun-soft px-4 py-3 text-sm font-medium text-daun">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div role="alert" class="rounded-lg border border-sambal bg-sambal/10 px-4 py-3 text-sm text-tinta">
                        <p class="font-semibold">Terdapat kesalahan pada input atau aksi:</p>
                        <ul class="mt-1 list-disc space-y-0.5 pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
