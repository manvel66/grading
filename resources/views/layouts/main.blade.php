<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'AutoGrade') · AutoGrade</title>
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
        .btn{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;border-radius:.5rem;padding:.5rem 1rem;font-size:.875rem;font-weight:600;border:1px solid transparent;cursor:pointer;transition:background .15s,border-color .15s;text-decoration:none}
        .btn:focus-visible,a:focus-visible,summary:focus-visible{outline:2px solid var(--brand);outline-offset:2px}
        .btn:disabled{opacity:.55;cursor:not-allowed}
        .btn-primary{background:var(--brand);color:#fff}.btn-primary:hover:not(:disabled){background:var(--brand-dark)}
        .btn-ghost{background:#fff;border-color:var(--rule);color:var(--ink)}.btn-ghost:hover{background:var(--paper)}
        .btn-danger{background:#fff;border-color:#f3c7c1;color:#b8362a}.btn-danger:hover{background:#fdf1ef}
        .field{width:100%;border:1px solid var(--rule);border-radius:.5rem;background:#fff;padding:.5rem .75rem;font-size:.9rem;color:var(--ink)}
        .field:focus{outline:none;border-color:var(--brand);box-shadow:0 0 0 3px rgba(46,79,163,.18)}
        .card{background:#fff;border:1px solid var(--rule);border-radius:.75rem}
        .ruled{line-height:32px;padding:6px 14px 6px 22px;border:1px solid var(--rule);border-left:3px solid #E8A09A;border-radius:.5rem;background-color:#fff;
            background-image:repeating-linear-gradient(transparent,transparent 31px,#D3DEF2 31px,#D3DEF2 32px);background-attachment:local;font-size:1rem;resize:vertical;width:100%}
        .ruled:focus{outline:none;border-color:var(--brand);border-left-color:#E8A09A;box-shadow:0 0 0 3px rgba(46,79,163,.15)}
        .seg{height:6px;flex:1;border-radius:9999px;background:var(--rule);transition:background .2s}.seg.on{background:var(--brand)}
        details>summary{list-style:none;cursor:pointer}details>summary::-webkit-details-marker{display:none}
        details[open] .chev{transform:rotate(180deg)}
        @media (prefers-reduced-motion:reduce){*{transition:none!important;animation:none!important}}
    </style>
</head>
<body class="min-h-screen antialiased">
<header class="sticky top-0 z-30 border-b border-rule bg-white/90 backdrop-blur">
    <div class="mx-auto flex h-14 max-w-6xl items-center justify-between px-4 sm:px-6">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
            <svg width="26" height="22" viewBox="0 0 26 22" aria-hidden="true">
                <rect x="0" y="16" width="4" height="6" rx="1" fill="#B8362A"/><rect x="5.5" y="12" width="4" height="10" rx="1" fill="#C9621A"/>
                <rect x="11" y="8" width="4" height="14" rx="1" fill="#E3B02A"/><rect x="16.5" y="4" width="4" height="18" rx="1" fill="#4F8A2B"/>
                <rect x="22" y="0" width="4" height="22" rx="1" fill="#1F7A4D"/>
            </svg>
            <span class="font-display text-lg font-bold tracking-tight">AutoGrade</span>
        </a>
        <div class="flex items-center gap-3 text-sm">
            <span class="hidden sm:inline text-slate-600">{{ auth()->user()->name }}</span>
            <span class="rounded-full bg-brand-soft px-2.5 py-0.5 text-xs font-semibold text-brand">{{ auth()->user()->role === 'teacher' ? 'Guru' : 'Siswa' }}</span>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="rounded-md px-2 py-1 font-medium text-slate-600 hover:bg-paper hover:text-ink">Keluar</button>
            </form>
        </div>
    </div>
</header>

<main class="mx-auto px-4 py-8 sm:px-6 @yield('width', 'max-w-6xl')">
    @if(session('ok'))
        <div role="status" class="mb-5 flex items-start gap-2 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-900">
            <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-7.5 7.5a1 1 0 01-1.4 0L3.3 9.7a1 1 0 111.4-1.4l3.8 3.8 6.8-6.8a1 1 0 011.4 0z" clip-rule="evenodd"/></svg>
            {{ session('ok') }}
        </div>
    @endif
    @if(session('error') || $errors->any())
        <div role="alert" class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
            @if(session('error')) <div>{{ session('error') }}</div> @endif
            @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </div>
    @endif
    @yield('content')
</main>
</body>
</html>
