<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Lapak: :name', ['name' => $lapak->lapak_name]) }}"
                       description="{{ __('Informasi cabang penjualan UMKM dan daftar admin kasir bertugas.') }}"
                       :back="$user->can('viewAny', App\Models\Lapak::class) ? route('lapaks.index') : route('dashboard')">
            @can('update', $lapak)
                <x-slot name="actions">
                    <a href="{{ route('lapaks.edit', $lapak) }}" class="btn-secondary">
                        <x-icon name="pencil" /> {{ __('Ubah Lapak') }}
                    </a>
                </x-slot>
            @endcan
        </x-page-header>
    </x-slot>

    <div class="max-w-4xl space-y-6">
        {{-- Informasi Lapak --}}
        <x-card>
            <div class="flex items-start gap-4">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-600">
                    <x-icon name="store" class="h-5 w-5" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm text-gray-500">{{ __('Nama Lapak') }}</p>
                    <h2 class="mt-0.5 text-lg font-semibold text-gray-900">{{ $lapak->lapak_name }}</h2>
                </div>
                <x-status-badge :status="$lapak->is_active ? 'AKTIF' : 'NONAKTIF'" />
            </div>

            <dl class="dl mt-4 border-t border-gray-100">
                <div class="dl-row">
                    <dt>{{ __('Alamat') }}</dt>
                    <dd>{{ $lapak->address ?: 'Pusat Distribusi UMKM' }}</dd>
                </div>
                <div class="dl-row">
                    <dt>{{ __('Ongkos Kirim') }}</dt>
                    <dd>
                        @if ($lapak->use_shipping)
                            <span class="badge-info">{{ __('Menggunakan Tarif Ongkir') }}</span>
                        @else
                            <span class="badge-neutral">{{ __('Bebas Ongkir (Rp 0)') }}</span>
                        @endif
                    </dd>
                </div>
                <div class="dl-row">
                    <dt>{{ __('Input Stok Masuk') }}</dt>
                    <dd>
                        @if ($lapak->allow_direct_consignment)
                            <span class="badge-info">{{ __('Langsung di Lapak (Admin Lapak)') }}</span>
                        @else
                            <span class="badge-neutral">{{ __('Diantar ke Pusat (Admin Base)') }}</span>
                        @endif
                    </dd>
                </div>
            </dl>
        </x-card>

        @if ($user->isAdminLapak())
            <x-alert type="success"
                     title="{{ __('Penugasan Sah') }}"
                     message="{{ __('Akun Anda memiliki akses resmi untuk mencatat penjualan di lapak ini.') }}" />
        @endif

        @can('manageAdmins', $lapak)
            {{-- Daftar Admin Lapak Bertugas --}}
            <x-card title="{{ __('Admin Lapak Bertugas') }}" description="{{ __('Daftar akun kasir yang ditugaskan di lapak ini.') }}" :padding="false">
                <div class="table-wrap" x-data="{ resetUserId: {{ old('reset_user_id') ? (int) old('reset_user_id') : 'null' }} }">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>{{ __('Nama & Email') }}</th>
                                <th>{{ __('Masa Tugas') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th><span class="sr-only">{{ __('Aksi') }}</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($assignments as $assignment)
                                <tr>
                                    <td>
                                        <div class="font-medium text-gray-900">{{ $assignment->user?->name ?? '-' }}</div>
                                        <div class="text-xs text-gray-500">{{ $assignment->user?->email ?? '-' }}</div>
                                    </td>
                                    <td class="text-sm text-gray-700">
                                        {{ $assignment->start_date?->format('d/m/Y') ?? '-' }}
                                        &ndash;
                                        {{ $assignment->end_date ? $assignment->end_date->format('d/m/Y') : __('Seterusnya') }}
                                    </td>
                                    <td>
                                        <x-status-badge :status="$assignment->is_active ? 'AKTIF' : 'NONAKTIF'" />
                                    </td>
                                    <td class="text-right">
                                        <div class="flex flex-wrap justify-end gap-1.5">
                                            @if ($assignment->user)
                                                <button type="button"
                                                        @click="resetUserId = (resetUserId === {{ $assignment->user->id }} ? null : {{ $assignment->user->id }})"
                                                        class="btn-ghost btn-sm">
                                                    {{ __('Ubah Sandi') }}
                                                </button>
                                            @endif
                                            <form method="POST" action="{{ route('lapaks.admins.toggle', [$lapak, $assignment]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn-ghost btn-sm">
                                                    {{ $assignment->is_active ? __('Nonaktifkan') : __('Aktifkan') }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                @if ($assignment->user)
                                    <tr x-show="resetUserId === {{ $assignment->user->id }}" x-cloak class="bg-gray-50">
                                        <td colspan="4" class="!p-4">
                                            <form method="POST" action="{{ route('lapaks.admins.password', [$lapak, $assignment->user]) }}" class="space-y-4">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="reset_user_id" value="{{ $assignment->user->id }}">

                                                <div class="flex items-center justify-between gap-2 border-b border-gray-200 pb-2">
                                                    <p class="text-sm font-semibold text-gray-900">
                                                        {{ __('Ubah Kata Sandi: :name', ['name' => $assignment->user->name]) }}
                                                    </p>
                                                    <button type="button" @click="resetUserId = null" class="btn-ghost btn-sm">{{ __('Tutup') }}</button>
                                                </div>

                                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                                    <div>
                                                        <x-input-label for="reset_password_{{ $assignment->user->id }}" :value="__('Kata Sandi Baru *')" />
                                                        <x-text-input id="reset_password_{{ $assignment->user->id }}" name="password" type="password" required placeholder="Minimal 8 karakter" />
                                                        @if (old('reset_user_id') == $assignment->user->id)
                                                            <x-input-error :messages="$errors->get('password')" />
                                                        @endif
                                                    </div>
                                                    <div>
                                                        <x-input-label for="reset_password_confirmation_{{ $assignment->user->id }}" :value="__('Ulangi Kata Sandi Baru *')" />
                                                        <x-text-input id="reset_password_confirmation_{{ $assignment->user->id }}" name="password_confirmation" type="password" required placeholder="Ketik ulang kata sandi baru" />
                                                    </div>
                                                </div>

                                                <div class="flex justify-end gap-2">
                                                    <button type="button" @click="resetUserId = null" class="btn-secondary btn-sm">{{ __('Batal') }}</button>
                                                    <x-primary-button class="btn-sm">{{ __('Simpan Sandi Baru') }}</x-primary-button>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                @endif
                            @empty
                                <tr>
                                    <td colspan="4" class="!p-0">
                                        <x-empty-state icon="users"
                                                       title="{{ __('Belum ada admin lapak') }}"
                                                       description="{{ __('Tambahkan akun admin lapak baru atau pilih admin yang sudah ada di bawah ini.') }}" />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>

            {{-- Form Tambah / Tugaskan Admin Lapak --}}
            <form method="POST"
                  action="{{ route('lapaks.admins.store', $lapak) }}"
                  x-data="{ mode: '{{ old('mode', 'new') }}' }">
                @csrf

                <x-card title="{{ __('Tambah atau Tugaskan Admin Lapak') }}" description="{{ __('Buat akun login Admin Lapak baru atau tugaskan admin yang sudah terdaftar.') }}">
                    <div class="space-y-5">
                        {{-- Pilihan Mode --}}
                        <div class="flex flex-wrap gap-4">
                            <label class="flex cursor-pointer items-center gap-2 text-sm font-medium text-gray-900">
                                <input type="radio" name="mode" value="new" x-model="mode" class="text-brand-600 focus:ring-brand-500">
                                <span>{{ __('Buat Akun Admin Baru') }}</span>
                            </label>
                            <label class="flex cursor-pointer items-center gap-2 text-sm font-medium text-gray-900">
                                <input type="radio" name="mode" value="existing" x-model="mode" class="text-brand-600 focus:ring-brand-500">
                                <span>{{ __('Pilih Admin yang Sudah Ada') }}</span>
                            </label>
                        </div>

                        {{-- Mode: Akun Baru --}}
                        <div x-show="mode === 'new'" class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div>
                                <x-input-label for="name" :value="__('Nama Admin Lapak *')" />
                                <x-text-input id="name" name="name" type="text" :value="old('name')" x-bind:required="mode === 'new'" placeholder="Contoh: Budi Kasir" />
                                <x-input-error :messages="$errors->get('name')" />
                            </div>

                            <div>
                                <x-input-label for="email" :value="__('Email Login *')" />
                                <x-text-input id="email" name="email" type="email" :value="old('email')" x-bind:required="mode === 'new'" placeholder="Contoh: budi.lapak@umkm.id" />
                                <x-input-error :messages="$errors->get('email')" />
                            </div>

                            <div>
                                <x-input-label for="password" :value="__('Kata Sandi *')" />
                                <x-text-input id="password" name="password" type="password" x-bind:required="mode === 'new'" placeholder="Minimal 8 karakter" />
                                <x-input-error :messages="$errors->get('password')" />
                            </div>

                            <div>
                                <x-input-label for="password_confirmation" :value="__('Ulangi Kata Sandi *')" />
                                <x-text-input id="password_confirmation" name="password_confirmation" type="password" x-bind:required="mode === 'new'" placeholder="Ketik ulang kata sandi" />
                            </div>
                        </div>

                        {{-- Mode: Admin yang Sudah Ada --}}
                        <div x-show="mode === 'existing'" x-cloak>
                            <x-input-label for="user_id" :value="__('Pilih Akun Admin Lapak *')" />
                            <select id="user_id" name="user_id" x-bind:required="mode === 'existing'" class="form-select">
                                <option value="">{{ __('-- Pilih Admin Lapak --') }}</option>
                                @foreach ($existingAdminLapaks as $adminUser)
                                    <option value="{{ $adminUser->id }}" {{ old('user_id') == $adminUser->id ? 'selected' : '' }}>
                                        {{ $adminUser->name }} ({{ $adminUser->email }})
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('user_id')" />
                        </div>

                        {{-- Masa Tugas --}}
                        <div class="grid grid-cols-1 gap-5 border-t border-gray-100 pt-5 sm:grid-cols-2">
                            <div>
                                <x-input-label for="start_date" :value="__('Tanggal Mulai Tugas *')" />
                                <x-text-input id="start_date" name="start_date" type="date" :value="old('start_date', now()->toDateString())" required />
                                <x-input-error :messages="$errors->get('start_date')" />
                            </div>

                            <div>
                                <x-input-label for="end_date" :value="__('Tanggal Selesai Tugas (Opsional)')" />
                                <x-text-input id="end_date" name="end_date" type="date" :value="old('end_date')" />
                                <x-input-error :messages="$errors->get('end_date')" />
                                <p class="form-hint">{{ __('Kosongkan jika bertugas seterusnya.') }}</p>
                            </div>
                        </div>
                    </div>

                    <x-slot name="footer">
                        <x-primary-button>{{ __('Simpan Admin Lapak') }}</x-primary-button>
                    </x-slot>
                </x-card>
            </form>
        @endcan
    </div>
</x-app-layout>
