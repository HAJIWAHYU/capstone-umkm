<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-2xl text-gray-800 dark:text-gray-100 leading-tight">
                    {{ __('Dashboard Admin Base (Pusat)') }}
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('Pusat operasional inventori konsinyasi, distribusi barang ke lapak, validasi retur, dan proses bagi hasil.') }}
                </p>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800 dark:bg-blue-900/50 dark:text-blue-300 border border-blue-200 dark:border-blue-700">
                {{ __('Role: ADMIN_BASE') }}
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Profil & Hak Akses Banner -->
            <div class="bg-gradient-to-r from-blue-700 to-cyan-800 rounded-xl shadow-lg p-6 text-white">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h3 class="text-xl font-bold">{{ __('Selamat Datang, :name', ['name' => $user->name]) }}</h3>
                        <p class="text-blue-100 text-sm mt-1">
                            {{ __('Anda bertugas sebagai Admin Base (Pusat). Mengelola alur masuk titip jual barang dari anggota, mendistribusikan ke lapak, memvalidasi penerimaan retur fisik, dan memproses pembayaran bagi hasil.') }}
                        </p>
                    </div>
                    <div class="shrink-0 bg-white/10 backdrop-blur-sm px-4 py-2 rounded-lg border border-white/20 text-xs">
                        <div class="text-blue-200">{{ __('Area Kerja') }}</div>
                        <div class="font-semibold text-white">🏭 {{ __('Gudang & Kantor Base') }}</div>
                    </div>
                </div>
            </div>

            <!-- Modul Operasional Admin Base -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Modul 1 -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 flex flex-col justify-between hover:shadow-md transition">
                    <div>
                        <div class="w-10 h-10 rounded-lg bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 flex items-center justify-center font-bold text-lg mb-4">
                            📦
                        </div>
                        <h4 class="font-semibold text-gray-900 dark:text-gray-100 text-base">
                            {{ __('Penerimaan Konsinyasi') }}
                        </h4>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">
                            {{ __('Mencatat penerimaan titipan produk dari anggota, menetapkan snapshot harga member & fee UMKM, serta membagi alokasi stok ke lapak.') }}
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between text-xs text-blue-600 dark:text-blue-400 font-medium">
                        <span>{{ __('Fase 4') }}</span>
                        <span>&rarr;</span>
                    </div>
                </div>

                <!-- Modul 2 -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 flex flex-col justify-between hover:shadow-md transition">
                    <div>
                        <div class="w-10 h-10 rounded-lg bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 flex items-center justify-center font-bold text-lg mb-4">
                            🔄
                        </div>
                        <h4 class="font-semibold text-gray-900 dark:text-gray-100 text-base">
                            {{ __('Penerimaan Retur Lapak') }}
                        </h4>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">
                            {{ __('Memverifikasi fisik barang retur yang diajukan oleh lapak, memperbarui status menjadi DITERIMA_BASE, dan mengembalikan barang ke member.') }}
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between text-xs text-amber-600 dark:text-amber-400 font-medium">
                        <span>{{ __('Fase 6') }}</span>
                        <span>&rarr;</span>
                    </div>
                </div>

                <!-- Modul 3 -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 flex flex-col justify-between hover:shadow-md transition">
                    <div>
                        <div class="w-10 h-10 rounded-lg bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold text-lg mb-4">
                            💳
                        </div>
                        <h4 class="font-semibold text-gray-900 dark:text-gray-100 text-base">
                            {{ __('Proses Pembayaran Member') }}
                        </h4>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">
                            {{ __('Memproses batch pembayaran bagi hasil pendapatan bersih anggota (setelah dikurangi ongkir) secara atomik dan aman.') }}
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between text-xs text-emerald-600 dark:text-emerald-400 font-medium">
                        <span>{{ __('Fase 7') }}</span>
                        <span>&rarr;</span>
                    </div>
                </div>

                <!-- Modul 4 -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 flex flex-col justify-between hover:shadow-md transition">
                    <div>
                        <div class="w-10 h-10 rounded-lg bg-teal-50 dark:bg-teal-900/30 text-teal-600 dark:text-teal-400 flex items-center justify-center font-bold text-lg mb-4">
                            🏷️
                        </div>
                        <h4 class="font-semibold text-gray-900 dark:text-gray-100 text-base">
                            {{ __('Master Data & Katalog') }}
                        </h4>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">
                            {{ __('Pendaftaran produk anggota, verifikasi registrasi akun member baru, dan pemeliharaan tarif ongkir aktif.') }}
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between text-xs text-teal-600 dark:text-teal-400 font-medium">
                        <span>{{ __('Tersedia') }}</span>
                        <span>&rarr;</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
