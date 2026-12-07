<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Admin — Dapoer Malika Banyuwangi</title>
    <meta name="robots" content="noindex, nofollow">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col justify-center bg-kertas font-sans text-tinta antialiased px-5 py-12">
    <main class="mx-auto w-full max-w-md rounded-xl border border-garis bg-white p-8 shadow-sm sm:p-10">
        <div class="border-b border-garis pb-6">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-lumut">Panel Pengelola</p>
            <h1 class="mt-2 font-display text-3xl font-extrabold tracking-[-0.03em] text-tinta">
                Dapoer Malika Banyuwangi
            </h1>
            <p class="mt-2 text-sm text-lumut">
                Masuk menggunakan akun pengelola yang telah terdaftar.
            </p>
        </div>

        @if ($errors->any())
            <div role="alert" class="mt-6 rounded-lg border border-sambal bg-sambal/10 px-4 py-3 text-sm font-medium text-tinta">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.store') }}" class="mt-6 space-y-5" novalidate>
            @csrf

            <div>
                <label for="email" class="block text-xs font-semibold uppercase tracking-[0.16em] text-lumut">
                    Email
                </label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="email"
                    class="mt-2 block w-full rounded-lg border border-garis bg-kertas px-3.5 py-2.5 text-sm text-tinta focus:border-daun focus:outline-none focus-visible:ring-2 focus-visible:ring-sambal"
                >
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold uppercase tracking-[0.16em] text-lumut">
                    Kata Sandi
                </label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    class="mt-2 block w-full rounded-lg border border-garis bg-kertas px-3.5 py-2.5 text-sm text-tinta focus:border-daun focus:outline-none focus-visible:ring-2 focus-visible:ring-sambal"
                >
            </div>

            <div class="flex items-center gap-2.5">
                <input
                    id="remember"
                    name="remember"
                    type="checkbox"
                    value="1"
                    class="h-4 w-4 rounded border-garis text-daun focus:ring-sambal"
                >
                <label for="remember" class="text-sm text-lumut">Ingat sesi saya</label>
            </div>

            <button
                type="submit"
                class="inline-flex min-h-12 w-full items-center justify-center rounded-lg bg-daun px-6 text-xs font-semibold uppercase tracking-[0.18em] text-kertas transition-colors hover:bg-sambal focus:outline-none focus-visible:ring-2 focus-visible:ring-sambal"
            >
                Masuk
            </button>
        </form>
    </main>
</body>
</html>
