<x-guest-layout>
    <x-auth-session-status class="mb-5" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-1.5 block w-full" type="email" name="email" :value="old('email')"
                          placeholder="nama@sekolah.sch.id" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <x-primary-button class="w-full">Kirim tautan atur ulang</x-primary-button>
    </form>

    <p class="mt-6 border-t border-rule pt-5 text-center text-sm text-slate-600">
        <a href="{{ route('login') }}" class="font-medium text-brand hover:text-brand-dark hover:underline">Kembali ke halaman masuk</a>
    </p>
</x-guest-layout>
