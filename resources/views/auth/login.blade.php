<x-guest-layout heading="Masuk ke AutoGrade" description="Masukkan email dan kata sandi akun Anda.">
    <x-auth-session-status class="mb-5" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-1.5 block w-full" type="email" name="email" :value="old('email')"
                          placeholder="nama@sekolah.sch.id" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <div>
            <div class="flex items-center justify-between gap-3">
                <x-input-label for="password" value="Kata sandi" />

                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}"
                       class="text-xs font-medium text-brand hover:text-brand-dark hover:underline">
                        Lupa kata sandi?
                    </a>
                @endif
            </div>

            <div class="relative mt-1.5">
                <x-text-input id="password" class="block w-full pr-11" type="password" name="password"
                              placeholder="••••••••" required autocomplete="current-password" />

                <button type="button" id="toggle-password"
                        class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-lg text-slate-400 transition hover:text-ink"
                        aria-label="Tampilkan kata sandi" aria-pressed="false" tabindex="-1">
                    <svg id="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                    <svg id="eye-closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="hidden">
                        <path d="M3 3l18 18"/>
                        <path d="M10.6 5.2A10.9 10.9 0 0 1 12 5c6.5 0 10 7 10 7a17.6 17.6 0 0 1-3.3 4.1"/>
                        <path d="M6.4 6.6C3.8 8.3 2 12 2 12s3.5 7 10 7a10.6 10.6 0 0 0 4-.8"/>
                    </svg>
                </button>
            </div>

            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <label for="remember_me" class="flex cursor-pointer select-none items-center gap-2 text-sm text-slate-600">
            <input id="remember_me" type="checkbox" name="remember"
                   class="h-4 w-4 rounded border-rule text-brand focus:ring-brand/30">
            Ingat saya
        </label>

        <x-primary-button class="w-full">Masuk</x-primary-button>
    </form>

    @if (Route::has('register'))
        <p class="mt-6 border-t border-rule pt-5 text-center text-sm text-slate-600">
            Belum punya akun?
            <a href="{{ route('register') }}" class="font-medium text-brand hover:text-brand-dark hover:underline">Daftar</a>
        </p>
    @endif

    <script>
        (function () {
            const input = document.getElementById('password');
            const tombol = document.getElementById('toggle-password');
            const buka = document.getElementById('eye-open');
            const tutup = document.getElementById('eye-closed');

            if (!input || !tombol) return;

            tombol.addEventListener('click', function () {
                const tampil = input.type === 'password';
                input.type = tampil ? 'text' : 'password';
                buka.classList.toggle('hidden', tampil);
                tutup.classList.toggle('hidden', !tampil);
                tombol.setAttribute('aria-pressed', tampil ? 'true' : 'false');
                tombol.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                input.focus({ preventScroll: true });
            });
        })();
    </script>
</x-guest-layout>
