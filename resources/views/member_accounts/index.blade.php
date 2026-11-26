<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Persetujuan Akun Member') }}"
                       description="{{ __('Setujui pendaftar akun member baru dan tautkan ke data mitra UMKM.') }}">
            <x-slot name="actions">
                <a href="{{ route('members.index') }}" class="btn-secondary">
                    <x-icon name="users" /> {{ __('Data Anggota') }}
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    @if ($pendingCount > 0)
        <x-alert type="warning"
                 :title="__('Menunggu Persetujuan')"
                 :message="__('Terdapat :count akun member yang belum ditautkan ke data mitra. Klik tombol Setujui & Tautkan di bawah untuk memverifikasi.', ['count' => $pendingCount])" />
    @endif

    <div class="card" x-data="{ openUserId: {{ old('open_user_id') ? (int) old('open_user_id') : 'null' }}, resetUserId: {{ old('reset_user_id') ? (int) old('reset_user_id') : 'null' }} }">
        {{-- Filter & Pencarian --}}
        <form method="GET" action="{{ route('member-accounts.index') }}" class="flex flex-col gap-3 border-b border-gray-100 p-4 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                <input type="text" name="search" value="{{ $search }}" placeholder="{{ __('Cari nama atau email pendaftar...') }}" class="form-input pl-9">
            </div>

            <div class="flex flex-wrap gap-2">
                <select name="status" class="form-select w-auto">
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>{{ __('Semua Status') }}</option>
                    <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>{{ __('Menunggu Persetujuan') }}</option>
                    <option value="approved" {{ $status === 'approved' ? 'selected' : '' }}>{{ __('Sudah Ditautkan') }}</option>
                    <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>{{ __('Nonaktif') }}</option>
                </select>
                <button type="submit" class="btn-secondary">{{ __('Filter') }}</button>
                @if ($search || $status !== 'all')
                    <a href="{{ route('member-accounts.index') }}" class="btn-ghost">{{ __('Reset') }}</a>
                @endif
            </div>
        </form>

        {{-- Tabel Akun Member --}}
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('Akun Pendaftar') }}</th>
                        <th>{{ __('Data Mitra Tertaut') }}</th>
                        <th>{{ __('Status Akun') }}</th>
                        <th><span class="sr-only">{{ __('Aksi') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($accounts as $account)
                        <tr>
                            <td>
                                <div class="font-medium text-gray-900">{{ $account->name }}</div>
                                <div class="text-xs text-gray-500">{{ $account->email }}</div>
                                <div class="text-xs text-gray-400">{{ __('Daftar:') }} {{ $account->created_at?->format('d/m/Y H:i') }}</div>
                            </td>
                            <td>
                                @if ($account->member)
                                    <a href="{{ route('members.show', $account->member) }}" class="font-medium text-gray-900 hover:text-brand-700">
                                        {{ $account->member->name }}
                                    </a>
                                    <div class="font-mono text-xs text-gray-500">{{ $account->member->member_code }}</div>
                                @else
                                    <span class="badge-warning">{{ __('Menunggu Persetujuan') }}</span>
                                @endif
                            </td>
                            <td>
                                <x-status-badge :status="$account->is_active ? 'AKTIF' : 'NONAKTIF'" />
                            </td>
                            <td class="text-right">
                                <div class="flex flex-wrap justify-end gap-1.5">
                                    @if (! $account->member)
                                        <button type="button"
                                                @click="resetUserId = null; openUserId = (openUserId === {{ $account->id }} ? null : {{ $account->id }})"
                                                class="btn-primary btn-sm">
                                            {{ __('Setujui & Tautkan') }}
                                        </button>
                                    @else
                                        <form method="POST" action="{{ route('member-accounts.unlink', $account) }}" onsubmit="return confirm('Lepas tautan mitra dari akun ini?')">
                                            @csrf
                                            <button type="submit" class="btn-ghost btn-sm">{{ __('Lepas Tautan') }}</button>
                                        </form>
                                    @endif

                                    <button type="button"
                                            @click="openUserId = null; resetUserId = (resetUserId === {{ $account->id }} ? null : {{ $account->id }})"
                                            class="btn-ghost btn-sm">
                                        {{ __('Ubah Sandi') }}
                                    </button>

                                    <form method="POST" action="{{ route('member-accounts.toggle-active', $account) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn-ghost btn-sm">
                                            {{ $account->is_active ? __('Nonaktifkan') : __('Aktifkan') }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>

                        {{-- Panel Ubah Kata Sandi Inline --}}
                        <tr x-show="resetUserId === {{ $account->id }}" x-cloak class="bg-gray-50">
                            <td colspan="4" class="!p-5">
                                <form method="POST" action="{{ route('member-accounts.password', $account) }}" class="space-y-4">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="reset_user_id" value="{{ $account->id }}">

                                    <div class="flex items-center justify-between gap-2 border-b border-gray-200 pb-3">
                                        <div>
                                            <p class="text-sm font-semibold text-gray-900">{{ __('Ubah Kata Sandi: :name', ['name' => $account->name]) }}</p>
                                            <p class="text-xs text-gray-500">{{ __('Atur kata sandi baru jika member lupa kata sandi login.') }}</p>
                                        </div>
                                        <button type="button" @click="resetUserId = null" class="btn-ghost btn-sm">{{ __('Tutup') }}</button>
                                    </div>

                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div>
                                            <x-input-label for="reset_password_{{ $account->id }}" :value="__('Kata Sandi Baru *')" />
                                            <x-text-input id="reset_password_{{ $account->id }}" name="password" type="password" required placeholder="Minimal 8 karakter" />
                                            @if (old('reset_user_id') == $account->id)
                                                <x-input-error :messages="$errors->get('password')" />
                                            @endif
                                        </div>
                                        <div>
                                            <x-input-label for="reset_password_confirmation_{{ $account->id }}" :value="__('Ulangi Kata Sandi Baru *')" />
                                            <x-text-input id="reset_password_confirmation_{{ $account->id }}" name="password_confirmation" type="password" required placeholder="Ketik ulang kata sandi baru" />
                                        </div>
                                    </div>

                                    <div class="flex justify-end gap-2 pt-2">
                                        <button type="button" @click="resetUserId = null" class="btn-secondary btn-sm">{{ __('Batal') }}</button>
                                        <x-primary-button class="btn-sm">{{ __('Simpan Sandi Baru') }}</x-primary-button>
                                    </div>
                                </form>
                            </td>
                        </tr>

                        {{-- Panel Persetujuan & Penautan Inline --}}
                        @if (! $account->member)
                            <tr x-show="openUserId === {{ $account->id }}" x-cloak class="bg-gray-50">
                                <td colspan="4" class="!p-5">
                                    <form method="POST"
                                          action="{{ route('member-accounts.approve', $account) }}"
                                          x-data="{ mode: '{{ old('open_user_id') == $account->id ? old('mode', $unlinkedMembers->isNotEmpty() ? 'existing' : 'new') : ($unlinkedMembers->isNotEmpty() ? 'existing' : 'new') }}' }"
                                          class="space-y-4">
                                        @csrf
                                        <input type="hidden" name="open_user_id" value="{{ $account->id }}">

                                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 pb-3">
                                            <div>
                                                <p class="text-sm font-semibold text-gray-900">{{ __('Setujui & Tautkan Akun: :name', ['name' => $account->name]) }}</p>
                                                <p class="text-xs text-gray-500">{{ __('Pilih data mitra yang sudah ada atau buat data mitra baru secara otomatis.') }}</p>
                                            </div>
                                            <button type="button" @click="openUserId = null" class="btn-ghost btn-sm">{{ __('Tutup') }}</button>
                                        </div>

                                        <div class="flex flex-wrap gap-5">
                                            <label class="flex cursor-pointer items-center gap-2 text-sm font-medium text-gray-900">
                                                <input type="radio" name="mode" value="existing" x-model="mode" class="text-brand-600 focus:ring-brand-500">
                                                <span>{{ __('Tautkan ke Mitra yang Sudah Ada') }}</span>
                                            </label>
                                            <label class="flex cursor-pointer items-center gap-2 text-sm font-medium text-gray-900">
                                                <input type="radio" name="mode" value="new" x-model="mode" class="text-brand-600 focus:ring-brand-500">
                                                <span>{{ __('Buat Data Mitra Baru') }}</span>
                                            </label>
                                        </div>

                                        {{-- Mode: Pilih Mitra yang Sudah Ada --}}
                                        <div x-show="mode === 'existing'" class="max-w-lg space-y-2">
                                            <x-input-label for="member_id_{{ $account->id }}" :value="__('Pilih Data Mitra *')" />
                                            @if ($unlinkedMembers->isNotEmpty())
                                                <select id="member_id_{{ $account->id }}" name="member_id" x-bind:required="mode === 'existing'" class="form-select">
                                                    <option value="">{{ __('-- Pilih Mitra --') }}</option>
                                                    @foreach ($unlinkedMembers as $m)
                                                        <option value="{{ $m->id }}" {{ old('open_user_id') == $account->id && old('member_id') == $m->id ? 'selected' : '' }}>
                                                            {{ $m->name }} ({{ $m->member_code }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <p class="text-xs text-amber-700">{{ __('Semua data mitra sudah tertaut ke akun lain. Silakan pilih opsi "Buat Data Mitra Baru".') }}</p>
                                            @endif
                                            @if (old('open_user_id') == $account->id)
                                                <x-input-error :messages="$errors->get('member_id')" />
                                            @endif
                                        </div>

                                        {{-- Mode: Buat Data Mitra Baru --}}
                                        <div x-show="mode === 'new'" x-cloak class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                            <div>
                                                <x-input-label for="member_code_{{ $account->id }}" :value="__('Kode Mitra *')" />
                                                <x-text-input id="member_code_{{ $account->id }}" name="member_code" type="text" class="uppercase"
                                                              :value="old('open_user_id') == $account->id ? old('member_code', $suggestedCode) : $suggestedCode"
                                                              x-bind:required="mode === 'new'" />
                                                @if (old('open_user_id') == $account->id)
                                                    <x-input-error :messages="$errors->get('member_code')" />
                                                @endif
                                            </div>

                                            <div>
                                                <x-input-label for="member_name_{{ $account->id }}" :value="__('Nama Mitra / Usaha *')" />
                                                <x-text-input id="member_name_{{ $account->id }}" name="member_name" type="text"
                                                              :value="old('open_user_id') == $account->id ? old('member_name', $account->name) : $account->name"
                                                              x-bind:required="mode === 'new'" />
                                                @if (old('open_user_id') == $account->id)
                                                    <x-input-error :messages="$errors->get('member_name')" />
                                                @endif
                                            </div>

                                            <div>
                                                <x-input-label for="phone_{{ $account->id }}" :value="__('Nomor WhatsApp / HP')" />
                                                <x-text-input id="phone_{{ $account->id }}" name="phone" type="text"
                                                              :value="old('open_user_id') == $account->id ? old('phone') : ''"
                                                              placeholder="Contoh: 081234567890" />
                                            </div>

                                            <div>
                                                <x-input-label for="address_{{ $account->id }}" :value="__('Alamat')" />
                                                <x-text-input id="address_{{ $account->id }}" name="address" type="text"
                                                              :value="old('open_user_id') == $account->id ? old('address') : ''"
                                                              placeholder="Alamat singkat mitra" />
                                            </div>
                                        </div>

                                        <div class="flex justify-end gap-2 pt-2">
                                            <button type="button" @click="openUserId = null" class="btn-secondary btn-sm">{{ __('Batal') }}</button>
                                            <x-primary-button class="btn-sm">{{ __('Simpan & Setujui Akun') }}</x-primary-button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="4" class="!p-0">
                                <x-empty-state icon="users"
                                               title="{{ __('Belum ada akun member') }}"
                                               description="{{ __('Akun member yang mendaftar melalui halaman registrasi akan muncul di sini.') }}" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($accounts->hasPages())
            <div class="border-t border-gray-100 px-4 py-3">
                {{ $accounts->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
