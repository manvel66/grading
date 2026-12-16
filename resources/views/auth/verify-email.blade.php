<x-guest-layout>
    @if (session('status') == 'verification-link-sent')
        <div class="mb-5 rounded-lg border border-[#B7E1C1] bg-[#F2FBF4] px-3.5 py-2.5 text-sm font-medium text-[#1E6B3A]">
            Tautan verifikasi baru sudah dikirim ke email yang Anda daftarkan.
        </div>
    @endif

    <div class="space-y-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button class="w-full">Kirim ulang email verifikasi</x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                    class="w-full rounded-lg border border-rule bg-white px-4 py-2.5 text-sm font-semibold text-ink transition hover:bg-paper">
                Keluar
            </button>
        </form>
    </div>
</x-guest-layout>
