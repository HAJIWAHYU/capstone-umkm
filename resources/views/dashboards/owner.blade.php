<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-2xl text-gray-800 dark:text-gray-100 leading-tight">
                    {{ __('Dashboard Pemilik Usaha (Owner)') }}
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('Portal pemantauan strategis, konsolidasi multi-lapak, dan ringkasan eksekutif UMKM.') }}
                </p>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-800 dark:bg-purple-900/50 dark:text-purple-300 border border-purple-200 dark:border-purple-700">
                {{ __('Role: OWNER') }}
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Profil & Hak Akses Banner -->
            <div class="bg-gradient-to-r from-purple-700 to-indigo-800 rounded-xl shadow-lg p-6 text-white">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h3 class="text-xl font-bold">{{ __('Selamat Datang, :name', ['name' => $user->name]) }}</h3>
                        <p class="text-purple-200 text-sm mt-1">
                            {{ __('Akun terautentikasi dengan hak akses tingkat Owner. Anda memiliki kewenangan penuh untuk mengawasi seluruh aktivitas operasional Base dan seluruh lapak cabang.') }}
                        </p>
                    </div>
                    <div class="shrink-0 bg-white/10 backdrop-blur-sm px-4 py-2 rounded-lg border border-white/20 text-xs">
                        <div class="text-purple-200">{{ __('Status Akun') }}</div>
                        <div class="font-semibold text-emerald-300">● {{ __('Aktif & Terverifikasi') }}</div>
                    </div>
                </div>
            </div>

            <!-- Modul Operasional Owner -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Modul 1 -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 flex flex-col justify-between hover:shadow-md transition">
                    <div>
                        <div class="w-10 h-10 rounded-lg bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-lg mb-4">
                            🏢
                        </div>
                        <h4 class="font-semibold text-gray-900 dark:text-gray-100 text-base">
                            {{ __('Konsolidasi Multi-Lapak') }}
                        </h4>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">
                            {{ __('Akses pengawasan agregat penjualan, persediaan barang konsinyasi, dan alokasi produk di seluruh lapak.') }}
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between text-xs text-indigo-600 dark:text-indigo-400 font-medium">
                        <span>{{ __('Fase 4 & 5') }}</span>
                        <span>&rarr;</span>
                    </div>
                </div>

                <!-- Modul 2 -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 flex flex-col justify-between hover:shadow-md transition">
                    <div>
                        <div class="w-10 h-10 rounded-lg bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold text-lg mb-4">
                            💰
                        </div>
                        <h4 class="font-semibold text-gray-900 dark:text-gray-100 text-base">
                            {{ __('Bagi Hasil & Keuangan') }}
                        </h4>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">
                            {{ __('Audit rekap penghasilan harian anggota, fee pengelolaan UMKM, serta otorisasi status transfer bagi hasil.') }}
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between text-xs text-emerald-600 dark:text-emerald-400 font-medium">
                        <span>{{ __('Fase 7') }}</span>
                        <span>&rarr;</span>
                    </div>
                </div>

                <!-- Modul 3 -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 flex flex-col justify-between hover:shadow-md transition">
                    <div>
                        <div class="w-10 h-10 rounded-lg bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 flex items-center justify-center font-bold text-lg mb-4">
                            👥
                        </div>
                        <h4 class="font-semibold text-gray-900 dark:text-gray-100 text-base">
                            {{ __('Master Member & Lapak') }}
                        </h4>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">
                            {{ __('Manajemen anggota titip jual, penugasan Admin Lapak, aturan promo harga, dan konfigurasi tier tarif ongkos kirim.') }}
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between text-xs text-amber-600 dark:text-amber-400 font-medium">
                        <span>{{ __('Tersedia via Admin') }}</span>
                        <span>&rarr;</span>
                    </div>
                </div>

                <!-- Modul 4 -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 flex flex-col justify-between hover:shadow-md transition">
                    <div>
                        <div class="w-10 h-10 rounded-lg bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 flex items-center justify-center font-bold text-lg mb-4">
                            📊
                        </div>
                        <h4 class="font-semibold text-gray-900 dark:text-gray-100 text-base">
                            {{ __('Laporan Analitik UMKM') }}
                        </h4>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">
                            {{ __('Analisis tren penjualan produk titipan terlaris, persentase retur barang lapak, dan margin pertumbuhan UMKM.') }}
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between text-xs text-blue-600 dark:text-blue-400 font-medium">
                        <span>{{ __('Fase 8') }}</span>
                        <span>&rarr;</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
