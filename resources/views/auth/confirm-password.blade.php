<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('Konfirmasi kata sandi') }}</h1>
        <p class="mt-1 text-sm text-gray-500">{{ __('Ini area aman. Masukkan kata sandi Anda untuk melanjutkan.') }}</p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf

        <!-- Password -->
        <div>
            <x-input-label for="password" :value="__('Kata sandi')" />

            <x-text-input id="password" class="block w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" />
        </div>

        <x-primary-button class="w-full">
            {{ __('Konfirmasi') }}
        </x-primary-button>
    </form>
</x-guest-layout>
