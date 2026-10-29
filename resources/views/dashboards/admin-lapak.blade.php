<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-2xl text-gray-800 dark:text-gray-100 leading-tight">
                    {{ __('Dashboard Admin Lapak (Kasir)') }}
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('Area operasional kasir lapak cabang untuk pencatatan penjualan harian dan pengajuan retur barang.') }}
                </p>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300 border border-amber-200 dark:border-amber-700">
                {{ __('Role: ADMIN_LAPAK') }}
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Profil & Hak Akses Banner -->
            <div class="bg-gradient-to-r from-amber-600 to-orange-700 rounded-xl shadow-lg p-6 text-white">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h3 class="text-xl font-bold">{{ __('Selamat Datang, :name', ['name' => $user->name]) }}</h3>
                        <p class="text-amber-100 text-sm mt-1">
                            {{ __('Anda terautentikasi sebagai Admin Lapak. Kewenangan operasional Anda dibatasi secara ketat hanya pada lapak yang aktif ditugaskan kepada Anda.') }}
                        </p>
                    </div>
                    <div class="shrink-0 bg-white/10 backdrop-blur-sm px-4 py-2 rounded-lg border border-white/20 text-xs">
                        <div class="text-amber-200">{{ __('Tanggal Akses') }}</div>
                        <div class="font-semibold text-white">📅 {{ now()->translatedFormat('l, d F Y') }}</div>
                    </div>
                </div>
            </div>

            <!-- Penugasan Lapak Aktif -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-bold text-lg text-gray-900 dark:text-gray-100 flex items-center gap-2">
                        <span>🏪</span> {{ __('Penugasan Lapak Aktif Anda Hari Ini') }}
                    </h3>
                    <span class="text-xs text-gray-500 dark:text-gray-400">
                        {{ __('Divalidasi via skema user_lapaks') }}
                    </span>
                </div>

                @if($activeLapaks->isEmpty())
                    <div class="p-4 rounded-lg bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 flex items-start gap-3">
                        <span class="text-xl">⚠️</span>
                        <div>
                            <div class="font-semibold">{{ __('Tidak Ada Lapak Aktif yang Ditugaskan') }}</div>
                            <p class="text-sm mt-1 text-red-600 dark:text-red-400">
                                {{ __('Saat ini akun Anda belum memiliki penugasan lapak yang aktif pada tanggal hari ini. Hubungi Admin Base atau Owner untuk mengaktifkan assignment lapak Anda.') }}
                            </p>
                        </div>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach($activeLapaks as $lapak)
                            <div class="p-4 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-700/30 flex flex-col justify-between hover:border-amber-400 transition">
                                <div>
                                    <div class="flex items-center justify-between">
                                        <h4 class="font-bold text-gray-900 dark:text-gray-100">{{ $lapak->lapak_name }}</h4>
                                        <span class="text-[10px] font-semibold uppercase px-2 py-0.5 rounded-full {{ $lapak->use_shipping ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-600 dark:text-gray-300' }}">
                                            {{ $lapak->use_shipping ? 'Pakai Ongkir' : 'Tanpa Ongkir' }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                                        {{ $lapak->address ?? __('Alamat lapak cabang UMKM') }}
                                    </p>
                                    <div class="text-[11px] text-gray-400 dark:text-gray-500 mt-3">
                                        {{ __('Masa Tugas: :start s/d :end', [
                                            'start' => $lapak->pivot->start_date ? \Carbon\Carbon::parse($lapak->pivot->start_date)->format('d M Y') : '-',
                                            'end' => $lapak->pivot->end_date ? \Carbon\Carbon::parse($lapak->pivot->end_date)->format('d M Y') : 'Seterusnya'
                                        ]) }}
                                    </div>
                                </div>
                                <div class="mt-4 pt-3 border-t border-gray-200 dark:border-gray-700 flex justify-end">
                                    <a href="{{ route('lapaks.show', $lapak) }}" class="inline-flex items-center text-xs font-semibold text-amber-600 dark:text-amber-400 hover:text-amber-700">
                                        {{ __('Buka Ruang Kerja Lapak') }} &rarr;
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Modul Operasional Kasir -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Modul 1 -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 flex flex-col justify-between hover:shadow-md transition">
                    <div>
                        <div class="w-10 h-10 rounded-lg bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 flex items-center justify-center font-bold text-lg mb-4">
                            📝
                        </div>
                        <h4 class="font-semibold text-gray-900 dark:text-gray-100 text-base">
                            {{ __('Pencatatan Penjualan Harian Lapak') }}
                        </h4>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">
                            {{ __('Mencatat quantity produk titipan yang laku terjual harian (normal maupun promo) dari alokasi konsinyasi yang tersedia di lapak Anda.') }}
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between text-xs font-semibold">
                        <a href="{{ route('daily-sales.create') }}" class="px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-lg transition">
                            + {{ __('Catat Penjualan Hari Ini') }}
                        </a>
                        <a href="{{ route('daily-sales.index') }}" class="text-amber-600 dark:text-amber-400 hover:underline">
                            {{ __('Lihat Riwayat') }} &rarr;
                        </a>
                    </div>
                </div>

                <!-- Modul 2 -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 flex flex-col justify-between hover:shadow-md transition">
                    <div>
                        <div class="w-10 h-10 rounded-lg bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400 flex items-center justify-center font-bold text-lg mb-4">
                            📤
                        </div>
                        <h4 class="font-semibold text-gray-900 dark:text-gray-100 text-base">
                            {{ __('Pengajuan Retur Barang Tidak Terjual') }}
                        </h4>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">
                            {{ __('Mengajukan retur barang sisa/rusak (status DIAJUKAN_LAPAK) untuk dikembalikan ke Gudang Base secara terkontrol.') }}
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between text-xs font-semibold">
                        <a href="{{ route('returns.create') }}" class="px-3 py-1.5 bg-red-600 hover:bg-red-700 text-white rounded-lg transition">
                            + {{ __('Ajukan Retur Baru') }}
                        </a>
                        <a href="{{ route('returns.index') }}" class="text-red-600 dark:text-red-400 hover:underline">
                            {{ __('Lihat Riwayat Retur') }} &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
