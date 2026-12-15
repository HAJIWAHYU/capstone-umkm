<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Http\Requests\StoreDailySaleRequest;
use App\Models\ConsignmentDetail;
use App\Models\DailySale;
use App\Models\Lapak;
use App\Models\ProductReturn;
use App\Models\ProductReturnDetail;
use App\Services\DailySaleService;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

class DailySaleController extends Controller
{
    public function __construct(
        protected DailySaleService $dailySaleService,
        protected StockService $stockService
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

        $availableLapaks = match (true) {
            $user->isOwner() || $user->isAdminBase() => Lapak::orderBy('lapak_name')->get(),
            $user->isAdminLapak() => $user->lapaks()->orderBy('lapak_name')->get(),
            default => collect(),
        };

        $filters = [
            'availableLapaks' => $availableLapaks,
            'selectedLapakId' => $request->input('lapak_id'),
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'search' => $search,
        ];

        if ($user->isOwner() && $request->query('view') !== 'transactions' && ! $request->query('page')) {
            return view('daily_sales.owner-report', $filters + $this->ownerReport($query));
        }

        $dailySales = $query->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        // Hitung retur dan sisa stok aktual untuk setiap rekap di lapak tersebut
        // (mencakup seluruh batch konsinyasi di lapak tsb agar batch yang belum terjual / diretur tetap terdeteksi)
        $dailySales->getCollection()->transform(function (DailySale $sale) use ($user) {
            if ($user->isMember()) {
                $relevantDetails = $sale->details
                    ->filter(fn ($d) => (int) $d->consignmentDetail?->product?->member_id === (int) $user->member_id)
                    ->values();
                $sale->setRelation('details', $relevantDetails);
            }

            $saleDateStr = $sale->sale_date->toDateString();

            // Total retur aktif pada lapak & tanggal yang sama
            $returnQuery = ProductReturnDetail::query()
                ->whereHas('productReturn', function ($q) use ($sale, $saleDateStr) {
                    $q->where('lapak_id', $sale->lapak_id)
                        ->whereDate('return_date', $saleDateStr)
                        ->where('status', '!=', ProductReturn::STATUS_DIBATALKAN);
                });

            if ($user->isMember()) {
                $returnQuery->whereHas('consignmentDetail.product', fn ($q) => $q->where('member_id', $user->member_id));
            }

            $sale->returned_qty_total = (int) $returnQuery->sum('quantity');

            // Total sisa stok aktual dari seluruh batch konsinyasi di lapak ini (s/d tanggal penjualan)
            $lapakConsignmentsQuery = ConsignmentDetail::query()
                ->where('lapak_id', $sale->lapak_id)
                ->whereHas('consignment', fn ($q) => $q->whereDate('consignment_date', '<=', $saleDateStr));

            if ($user->isMember()) {
                $lapakConsignmentsQuery->whereHas('product', fn ($q) => $q->where('member_id', $user->member_id));
            }

            $sale->remaining_stock_total = (int) $lapakConsignmentsQuery->get()->sum(
                fn (ConsignmentDetail $cd) => $this->stockService->getAvailableStock($cd)
            );

            return $sale;
        });

        return view('daily_sales.index', $filters + ['dailySales' => $dailySales]);
    }

    private function ownerReport(Builder $sales): array
    {
        $amounts = DB::table('daily_sales_details')
            ->joinSub((clone $sales)->select('id', 'sale_date', 'lapak_id'), 'sales', 'sales.id', '=', 'daily_sales_details.daily_sales_id')
            ->selectRaw('SUM(normal_qty + promo_qty) as quantity')
            ->selectRaw('SUM(normal_qty * normal_selling_price_snapshot + promo_qty * promo_selling_price_snapshot) as revenue');

        $byLapak = (clone $amounts)
            ->join('lapaks', 'lapaks.id', '=', 'sales.lapak_id')
            ->addSelect('lapaks.lapak_name as label')
            ->groupBy('lapaks.id', 'lapaks.lapak_name')
            ->orderByDesc('revenue')
            ->orderBy('lapaks.id')
            ->get();

        $dailyTrend = $amounts->addSelect('sales.sale_date')
            ->groupBy('sales.sale_date')
            ->orderByDesc('sales.sale_date')
            ->limit(14)
            ->get()
            ->reverse()
            ->map(fn ($day) => [
                'label' => Carbon::parse($day->sale_date)->translatedFormat('d M Y'),
                'value' => $day->revenue,
            ]);

        return [
            'revenue' => $byLapak->sum('revenue'),
            'quantity' => $byLapak->sum('quantity'),
            'lapakCount' => $byLapak->count(),
            'lapakTotals' => $byLapak->map(fn ($lapak) => ['label' => $lapak->label, 'value' => $lapak->revenue]),
            'dailyTrend' => $dailyTrend,
        ];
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
                    'existingSale' => null,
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
        $existingSale = null;

        if ($selectedLapak) {
            // Ambil alokasi barang konsinyasi dengan stok > 0
            $availableConsignments = $this->dailySaleService->getAvailableConsignmentsForLapak($selectedLapak->id);
            // Ambil aturan promo aktif untuk tanggal transaksi
            $activePromoRules = $this->dailySaleService->getActivePromoRulesForDate($saleDate);
            // Cek apakah sudah ada pencatatan hari ini (untuk info sesi ke-2 / ke-3)
            $existingSale = DailySale::where('lapak_id', $selectedLapak->id)
                ->whereDate('sale_date', $saleDate)
                ->first();
        }

        return view('daily_sales.create', [
            'authorizedLapaks' => $authorizedLapaks,
            'selectedLapak' => $selectedLapak,
            'availableConsignments' => $availableConsignments,
            'activePromoRules' => $activePromoRules,
            'saleDate' => $saleDate,
            'noAssignment' => false,
            'existingSale' => $existingSale,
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
    public function show(Request $request, DailySale $dailySale): View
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

        $user = $request->user();
        if ($user && $user->isMember()) {
            $memberDetails = $dailySale->details
                ->filter(fn ($d) => (int) $d->consignmentDetail?->product?->member_id === (int) $user->member_id)
                ->values();
            $dailySale->setRelation('details', $memberDetails);
        }

        $saleDateStr = $dailySale->sale_date->toDateString();

        $dailySale->details->each(function ($detail) use ($dailySale, $saleDateStr) {
            $productId = $detail->consignmentDetail?->product_id;

            if ($productId) {
                $productBatches = ConsignmentDetail::query()
                    ->where('lapak_id', $dailySale->lapak_id)
                    ->where('product_id', $productId)
                    ->whereHas('consignment', fn ($q) => $q->whereDate('consignment_date', '<=', $saleDateStr))
                    ->get();

                $detail->initial_stock = (int) $productBatches->sum('quantity');
                $detail->returned_qty = (int) $productBatches->sum(
                    fn (ConsignmentDetail $cd) => $this->stockService->getReturnedQuantity($cd)
                );
                $detail->remaining_stock = (int) $productBatches->sum(
                    fn (ConsignmentDetail $cd) => $this->stockService->getAvailableStock($cd)
                );
            } else {
                $detail->initial_stock = 0;
                $detail->returned_qty = 0;
                $detail->remaining_stock = 0;
            }
        });

        return view('daily_sales.show', [
            'dailySale' => $dailySale,
        ]);
    }
}
