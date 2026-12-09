<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Admin — Dapoer Malika Banyuwangi</title>
    <meta name="robots" content="noindex, nofollow">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="adm adm--terracotta font-sans antialiased">
    <div class="adm-login">
        <div class="adm-login__brand on-dark" aria-hidden="true">
            <p>Dapoer<br>Malika<br>Banyuwangi</p>
        </div>

        <main class="adm-login__form">
            <div class="w-full max-w-sm">
                <h1 class="adm-h2">Masuk ke panel pengelola</h1>
                <p class="adm-lede">Gunakan akun pengelola yang sudah terdaftar.</p>

                @if ($errors->any())
                    <div role="alert" class="adm-flash adm-flash--error" style="margin-top: 1.5rem; margin-bottom: 0;">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.login.store') }}" class="adm-stack" style="margin-top: 1.5rem;" novalidate>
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

                    <button type="submit" class="adm-btn adm-btn--primary adm-btn--block">Masuk</button>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
