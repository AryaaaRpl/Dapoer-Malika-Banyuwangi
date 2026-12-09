<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') — Dapoer Malika Banyuwangi</title>
    <meta name="robots" content="noindex, nofollow">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="adm adm--terracotta @yield('body-class') min-h-screen font-sans antialiased">
    <a
        href="#admin-main"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded focus:bg-daun focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-kertas"
    >
        Lewati ke konten utama
    </a>

    <div class="adm-shell">
        <aside class="adm-side on-dark">
            <div class="adm-side__head">
                <span class="adm-brand">
                    Dapoer Malika
                    <small>Panel pengelola</small>
                </span>
                @if (app()->environment('local'))
                    <span class="adm-env">Lokal</span>
                @endif
            </div>

            @php
                $navItems = [
                    ['label' => 'Ringkasan', 'route' => 'admin.dashboard', 'icon' => 'layout-dashboard', 'active' => request()->routeIs('admin.dashboard')],
                    ['label' => 'Produk', 'route' => 'admin.products.index', 'icon' => 'package', 'active' => request()->routeIs('admin.products.*')],
                    ['label' => 'Kategori', 'route' => 'admin.categories.index', 'icon' => 'folder', 'active' => request()->routeIs('admin.categories.*')],
                    ['label' => 'Template WhatsApp', 'route' => 'admin.whatsapp-templates.index', 'icon' => 'message-square', 'active' => request()->routeIs('admin.whatsapp-templates.*')],
                    ['label' => 'Pengaturan', 'route' => 'admin.whatsapp-settings.index', 'icon' => 'settings', 'active' => request()->routeIs('admin.whatsapp-settings.*')],
                ];
            @endphp

            <nav aria-label="Navigasi Admin" class="adm-nav">
                @foreach ($navItems as $item)
                    <a href="{{ route($item['route']) }}" @if ($item['active']) aria-current="page" @endif>
                        <span class="adm-nav__icon" aria-hidden="true">
                            <x-icon :name="$item['icon']" class="h-4 w-4" />
                        </span>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="adm-side__foot">
                <p class="adm-side__who">
                    Masuk sebagai
                    <strong>{{ auth()->user()?->name ?? 'Admin' }}</strong>
                </p>

                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="adm-btn adm-btn--onleaf adm-btn--sm">Keluar</button>
                </form>
            </div>
        </aside>

        <div class="adm-main">
            <header class="adm-topbar">
                <h1>@yield('heading', 'Dasbor Admin')</h1>
                <div class="adm-actions">
                    @yield('header-actions')
                    <a href="{{ route('admin.preview-public') }}" class="adm-btn adm-btn--quiet">Lihat website publik</a>
                </div>
            </header>

            <main id="admin-main" class="adm-content">
                @if ($errors->any())
                    <div role="alert" class="adm-flash adm-flash--error">
                        <p class="font-semibold">Terdapat kesalahan pada input atau aksi:</p>
                        <ul>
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

    @if (session('status') || session('warning') || $errors->any())
        <div class="adm-toasts" aria-live="polite" aria-atomic="true">
            @if (session('status'))
                <div role="status" class="adm-toast adm-toast--success" data-adm-toast data-toast-duration="4800" style="--toast-duration: 4800ms;">
                    <span class="adm-toast__icon" aria-hidden="true">
                        <x-icon name="check-circle-2" class="h-4 w-4" />
                    </span>
                    <div class="adm-toast__body">
                        <p class="adm-toast__title">Berhasil</p>
                        <p class="adm-toast__msg">{{ session('status') }}</p>
                    </div>
                    <button type="button" class="adm-toast__close" data-adm-toast-close aria-label="Tutup notifikasi">
                        <x-icon name="x" class="h-4 w-4" />
                    </button>
                    <span class="adm-toast__bar" aria-hidden="true"></span>
                </div>
            @endif

            @if (session('warning'))
                <div role="status" class="adm-toast adm-toast--warn" data-adm-toast data-toast-duration="6500" style="--toast-duration: 6500ms;">
                    <span class="adm-toast__icon" aria-hidden="true">
                        <x-icon name="alert-triangle" class="h-4 w-4" />
                    </span>
                    <div class="adm-toast__body">
                        <p class="adm-toast__title">Perhatian</p>
                        <p class="adm-toast__msg">{{ session('warning') }}</p>
                    </div>
                    <button type="button" class="adm-toast__close" data-adm-toast-close aria-label="Tutup notifikasi">
                        <x-icon name="x" class="h-4 w-4" />
                    </button>
                    <span class="adm-toast__bar" aria-hidden="true"></span>
                </div>
            @endif

            @if ($errors->any())
                <div class="adm-toast adm-toast--error" data-adm-toast data-toast-duration="6500" style="--toast-duration: 6500ms;">
                    <span class="adm-toast__icon" aria-hidden="true">
                        <x-icon name="alert-circle" class="h-4 w-4" />
                    </span>
                    <div class="adm-toast__body">
                        <p class="adm-toast__title">Perlu diperiksa</p>
                        <p class="adm-toast__msg">
                            {{ $errors->first() }}
                            @if ($errors->count() > 1)
                                <span class="text-xs text-lumut">(+{{ $errors->count() - 1 }} lainnya)</span>
                            @endif
                        </p>
                    </div>
                    <button type="button" class="adm-toast__close" data-adm-toast-close aria-label="Tutup notifikasi">
                        <x-icon name="x" class="h-4 w-4" />
                    </button>
                    <span class="adm-toast__bar" aria-hidden="true"></span>
                </div>
            @endif
        </div>
    @endif
</body>
</html>
