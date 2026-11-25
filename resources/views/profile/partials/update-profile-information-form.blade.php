<x-card title="Informasi Profil" description="Perbarui nama dan alamat email akun Anda.">
    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="space-y-5">
        @csrf
        @method('patch')

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="name" :value="__('Nama')" />
                <x-text-input id="name" name="name" type="text" class="block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
                <x-input-error :messages="$errors->get('name')" />
            </div>

            <div>
                <x-input-label for="email" :value="__('Email')" />
                <x-text-input id="email" name="email" type="email" class="block w-full" :value="old('email', $user->email)" required autocomplete="username" />
                <x-input-error :messages="$errors->get('email')" />
            </div>
        </div>

        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                <p>
                    {{ __('Alamat email Anda belum terverifikasi.') }}
                    <button form="send-verification" class="link font-medium">
                        {{ __('Kirim ulang email verifikasi.') }}
                    </button>
                </p>

                @if (session('status') === 'verification-link-sent')
                    <p class="mt-2 font-medium text-emerald-700">
                        {{ __('Tautan verifikasi baru telah dikirim ke email Anda.') }}
                    </p>
                @endif
            </div>
        @endif

        <div class="flex items-center justify-end gap-3 border-t border-gray-100 pt-5">
            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="inline-flex items-center gap-1 text-sm text-emerald-600"
                ><x-icon name="check" class="h-4 w-4" /> {{ __('Tersimpan.') }}</p>
            @endif

            <x-primary-button>{{ __('Simpan') }}</x-primary-button>
        </div>
    </form>
</x-card>
