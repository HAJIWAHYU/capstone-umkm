<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-2xl text-gray-800 dark:text-gray-100 leading-tight">
                    {{ __('Dashboard Anggota (Member Titip Jual)') }}
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('Portal transparansi hasil penjualan makanan, potongan ongkir per lapak, dan status pencairan bagi hasil.') }}
                </p>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-700">
                {{ __('Role: MEMBER') }}
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Profil & Hak Akses Banner -->
            <div class="bg-gradient-to-r from-emerald-600 to-teal-800 rounded-xl shadow-lg p-6 text-white">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h3 class="text-xl font-bold">{{ __('Halo, :name', ['name' => $user->name]) }}</h3>
                        <p class="text-emerald-100 text-sm mt-1">
                            {{ __('Portal khusus mitra UMKM titip jual. Seluruh informasi di halaman ini disajikan secara transparan dan hanya menampilkan data produk serta pendapatan milik Anda sendiri.') }}
                        </p>
                    </div>
                    <div class="shrink-0 bg-white/10 backdrop-blur-sm px-4 py-2 rounded-lg border border-white/20 text-xs">
                        <div class="text-emerald-200">{{ __('Keamanan Data') }}</div>
                        <div class="font-semibold text-emerald-300">🛡️ {{ __('Terisolasi Server-Side') }}</div>
                    </div>
                </div>
            </div>

            <!-- Kartu Identitas Keanggotaan Terverifikasi -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-bold text-lg text-gray-900 dark:text-gray-100 flex items-center gap-2">
                        <span>🏷️</span> {{ __('Data Keanggotaan Terverifikasi') }}
                    </h3>
                    <span class="text-xs text-gray-500 dark:text-gray-400">
                        {{ __('Identitas akun terikat secara ketat tanpa manipulasi client-side') }}
                    </span>
                </div>

                @if($member)
                    <div class="bg-emerald-50/50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800/50 rounded-xl p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-xs font-bold px-2.5 py-0.5 rounded bg-emerald-700 text-white">
                                    {{ $member->member_code }}
                                </span>
                                <h4 class="font-bold text-gray-900 dark:text-gray-100 text-base">
                                    {{ $member->name }}
                                </h4>
                            </div>
                            <p class="text-xs text-gray-600 dark:text-gray-400">
                                📞 {{ $member->phone }} &bull; 📍 {{ $member->address ?? __('Alamat mitra terdaftar') }}
                            </p>
                        </div>
                        <div class="shrink-0">
                            <a href="{{ route('members.show', $member) }}" class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                                {{ __('Lihat Rincian Data Anggota') }} &rarr;
                            </a>
                        </div>
                    </div>
                @else
                    <div class="p-4 rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 text-amber-700 dark:text-amber-300 flex items-start gap-3">
                        <span class="text-xl">ℹ️</span>
                        <div>
                            <div class="font-semibold">{{ __('Akun Belum Ditautkan ke Data Mitra Anggota') }}</div>
                            <p class="text-sm mt-1 text-amber-600 dark:text-amber-400">
                                {{ __('Akun login Anda berhasil dibuat, namun belum ditautkan dengan data Member fisik oleh Admin Base. Hubungi pihak pengelola UMKM untuk memverifikasi dan menghubungkan akun Anda.') }}
                            </p>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Modul Transparansi Member -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Modul 1 -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 flex flex-col justify-between hover:shadow-md transition">
                    <div>
                        <div class="w-10 h-10 rounded-lg bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold text-lg mb-4">
                            🧁
                        </div>
                        <h4 class="font-semibold text-gray-900 dark:text-gray-100 text-base">
                            {{ __('Transparansi Penjualan Produk') }}
                        </h4>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">
                            {{ __('Melihat rincian kuantitas produk Anda yang laku terjual di setiap lapak, harga normal, serta kuantitas promo diskon.') }}
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between text-xs text-emerald-600 dark:text-emerald-400 font-medium">
                        <span>{{ __('Fase 5') }}</span>
                        <span>&rarr;</span>
                    </div>
                </div>

                <!-- Modul 2 -->
                <a href="{{ route('member-daily-earnings.index') }}" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 flex flex-col justify-between hover:shadow-md hover:border-indigo-200 dark:hover:border-indigo-700 transition">
                    <div>
                        <div class="w-10 h-10 rounded-lg bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-lg mb-4">
                            🚚
                        </div>
                        <h4 class="font-semibold text-gray-900 dark:text-gray-100 text-base">
                            {{ __('Rincian Ongkir & Pendapatan Bersih') }}
                        </h4>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">
                            {{ __('Perhitungan transparan: pendapatan kotor dikurangi biaya ongkos kirim berdasarkan kuantitas per lapak untuk menghasilkan pendapatan bersih.') }}
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between text-xs text-indigo-600 dark:text-indigo-400 font-medium">
                        <span>{{ __('Fase 5B Aktif') }}</span>
                        <span>Lihat Pendapatan &rarr;</span>
                    </div>
                </a>

                <!-- Modul 3 -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 flex flex-col justify-between hover:shadow-md transition">
                    <div>
                        <div class="w-10 h-10 rounded-lg bg-teal-50 dark:bg-teal-900/30 text-teal-600 dark:text-teal-400 flex items-center justify-center font-bold text-lg mb-4">
                            💵
                        </div>
                        <h4 class="font-semibold text-gray-900 dark:text-gray-100 text-base">
                            {{ __('Status Pencairan Transfer') }}
                        </h4>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">
                            {{ __('Memantau tagihan yang sudah ditransfer (SUDAH_DIBAYAR) lengkap dengan nomor bukti pembayaran dan tanggal pencairan.') }}
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between text-xs text-teal-600 dark:text-teal-400 font-medium">
                        <span>{{ __('Fase 7') }}</span>
                        <span>&rarr;</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
