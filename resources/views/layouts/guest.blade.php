@props([
    'title' => null,
    'heading' => null,
    'description' => null,
])

@php
    $rute = request()->route()?->getName();

    $judulHalaman = $title ?? match (true) {
        $rute === 'register' => 'Daftar',
        $rute === 'password.request', $rute === 'password.reset' => 'Atur ulang sandi',
        $rute === 'password.confirm' => 'Konfirmasi sandi',
        $rute === 'verification.notice' => 'Verifikasi email',
        default => 'Masuk',
    };

    $kepala = $heading ?? match (true) {
        $rute === 'register' => 'Buat akun baru',
        $rute === 'password.request' => 'Lupa kata sandi',
        $rute === 'password.reset' => 'Atur ulang kata sandi',
        $rute === 'password.confirm' => 'Konfirmasi kata sandi',
        $rute === 'verification.notice' => 'Verifikasi email Anda',
        default => 'Masuk ke AutoGrade',
    };

    $keterangan = $description ?? match (true) {
        $rute === 'register' => 'Isi data di bawah untuk mulai mengerjakan ujian.',
        $rute === 'password.request' => 'Masukkan email Anda, kami kirimkan tautan untuk membuat kata sandi baru.',
        $rute === 'password.reset' => 'Buat kata sandi baru untuk akun Anda.',
        $rute === 'password.confirm' => 'Masukkan kata sandi Anda untuk melanjutkan.',
        $rute === 'verification.notice' => 'Klik tautan verifikasi yang kami kirim ke email Anda.',
        default => 'Masukkan email dan kata sandi akun Anda.',
    };
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $judulHalaman }} · AutoGrade</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {theme: {extend: {
            fontFamily: {
                display: ['"Bricolage Grotesque"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                sans: ['"Instrument Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
            },
            colors: {ink: '#1B2A41', paper: '#F4F6F3', rule: '#DDE3DC', brand: {DEFAULT: '#2E4FA3', dark: '#233D82', soft: '#E8EDF8'}},
        }}}
    </script>
    <style>
        :root{--ink:#1B2A41;--paper:#F4F6F3;--rule:#DDE3DC;--brand:#2E4FA3;--brand-dark:#233D82}
        body{font-family:'Instrument Sans',system-ui,sans-serif;background:var(--paper);color:var(--ink)}
        ::selection{background:#DCE6FA}
        .auth-form input[type=checkbox]{accent-color:var(--brand)}
        .auth-form input:-webkit-autofill{-webkit-text-fill-color:var(--ink);-webkit-box-shadow:0 0 0 1000px #fff inset}
        .auth-form a:focus-visible,.auth-form button:focus-visible{outline:2px solid var(--brand);outline-offset:2px}
        @media (prefers-reduced-motion:reduce){*{transition:none!important;animation:none!important}}
    </style>
</head>
<body class="min-h-screen antialiased">
    <div class="relative flex min-h-screen flex-col items-center justify-center px-5 py-10 sm:py-14">
        <div class="pointer-events-none absolute inset-x-0 top-0 h-72 bg-gradient-to-b from-brand-soft/70 via-brand-soft/20 to-transparent" aria-hidden="true"></div>

        <div class="relative w-full max-w-[400px]">
            <a href="{{ url('/') }}" class="mb-6 flex items-center justify-center gap-2.5">
                <svg width="24" height="20" viewBox="0 0 26 22" aria-hidden="true">
                    <rect x="0" y="16" width="4" height="6" rx="1" fill="#E5675A"/><rect x="5.5" y="12" width="4" height="10" rx="1" fill="#E88A4A"/>
                    <rect x="11" y="8" width="4" height="14" rx="1" fill="#E3B02A"/><rect x="16.5" y="4" width="4" height="18" rx="1" fill="#7CBB4F"/>
                    <rect x="22" y="0" width="4" height="22" rx="1" fill="#3FB27A"/>
                </svg>
                <span class="font-display text-lg font-bold tracking-tight">AutoGrade</span>
            </a>

            <div class="rounded-2xl border border-rule bg-white p-6 shadow-[0_1px_2px_rgba(27,42,65,.04),0_18px_40px_-24px_rgba(27,42,65,.25)] sm:p-8">
                <div class="mb-6">
                    <h1 class="font-display text-2xl font-bold leading-tight">{{ $kepala }}</h1>
                    <p class="mt-1.5 text-sm leading-relaxed text-slate-600">{{ $keterangan }}</p>
                </div>

                <div class="auth-form">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>
</body>
</html>
