<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Admin — Dapoer Malika Banyuwangi</title>
    <meta name="robots" content="noindex, nofollow">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="adm font-sans antialiased">
    <div class="adm-login">
        <div class="adm-login__brand on-dark" aria-hidden="true">
            <img src="{{ asset('images/tentang-banyuwangi.png') }}" alt="" class="adm-login__bg">
            <div class="adm-login__scrim"></div>

            <div class="relative z-10 flex items-center gap-3">
                <img
                    src="{{ asset('images/logo-dapoer-malika.png') }}"
                    alt=""
                    width="44"
                    height="44"
                    class="h-11 w-11 rounded-xl bg-white object-contain p-1"
                >
                <div>
                    <span class="block font-display text-lg font-bold text-white">Dapoer Malika</span>
                    <span class="block text-xs font-medium text-white/65">Banyuwangi</span>
                </div>
            </div>

            <div class="relative z-10 my-10">
                <p class="font-display text-[clamp(2.25rem,4.5vw,3.5rem)] font-bold leading-[1.06] tracking-[-0.02em] text-white">
                    Kelola Etalase<br>Kuliner Anda.
                </p>
                <p class="mt-4 max-w-md text-sm leading-relaxed text-white/80 sm:text-base">
                    Satu ruang kendali terpusat untuk mengelola daftar menu, kategori hidangan, galeri foto, nomor WhatsApp resmi, dan template pesan otomatis.
                </p>
            </div>

            <div class="relative z-10 flex flex-wrap items-center gap-3 border-t border-white/15 pt-5 text-xs text-white/70">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3 py-1 font-semibold text-white">
                    <span class="h-1.5 w-1.5 rounded-full bg-sambal"></span>
                    Portal Pengelola Resmi
                </span>
                <span>&copy; {{ date('Y') }} Dapoer Malika Banyuwangi</span>
            </div>
        </div>

        <main class="adm-login__form">
            <div class="adm-login__card">
                <div class="mb-6">
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.1em] text-sambal">
                        <x-icon name="lock" class="h-3.5 w-3.5" />
                        <span>Akses Administrator</span>
                    </span>
                    <h1 class="mt-2 font-display text-2xl font-bold tracking-[-0.02em] text-tinta sm:text-3xl">
                        Masuk ke panel pengelola
                    </h1>
                    <p class="mt-1.5 text-sm text-lumut">
                        Gunakan akun pengelola yang sudah terdaftar.
                    </p>
                </div>

                @if ($errors->any())
                    <div role="alert" class="adm-flash adm-flash--error" style="margin-bottom: 1.25rem;">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.login.store') }}" class="adm-stack" novalidate data-loading-form>
                    @csrf

                    <div>
                        <label for="email" class="adm-label">Email</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="email"
                            placeholder="Contoh: admin@dapoermalika.id"
                            class="adm-input"
                        >
                    </div>

                    <div>
                        <label for="password" class="adm-label">Kata sandi</label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            autocomplete="current-password"
                            placeholder="Masukkan kata sandi akun admin"
                            class="adm-input"
                        >
                    </div>

                    <label class="adm-check">
                        <input id="remember" name="remember" type="checkbox" value="1">
                        Ingat sesi saya
                    </label>

                    <button type="submit" class="adm-btn adm-btn--primary adm-btn--block" style="min-height: 2.75rem;">
                        <span>Masuk</span>
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </button>
                </form>

                <div class="mt-6 border-t border-garis pt-4 text-center">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-lumut transition-colors hover:text-sambal">
                        <x-icon name="arrow-left" class="h-3.5 w-3.5" />
                        <span>Kembali ke website publik</span>
                    </a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
