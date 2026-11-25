<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('Lupa kata sandi') }}</h1>
        <p class="mt-1 text-sm text-gray-500">{{ __('Masukkan email Anda, kami akan mengirim tautan untuk mengatur ulang kata sandi.') }}</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block w-full" type="email" name="email" :value="old('email')" required autofocus placeholder="nama@email.com" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <x-primary-button class="w-full">
            {{ __('Kirim tautan reset') }}
        </x-primary-button>

        @if (Route::has('login'))
            <p class="text-center text-sm">
                <a class="link" href="{{ route('login') }}">{{ __('Kembali ke halaman masuk') }}</a>
            </p>
        @endif
    </form>
</x-guest-layout>
