<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 — Akses Dibatasi | Kebun Sayur</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23008236' stroke-width='2'><path d='M12 21c0-6 3-10 8-11-1 6-4 9-8 11Z'/><path d='M12 21C8 19 5 16 4 10c5 1 8 5 8 11Z'/></svg>">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-brand-50/50 p-4 font-sans text-brand-950 antialiased">
    <div class="card w-full max-w-md p-8 text-center shadow-lg">
        <span class="mx-auto grid size-16 place-items-center rounded-2xl bg-amber-50 text-warning">
            <svg viewBox="0 0 24 24" class="size-8" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
            </svg>
        </span>

        <h1 class="mt-5 text-2xl font-extrabold tracking-tight text-brand-950">Akses Dibatasi (403)</h1>
        <p class="mt-2 text-sm leading-relaxed text-brand-900/70">
            {{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses untuk membuka halaman ini.' }}
        </p>

        @auth
            <div class="mt-4 rounded-xl border border-brand-100 bg-white p-3 text-xs text-brand-900/80">
                Masuk sebagai: <span class="font-bold text-brand-950">{{ auth()->user()->name }}</span>
                <span class="ml-1 rounded bg-brand-100 px-1.5 py-0.5 text-[11px] font-semibold text-brand-950">
                    {{ auth()->user()->roleLabel() }}
                </span>
            </div>
        @endauth

        <div class="mt-6 flex flex-col gap-2.5 sm:flex-row">
            <a href="{{ route('landing') }}" class="btn-ghost flex-1 justify-center !py-2.5">
                Halaman Depan
            </a>

            @auth
                <form method="POST" action="{{ route('logout') }}" class="flex-1">
                    @csrf
                    <button type="submit" class="btn-primary w-full justify-center !py-2.5">
                        Keluar Akun
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn-primary flex-1 justify-center !py-2.5">
                    Masuk
                </a>
            @endauth
        </div>
    </div>
</body>
</html>
