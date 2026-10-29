<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Http\Requests\StoreDailySaleRequest;
use App\Models\DailySale;
use App\Models\Lapak;
use App\Services\DailySaleService;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

class DailySaleController extends Controller
{
    public function __construct(
        protected DailySaleService $dailySaleService
    ) {}

    /**
     * Menampilkan daftar rekap penjualan harian dengan filter dan otorisasi role.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', DailySale::class);

        $user = $request->user();
        $query = DailySale::with([
            'lapak',
            'recordedByUser',
            'details.consignmentDetail.product.member',
            'details.promoRule',
        ]);

        // 1. Scoping Akses Berdasarkan Role
        if ($user->isMember()) {
            // Mitra hanya dapat melihat rekap yang memuat produk titipan miliknya
            $query->whereHas('details.consignmentDetail.product', function ($q) use ($user) {
                $q->where('member_id', $user->member_id);
            });
        } elseif ($user->isAdminLapak()) {
            // Admin Lapak hanya dapat melihat rekap lapak yang pernah ditugaskan kepadanya
            $assignedLapakIds = $user->userLapaks()->pluck('lapak_id')->all();
            $query->whereIn('lapak_id', $assignedLapakIds);
        }

        // 2. Filter Berdasarkan Lapak
        if ($lapakId = $request->input('lapak_id')) {
            if ($user->isAdminLapak() && ! in_array((int) $lapakId, $assignedLapakIds, true)) {
                abort(403, 'Anda tidak berhak mengakses rekap penjualan lapak ini.');
            }
            $query->where('lapak_id', $lapakId);
        }

        // 3. Filter Rentang Tanggal
        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('sale_date', '>=', $dateFrom);
        }
        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('sale_date', '<=', $dateTo);
        }

        // 4. Pencarian
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('lapak', function ($lq) use ($search) {
                    $lq->where('lapak_name', 'LIKE', "%{$search}%");
                })->orWhere('notes', 'LIKE', "%{$search}%");
            });
        }

        $dailySales = $query->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        // Daftar lapak untuk filter
        $availableLapaks = match (true) {
            $user->isOwner() || $user->isAdminBase() => Lapak::orderBy('lapak_name')->get(),
            $user->isAdminLapak() => $user->lapaks()->orderBy('lapak_name')->get(),
            default => collect(),
        };

        return view('daily_sales.index', [
            'dailySales' => $dailySales,
            'availableLapaks' => $availableLapaks,
            'selectedLapakId' => $request->input('lapak_id'),
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'search' => $search,
        ]);
    }

    /**
     * Menampilkan formulir pencatatan penjualan harian untuk Admin Lapak / Kasir.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', DailySale::class);

        $user = $request->user();
        $saleDate = $request->input('sale_date', now()->toDateString());

        // Lapak yang diizinkan untuk dipilih oleh user pada tanggal transaksi
        if ($user->isAdminLapak()) {
            $authorizedLapaks = $user->getActiveAssignedLapaks($saleDate)->get();
            if ($authorizedLapaks->isEmpty()) {
                return view('daily_sales.create', [
                    'authorizedLapaks' => collect(),
                    'selectedLapak' => null,
                    'availableConsignments' => collect(),
                    'activePromoRules' => collect(),
                    'saleDate' => $saleDate,
                    'noAssignment' => true,
                ]);
            }
        } else {
            $authorizedLapaks = Lapak::where('is_active', true)->orderBy('lapak_name')->get();
        }

        // Tentukan lapak terpilih
        $selectedLapakId = (int) $request->input('lapak_id', $authorizedLapaks->first()?->id ?? 0);
        $selectedLapak = $authorizedLapaks->firstWhere('id', $selectedLapakId) ?? $authorizedLapaks->first();

        $availableConsignments = collect();
        $activePromoRules = collect();

        if ($selectedLapak) {
            // Ambil alokasi barang konsinyasi dengan stok > 0
            $availableConsignments = $this->dailySaleService->getAvailableConsignmentsForLapak($selectedLapak->id);
            // Ambil aturan promo aktif untuk tanggal transaksi
            $activePromoRules = $this->dailySaleService->getActivePromoRulesForDate($saleDate);
        }

        return view('daily_sales.create', [
            'authorizedLapaks' => $authorizedLapaks,
            'selectedLapak' => $selectedLapak,
            'availableConsignments' => $availableConsignments,
            'activePromoRules' => $activePromoRules,
            'saleDate' => $saleDate,
            'noAssignment' => false,
        ]);
    }

    /**
     * Menyimpan transaksi penjualan harian baru secara atomik.
     */
    public function store(StoreDailySaleRequest $request): RedirectResponse
    {
        Gate::authorize('create', DailySale::class);

        try {
            $dailySale = $this->dailySaleService->recordDailySale(
                $request->user(),
                $request->validated()
            );

            return redirect()->route('daily-sales.show', $dailySale)->with(
                'success',
                "Rekap penjualan harian lapak '{$dailySale->lapak->lapak_name}' tanggal " .
                $dailySale->sale_date->translatedFormat('d M Y') .
                " berhasil disimpan dengan aman."
            );
        } catch (InsufficientStockException $e) {
            return back()->withInput()->withErrors([
                'stock_error' => "Gagal menyimpan penjualan: {$e->getMessage()}",
            ]);
        } catch (AuthorizationException $e) {
            return back()->withInput()->withErrors([
                'error' => $e->getMessage(),
            ]);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors([
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Menampilkan detail informasi rekap transaksi penjualan harian.
     */
    public function show(DailySale $dailySale): View
    {
        Gate::authorize('view', $dailySale);

        $dailySale->load([
            'lapak',
            'recordedByUser',
            'details.consignmentDetail.product.member',
            'details.promoRule',
            'memberDailyEarnings.member',
            'memberDailyEarnings.shippingTariff',
        ]);

        return view('daily_sales.show', [
            'dailySale' => $dailySale,
        ]);
    }
}
