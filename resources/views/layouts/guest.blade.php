<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ request()->routeIs('register') ? 'Daftar' : 'Masuk' }} · AutoGrade</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {theme: {extend: {fontFamily: {
            display: ['"Bricolage Grotesque"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
            sans: ['"Instrument Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif']}}}}
    </script>
    <style>
        body{font-family:'Instrument Sans',system-ui,sans-serif;background:#F4F6F3;color:#1B2A41}
        .auth-form input[type=email],.auth-form input[type=password],.auth-form input[type=text]{border-radius:.5rem;border:1px solid #DDE3DC;padding:.55rem .75rem;width:100%}
        .auth-form input:focus{outline:none;border-color:#2E4FA3;box-shadow:0 0 0 3px rgba(46,79,163,.18)}
        .auth-form button[type=submit]{background:#2E4FA3!important;border-radius:.5rem!important;text-transform:none!important;letter-spacing:0!important;font-size:.9rem!important;padding:.6rem 1.1rem!important}
        .auth-form button[type=submit]:hover{background:#233D82!important}
        .auth-form label,.auth-form a{font-size:.875rem}
        .auth-form a{color:#2E4FA3}
    </style>
</head>
<body class="min-h-screen antialiased lg:grid lg:grid-cols-2">
    <aside class="hidden flex-col justify-between bg-[#1B2A41] p-12 text-white lg:flex">
        <div class="flex items-center gap-2.5">
            <svg width="26" height="22" viewBox="0 0 26 22" aria-hidden="true">
                <rect x="0" y="16" width="4" height="6" rx="1" fill="#E5675A"/><rect x="5.5" y="12" width="4" height="10" rx="1" fill="#E88A4A"/>
                <rect x="11" y="8" width="4" height="14" rx="1" fill="#E3B02A"/><rect x="16.5" y="4" width="4" height="18" rx="1" fill="#7CBB4F"/>
                <rect x="22" y="0" width="4" height="22" rx="1" fill="#3FB27A"/>
            </svg>
            <span class="font-display text-xl font-bold">AutoGrade</span>
        </div>
        <div>
            <h1 class="font-display text-4xl font-bold leading-tight">Nilai jawaban uraian dengan rubrik yang jelas.</h1>
            <p class="mt-4 max-w-md text-slate-300">Guru menulis rubrik skor 0 sampai 4. AI menilai tiap jawaban siswa sesuai rubrik itu, guru menentukan nilai akhirnya.</p>
            <ul class="mt-10 max-w-md space-y-3 text-sm">
                @foreach([[0,'#E5675A','#fff','Kosong atau salah total'],[1,'#E88A4A','#fff','Sebagian kecil benar'],[2,'#E3B02A','#1B2A41','Benar tapi kurang lengkap'],[3,'#7CBB4F','#1B2A41','Hampir lengkap'],[4,'#3FB27A','#1B2A41','Lengkap dan tepat']] as [$n,$bg,$fg,$t])
                    <li class="flex items-center gap-3">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full font-display font-bold" style="background:{{ $bg }};color:{{ $fg }}">{{ $n }}</span>
                        <span class="text-slate-200">{{ $t }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
        <p class="text-xs text-slate-400">Contoh rubrik skor 0–4</p>
    </aside>

    <main class="flex min-h-screen items-center justify-center px-5 py-10">
        <div class="w-full max-w-sm">
            <h2 class="font-display text-3xl font-bold">{{ request()->routeIs('register') ? 'Buat akun' : 'Masuk ke AutoGrade' }}</h2>
            <p class="mb-6 mt-1 text-sm text-slate-600">
                {{ request()->routeIs('register') ? 'Isi data di bawah untuk mulai mengerjakan ujian.' : 'Masukkan email dan kata sandi Anda.' }}
            </p>
            <div class="auth-form rounded-xl border border-[#DDE3DC] bg-white p-6">
                {{ $slot }}
            </div>
        </div>
    </main>
</body>
</html>
