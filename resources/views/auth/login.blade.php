<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('Masuk ke akun Anda') }}</h1>
        <p class="mt-1 text-sm text-gray-500">{{ __('Gunakan email dan kata sandi yang terdaftar.') }}</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="nama@email.com" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <!-- Password -->
        <div>
            <div class="mb-1.5 flex items-center justify-between">
                <x-input-label for="password" :value="__('Kata sandi')" class="!mb-0" />
                @if (Route::has('password.request'))
                    <a class="link text-xs" href="{{ route('password.request') }}">
                        {{ __('Lupa kata sandi?') }}
                    </a>
                @endif
            </div>

            <x-text-input id="password" class="block w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password"
                            placeholder="••••••••" />

            <x-input-error :messages="$errors->get('password')" />
        </div>

        <!-- Remember Me -->
        <label for="remember_me" class="flex cursor-pointer items-center gap-2">
            <input id="remember_me" type="checkbox" class="form-checkbox" name="remember">
            <span class="text-sm text-gray-600">{{ __('Ingat saya') }}</span>
        </label>

        <x-primary-button class="w-full">
            {{ __('Masuk') }}
        </x-primary-button>
    </form>

    @if (Route::has('register'))
        <p class="mt-5 text-center text-sm text-gray-600">
            {{ __('Belum punya akun?') }}
            <a href="{{ route('register') }}" class="link">{{ __('Daftar di sini') }}</a>
        </p>
    @endif
</x-guest-layout>
