<?php

namespace App\Http\Controllers;

use App\Exceptions\IllegalReturnStatusException;
use App\Exceptions\InsufficientStockException;
use App\Http\Requests\StoreProductReturnRequest;
use App\Models\Lapak;
use App\Models\ProductReturn;
use App\Services\ReturnService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

class ProductReturnController extends Controller
{
    public function __construct(
        protected ReturnService $returnService
    ) {}

    /**
     * Menampilkan riwayat retur produk berdasarkan hak akses pengguna.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ProductReturn::class);

        $user = $request->user();
        $query = ProductReturn::with([
            'lapak',
            'recordedBy',
            'details',
        ]);

        // 1. Scoping Akses Berdasarkan Role (Anti-IDOR)
        if ($user->isMember()) {
            $query->withWhereHas('details', fn ($details) => $details->forMember((int) $user->member_id));
        } elseif ($user->isAdminLapak()) {
            // Admin Lapak hanya dapat melihat retur lapak yang ditugaskan kepadanya
            $assignedLapakIds = $user->userLapaks()->pluck('lapak_id')->all();
            $query->whereIn('lapak_id', $assignedLapakIds);
        }

        // 2. Filter Berdasarkan Lapak
        if ($lapakId = $request->input('lapak_id')) {
            if ($user->isAdminLapak()) {
                $assignedLapakIds = $user->userLapaks()->pluck('lapak_id')->all();
                if (! in_array((int) $lapakId, $assignedLapakIds, true)) {
                    abort(403, 'Anda tidak berhak mengakses retur barang lapak ini.');
                }
            }
            $query->where('lapak_id', $lapakId);
        }

        // 3. Filter Berdasarkan Status
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        // 4. Filter Rentang Tanggal
        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('return_date', '>=', $dateFrom);
        }
        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('return_date', '<=', $dateTo);
        }

        // 5. Pencarian (Nomor retur atau catatan)
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search, $user) {
                $q->where('return_number', 'LIKE', "%{$search}%")
                    ->orWhereHas('lapak', function ($lq) use ($search) {
                        $lq->where('lapak_name', 'LIKE', "%{$search}%");
                    });

                if (! $user->isMember()) {
                    $q->orWhere('notes', 'LIKE', "%{$search}%");
                }
            });
        }

        // Daftar lapak untuk filter
        $availableLapaks = match (true) {
            $user->isOwner() || $user->isAdminBase() => Lapak::orderBy('lapak_name')->get(),
            $user->isAdminLapak() => $user->lapaks()->orderBy('lapak_name')->get(),
            default => collect(),
        };

        $filters = [
            'availableLapaks' => $availableLapaks,
            'selectedLapakId' => $request->input('lapak_id'),
            'selectedStatus' => $request->input('status'),
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'search' => $search,
        ];

        if ($user->isOwner() && $request->query('view') !== 'transactions' && ! $request->query('page')) {
            return view('returns.owner-report', $filters + $this->ownerReport($query));
        }

        $returns = $query->orderByDesc('return_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('returns.index', $filters + ['returns' => $returns]);
    }

    private function ownerReport(Builder $returns): array
    {
        $statusCounts = (clone $returns)->toBase()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $items = DB::table('return_details')
            ->joinSub(
                (clone $returns)->where('status', '!=', ProductReturn::STATUS_DIBATALKAN)->select('id', 'lapak_id'),
                'filtered_returns',
                'filtered_returns.id',
                '=',
                'return_details.return_id'
            )
            ->selectRaw('SUM(return_details.quantity) as value');

        $byLapak = (clone $items)
            ->join('lapaks', 'lapaks.id', '=', 'filtered_returns.lapak_id')
            ->addSelect('lapaks.lapak_name as label')
            ->groupBy('lapaks.id', 'lapaks.lapak_name')
            ->orderByDesc('value')
            ->orderBy('lapaks.id')
            ->get();

        $byProduct = $items
            ->join('consignment_details', 'consignment_details.id', '=', 'return_details.consignment_detail_id')
            ->join('products', 'products.id', '=', 'consignment_details.product_id')
            ->addSelect('products.product_name as label', 'products.product_code as note')
            ->groupBy('products.id', 'products.product_name', 'products.product_code')
            ->orderByDesc('value')
            ->orderBy('products.id')
            ->get();

        return [
            'statusCounts' => $statusCounts,
            'returnCount' => $statusCounts->sum(),
            'pendingCount' => $statusCounts->get(ProductReturn::STATUS_DIAJUKAN_LAPAK, 0) + $statusCounts->get(ProductReturn::STATUS_DITERIMA_BASE, 0),
            'quantity' => $byLapak->sum('value'),
            'lapakTotals' => $byLapak,
            'productTotals' => $byProduct,
        ];
    }

    /**
     * Menampilkan formulir pencatatan retur untuk Karyawan dan Admin Base.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', ProductReturn::class);

        $user = $request->user();
        $returnDate = $request->input('return_date', now()->toDateString());

        // Lapak yang diizinkan untuk dipilih pada tanggal retur
        if ($user->isAdminLapak()) {
            $authorizedLapaks = $user->getActiveAssignedLapaks($returnDate)->get();
            if ($authorizedLapaks->isEmpty()) {
                return view('returns.create', [
                    'authorizedLapaks' => collect(),
                    'selectedLapak' => null,
                    'availableConsignments' => collect(),
                    'returnDate' => $returnDate,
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
        if ($selectedLapak) {
            // Ambil alokasi barang konsinyasi di lapak ini dengan stok > 0
            $availableConsignments = $this->returnService->getAvailableConsignmentsForLapak($selectedLapak->id, $returnDate);
        }

        return view('returns.create', [
            'authorizedLapaks' => $authorizedLapaks,
            'selectedLapak' => $selectedLapak,
            'availableConsignments' => $availableConsignments,
            'returnDate' => $returnDate,
            'noAssignment' => false,
        ]);
    }

    /**
     * Mencatat retur final dan mengurangi stok tersedia.
     */
    public function store(StoreProductReturnRequest $request): RedirectResponse
    {
        Gate::authorize('create', ProductReturn::class);

        $data = $request->validated();
        $user = $request->user();

        // Periksa penugasan Karyawan pada tanggal retur yang dipilih.
        if ($user->isAdminLapak() && ! $user->hasActiveLapakAssignment((int) $data['lapak_id'], $data['return_date'])) {
            return back()->withInput()->withErrors([
                'error' => "Anda tidak memiliki penugasan aktif pada lapak ini untuk tanggal {$data['return_date']}.",
            ]);
        }

        try {
            $productReturn = $this->returnService->createReturn(
                (int) $data['lapak_id'],
                $user,
                $data['return_date'],
                $data['items'],
                $data['notes'] ?? null
            );

            return redirect()->route('returns.show', $productReturn)->with(
                'success',
                "Retur barang '{$productReturn->return_number}' tercatat sebagai Selesai. Stok lapak telah diperbarui."
            );
        } catch (InsufficientStockException $e) {
            return back()->withInput()->withErrors([
                'stock_error' => "Gagal mencatat retur: {$e->getMessage()}",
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
     * Menampilkan detail informasi retur barang.
     */
    public function show(Request $request, ProductReturn $return): View
    {
        Gate::authorize('view', $return);

        $user = $request->user();
        $return->load([
            'lapak',
            'recordedBy',
            'details' => function ($details) use ($user) {
                if ($user->isMember()) {
                    $details->forMember((int) $user->member_id);
                }
            },
            'details.consignmentDetail.product.member',
            'details.consignmentDetail.consignment',
        ]);

        return view('returns.show', ['return' => $return]);
    }

    /**
     * Menerima barang fisik retur di Base (Status: DITERIMA_BASE).
     */
    public function receive(ProductReturn $return): RedirectResponse
    {
        Gate::authorize('receive', $return);

        try {
            $this->returnService->updateStatus(
                $return->id,
                ProductReturn::STATUS_DITERIMA_BASE,
                'Barang fisik telah diterima dan diperiksa awal di Base',
                request()->user()
            );

            return redirect()->route('returns.show', $return)->with(
                'success',
                "Retur barang '{$return->return_number}' berhasil diterima oleh Base."
            );
        } catch (IllegalReturnStatusException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        } catch (AuthorizationException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Membatalkan pengajuan retur barang (Status: DIBATALKAN).
     */
    public function cancel(Request $request, ProductReturn $return): RedirectResponse
    {
        Gate::authorize('cancel', $return);

        $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $reason = $request->input('reason', 'Dibatalkan oleh pihak yang berwenang');
            $this->returnService->updateStatus(
                $return->id,
                ProductReturn::STATUS_DIBATALKAN,
                $reason,
                $request->user()
            );

            return redirect()->route('returns.show', $return)->with(
                'success',
                "Pengajuan retur barang '{$return->return_number}' berhasil dibatalkan. Stok tersedia telah dikembalikan secara otomatis."
            );
        } catch (IllegalReturnStatusException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        } catch (AuthorizationException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Menyelesaikan retur barang setelah pemeriksaan fisik selesai (Status: SELESAI).
     */
    public function complete(ProductReturn $return): RedirectResponse
    {
        Gate::authorize('complete', $return);

        try {
            $this->returnService->updateStatus(
                $return->id,
                ProductReturn::STATUS_SELESAI,
                'Pemeriksaan barang lengkap dan retur selesai',
                request()->user()
            );

            return redirect()->route('returns.show', $return)->with(
                'success',
                "Retur barang '{$return->return_number}' telah diselesaikan."
            );
        } catch (IllegalReturnStatusException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        } catch (AuthorizationException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
