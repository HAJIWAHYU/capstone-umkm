<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('Verifikasi email') }}</h1>
        <p class="mt-1 text-sm text-gray-500">{{ __('Klik tautan verifikasi yang kami kirim ke email Anda. Belum menerima email? Kirim ulang di bawah.') }}</p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <x-alert type="success" class="mb-5" :message="__('Tautan verifikasi baru telah dikirim ke email yang Anda daftarkan.')" />
    @endif

    <div class="space-y-2">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <x-primary-button class="w-full">
                {{ __('Kirim ulang email verifikasi') }}
            </x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="btn-ghost w-full">
                {{ __('Keluar') }}
            </button>
        </form>
    </div>
</x-guest-layout>
