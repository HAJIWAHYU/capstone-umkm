<x-card title="Hapus Akun" description="Tindakan ini permanen dan tidak dapat dibatalkan.">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-gray-600 sm:max-w-lg">
            {{ __('Setelah akun dihapus, seluruh data dan sumber daya terkait akan terhapus permanen. Simpan terlebih dahulu data yang ingin Anda pertahankan.') }}
        </p>

        <x-danger-button
            class="shrink-0"
            x-data=""
            x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
        ><x-icon name="trash" /> {{ __('Hapus Akun') }}</x-danger-button>
    </div>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" maxWidth="lg" focusable>
        <form method="post" action="{{ route('profile.destroy') }}">
            @csrf
            @method('delete')

            <div class="p-6">
                <div class="flex items-start gap-4">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-600">
                        <x-icon name="warning" class="h-5 w-5" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-base font-semibold text-gray-900">
                            {{ __('Yakin ingin menghapus akun?') }}
                        </h2>
                        <p class="mt-1 text-sm text-gray-600">
                            {{ __('Seluruh data akun akan terhapus permanen. Masukkan kata sandi Anda untuk mengonfirmasi.') }}
                        </p>

                        <div class="mt-4">
                            <x-input-label for="password" value="{{ __('Kata Sandi') }}" class="sr-only" />

                            <x-text-input
                                id="password"
                                name="password"
                                type="password"
                                class="block w-full"
                                placeholder="{{ __('Kata sandi') }}"
                            />

                            <x-input-error :messages="$errors->userDeletion->get('password')" />
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-2 border-t border-gray-100 bg-gray-50/60 px-6 py-3">
                <x-secondary-button x-on:click="$dispatch('close')">
                    {{ __('Batal') }}
                </x-secondary-button>

                <x-danger-button>
                    {{ __('Hapus Akun') }}
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</x-card>
