<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') — Dapoer Malika Banyuwangi</title>
    <meta name="robots" content="noindex, nofollow">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="adm @yield('body-class') min-h-screen font-sans antialiased">
    <a
        href="#admin-main"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-xl focus:bg-tinta focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white"
    >
        Lewati ke konten utama
    </a>

    <div id="admin-sidebar-backdrop" class="adm-backdrop hidden" aria-hidden="true"></div>

    <div class="adm-shell">
        <aside id="admin-sidebar" class="adm-side on-dark" aria-label="Menu Samping Admin">
            <div class="adm-side__head">
                <div class="adm-brand-wrap">
                    <img
                        src="{{ asset('images/logo-dapoer-malika.png') }}"
                        alt=""
                        width="36"
                        height="36"
                        class="adm-brand-logo"
                    >
                    <span class="adm-brand">
                        Dapoer Malika
                        <small>Panel pengelola</small>
                    </span>
                </div>
                <div class="flex items-center gap-1.5">
                    @if (app()->environment('local'))
                        <span class="adm-env">Lokal</span>
                    @endif
                    <button
                        type="button"
                        data-admin-sidebar-close
                        aria-label="Tutup navigasi"
                        class="adm-side__close"
                    >
                        <x-icon name="x" class="h-4 w-4" />
                    </button>
                </div>
            </div>

            @php
                $navGroups = [
                    'Menu Utama' => [
                        ['label' => 'Ringkasan', 'route' => 'admin.dashboard', 'icon' => 'layout-dashboard', 'active' => request()->routeIs('admin.dashboard')],
                        ['label' => 'Produk', 'route' => 'admin.products.index', 'icon' => 'package', 'active' => request()->routeIs('admin.products.*')],
                        ['label' => 'Kategori', 'route' => 'admin.categories.index', 'icon' => 'folder', 'active' => request()->routeIs('admin.categories.*')],
                    ],
                    'Saluran WhatsApp' => [
                        ['label' => 'Template WhatsApp', 'route' => 'admin.whatsapp-templates.index', 'icon' => 'message-square', 'active' => request()->routeIs('admin.whatsapp-templates.*')],
                        ['label' => 'Pengaturan', 'route' => 'admin.whatsapp-settings.index', 'icon' => 'settings', 'active' => request()->routeIs('admin.whatsapp-settings.*')],
                    ],
                ];
                $userName = (string) (auth()->user()?->name ?? 'Admin');
                $initials = collect(preg_split('/\s+/', trim($userName)) ?: ['A'])
                    ->filter()
                    ->take(2)
                    ->map(static fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                    ->implode('');
            @endphp

            <nav aria-label="Navigasi Admin" class="adm-nav">
                @foreach ($navGroups as $groupLabel => $items)
                    <div>
                        <p class="adm-nav__group-label">{{ $groupLabel }}</p>
                        <div class="adm-nav__list">
                            @foreach ($items as $item)
                                <a href="{{ route($item['route']) }}" @if ($item['active']) aria-current="page" @endif>
                                    <span class="adm-nav__icon" aria-hidden="true">
                                        <x-icon :name="$item['icon']" class="h-4 w-4" />
                                    </span>
                                    <span>{{ $item['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>

            <div class="adm-side__foot">
                <div class="adm-profile">
                    <span class="adm-profile__avatar" aria-hidden="true">{{ $initials ?: 'A' }}</span>
                    <p class="adm-side__who">
                        Masuk sebagai
                        <strong>{{ $userName }}</strong>
                    </p>
                </div>

                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="adm-btn adm-btn--onleaf adm-btn--sm">
                        <x-icon name="log-out" class="h-3.5 w-3.5" />
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <div class="adm-main">
            <header class="adm-topbar">
                <div class="adm-topbar__left">
                    <button
                        type="button"
                        data-admin-sidebar-toggle
                        aria-controls="admin-sidebar"
                        aria-expanded="false"
                        aria-label="Buka navigasi admin"
                        class="adm-menu-toggle"
                    >
                        <x-icon name="menu" class="h-5 w-5" />
                    </button>

                    <div class="min-w-0">
                        @hasSection('breadcrumb')
                            <nav aria-label="Breadcrumb" class="adm-breadcrumb">
                                @yield('breadcrumb')
                            </nav>
                        @endif
                        <h1>@yield('heading', 'Dasbor Admin')</h1>
                    </div>
                </div>

                <div class="adm-actions">
                    @yield('header-actions')
                    <a href="{{ route('admin.preview-public') }}" class="adm-btn adm-btn--quiet">
                        <x-icon name="external-link" class="h-4 w-4" />
                        <span>Lihat website publik</span>
                    </a>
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

    <x-ui.confirm-modal />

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
