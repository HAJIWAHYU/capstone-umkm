<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('Daftar Akun Mitra') }}</h1>
        <p class="mt-1 text-sm text-gray-500">{{ __('Isi profil mitra dan data login Anda. Kode mitra dibuat otomatis oleh sistem.') }}</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <!-- Nama Mitra / Usaha -->
        <div>
            <x-input-label for="name" :value="__('Nama Mitra / Usaha *')" />
            <x-text-input id="name" class="block w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" placeholder="Contoh: Ibu Siti / Dapur Berkah" />
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <!-- Nomor WhatsApp / HP -->
        <div>
            <x-input-label for="phone" :value="__('Nomor WhatsApp / HP')" />
            <x-text-input id="phone" class="block w-full" type="text" name="phone" :value="old('phone')" autocomplete="tel" placeholder="Contoh: 081234567890" />
            <x-input-error :messages="$errors->get('phone')" />
        </div>

        <!-- Alamat -->
        <div>
            <x-input-label for="address" :value="__('Alamat Domisili / Tempat Usaha')" />
            <textarea id="address" name="address" rows="2" class="form-textarea" placeholder="Contoh: Jl. Kenanga No. 12, RT 01/02...">{{ old('address') }}</textarea>
            <x-input-error :messages="$errors->get('address')" />
        </div>

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email Login *')" />
            <x-text-input id="email" class="block w-full" type="email" name="email" :value="old('email')" required autocomplete="username" placeholder="nama@email.com" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <!-- Password -->
        <div>
            <x-input-label for="password" :value="__('Kata sandi *')" />
            <x-text-input id="password" class="block w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password"
                            placeholder="Minimal 8 karakter" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <!-- Confirm Password -->
        <div>
            <x-input-label for="password_confirmation" :value="__('Ulangi kata sandi *')" />
            <x-text-input id="password_confirmation" class="block w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password"
                            placeholder="Ketik ulang kata sandi" />
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>

        <x-primary-button class="w-full">
            {{ __('Daftar Sekarang') }}
        </x-primary-button>

        <p class="text-center text-sm text-gray-500">
            {{ __('Sudah punya akun?') }}
            <a class="link" href="{{ route('login') }}">{{ __('Masuk') }}</a>
        </p>
    </form>
</x-guest-layout>
