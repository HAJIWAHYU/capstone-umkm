<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Dashboard Mitra Member') }}"
                       description="{{ __('Halo, :name! Pantau penjualan produk, pendapatan bersih, dan pembayaran Anda.', ['name' => $user->name]) }}">
            <x-slot name="actions">
                <span class="badge-neutral">{{ __('MEMBER') }}</span>
                <a href="{{ route('member-daily-earnings.index') }}" class="btn-primary">
                    <x-icon name="wallet" /> {{ __('Lihat Uang Hasil Penjualan') }}
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    @if($member)
        @if(! $member->is_active)
            <x-alert type="warning"
                     :title="__('Menunggu Persetujuan Pengelola')"
                     :message="__('Pendaftaran Anda (:code) sudah diterima. Mohon tunggu persetujuan dari Owner atau Admin Base sebelum dapat menitipkan produk.', ['code' => $member->member_code])" />
        @endif

        <x-card :title="__('Data Keanggotaan')" :description="$member->is_active ? __('Terdaftar resmi sebagai mitra UMKM.') : __('Menunggu persetujuan pengelola UMKM.')">
            <x-slot name="actions">
                <a href="{{ route('members.show', $member) }}" class="btn-secondary btn-sm">
                    {{ __('Lihat Profil Lengkap') }} <x-icon name="chevron-right" />
                </a>
            </x-slot>

            <dl class="dl -my-3">
                <div class="dl-row">
                    <dt>{{ __('Kode Mitra') }}</dt>
                    <dd class="font-mono">{{ $member->member_code }}</dd>
                </div>
                <div class="dl-row">
                    <dt>{{ __('Nama') }}</dt>
                    <dd>{{ $member->name }}</dd>
                </div>
                <div class="dl-row">
                    <dt>{{ __('Telepon') }}</dt>
                    <dd>{{ $member->phone }}</dd>
                </div>
                <div class="dl-row">
                    <dt>{{ __('Alamat') }}</dt>
                    <dd>{{ $member->address ?? __('Alamat mitra terdaftar') }}</dd>
                </div>
            </dl>
        </x-card>
    @else
        <x-alert type="warning"
                 :title="__('Akun Belum Ditautkan ke Data Mitra Anggota')"
                 :message="__('Akun Anda sudah aktif, namun belum dihubungkan dengan data mitra oleh pengelola. Hubungi admin UMKM di kantor atau via WhatsApp untuk menyambungkan akun Anda.')" />
    @endif

    <section class="space-y-3">
        <h2 class="section-title">{{ __('Apa yang ingin Anda lakukan?') }}</h2>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <x-stat-card :label="__('Penjualan Produk Saya')"
                         :hint="__('Jumlah produk Anda yang terjual di setiap lapak.')"
                         icon="cart" :href="route('daily-sales.index')" />
            <x-stat-card :label="__('Pendapatan Bersih & Ongkir')"
                         :hint="__('Total Penjualan dikurangi Biaya Ongkir Lapak = Uang Bersih Milik Anda.')"
                         icon="wallet" tone="brand" :href="route('member-daily-earnings.index')" />
            <x-stat-card :label="__('Bukti Transfer Pembayaran')"
                         :hint="__('Kuitansi dan riwayat transfer ke rekening Anda.')"
                         icon="banknotes" :href="route('payments.index')" />
        </div>
    </section>

    <div class="flex flex-col gap-3 rounded-xl border border-gray-200 bg-gray-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-start gap-3">
            <x-icon name="info" class="mt-0.5 h-5 w-5 text-gray-400" />
            <div>
                <p class="text-sm font-medium text-gray-900">{{ __('Ada pertanyaan seputar barang titipan atau uang penjualan?') }}</p>
                <p class="text-sm text-gray-500">{{ __('Petugas admin gudang siap membantu pengecekan barang dan pencairan dana.') }}</p>
            </div>
        </div>
        <p class="shrink-0 text-xs text-gray-500">{{ __('Setiap hari kerja, 08:00 - 17:00 WIB') }}</p>
    </div>
</x-app-layout>
