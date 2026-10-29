<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-2xl text-gray-800 dark:text-gray-100 leading-tight">
                    {{ __('Pendaftaran Anggota (Mitra Titip Jual)') }}
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('Tambah profil produsen titip jual baru ke dalam ekosistem UMKM.') }}
                </p>
            </div>
            <a href="{{ route('members.index') }}" class="text-xs font-semibold text-gray-600 dark:text-gray-300 hover:text-gray-900 underline">
                &larr; {{ __('Kembali ke Daftar Anggota') }}
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 sm:p-8">
                <form method="POST" action="{{ route('members.store') }}" class="space-y-6">
                    @csrf

                    <!-- Kode Anggota -->
                    <div>
                        <x-input-label for="member_code" :value="__('Kode Anggota (Unik)')" />
                        <x-text-input id="member_code" name="member_code" type="text" class="mt-1 block w-full font-mono uppercase" :value="old('member_code', $suggestedCode)" required autofocus />
                        <x-input-error class="mt-2" :messages="$errors->get('member_code')" />
                        <p class="text-xs text-gray-400 mt-1">{{ __('Contoh: MBR-001, MBR-002.') }}</p>
                    </div>

                    <!-- Nama Anggota -->
                    <div>
                        <x-input-label for="name" :value="__('Nama Mitra / Nama Usaha')" />
                        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required placeholder="Misal: Dapur Berkah Sari" />
                        <x-input-error class="mt-2" :messages="$errors->get('name')" />
                    </div>

                    <!-- Telepon / WhatsApp -->
                    <div>
                        <x-input-label for="phone" :value="__('Nomor Telepon / WhatsApp')" />
                        <x-text-input id="phone" name="phone" type="text" class="mt-1 block w-full" :value="old('phone')" placeholder="Misal: 081234567890" />
                        <x-input-error class="mt-2" :messages="$errors->get('phone')" />
                    </div>

                    <!-- Alamat -->
                    <div>
                        <x-input-label for="address" :value="__('Alamat Domisili / Tempat Produksi')" />
                        <textarea id="address" name="address" rows="3" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm" placeholder="Alamat lengkap usaha mitra...">{{ old('address') }}</textarea>
                        <x-input-error class="mt-2" :messages="$errors->get('address')" />
                    </div>

                    <!-- Status Keaktifan -->
                    <div class="flex items-center gap-3 pt-2">
                        <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', '1') == '1' ? 'checked' : '' }} class="rounded border-gray-300 dark:border-gray-700 text-indigo-600 focus:ring-indigo-500">
                        <label for="is_active" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ __('Anggota berstatus aktif dan dapat menitipkan produk konsinyasi') }}
                        </label>
                    </div>

                    <!-- Tombol Aksi -->
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
                        <a href="{{ route('members.index') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition">
                            {{ __('Batal') }}
                        </a>
                        <x-primary-button>
                            {{ __('Simpan Data Anggota') }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
