<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreConsignmentRequest;
use App\Models\Consignment;
use App\Models\Lapak;
use App\Models\Member;
use App\Models\Product;
use App\Services\ConsignmentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

class ConsignmentController extends Controller
{
    public function __construct(
        protected ConsignmentService $consignmentService
    ) {}

    /**
     * Menampilkan daftar riwayat penerimaan konsinyasi.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Consignment::class);

        $user = $request->user();
        $query = Consignment::with(['member', 'receivedByUser', 'details.product', 'details.lapak']);

        // Jika user adalah MEMBER, batasi hanya konsinyasi miliknya sendiri
        if ($user->isMember()) {
            $query->where('member_id', $user->member_id);
        } elseif ($user->isAdminLapak()) {
            // Admin Lapak hanya melihat konsinyasi yang masuk ke lapak direct-consignment yang ditugaskan kepadanya
            $allowedLapakIds = $user->getDirectConsignmentLapaks()->pluck('lapaks.id');
            $query->whereHas('details', fn ($q) => $q->whereIn('lapak_id', $allowedLapakIds));
        }

        // Pencarian berdasarkan nomor konsinyasi atau nama anggota
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('consignment_number', 'LIKE', "%{$search}%")
                    ->orWhereHas('member', function ($mq) use ($search) {
                        $mq->where('name', 'LIKE', "%{$search}%")
                            ->orWhere('member_code', 'LIKE', "%{$search}%");
                    });
            });
        }

        // Filter berdasarkan anggota tertentu (untuk Owner & Admin Base)
        if (! $user->isMember() && $memberId = $request->input('member_id')) {
            $query->where('member_id', $memberId);
        }

        // Filter berdasarkan rentang tanggal
        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('consignment_date', '>=', $dateFrom);
        }
        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('consignment_date', '<=', $dateTo);
        }

        $members = (! $user->isMember())
            ? Member::orderBy('name')->get()
            : collect();

        $filters = [
            'members' => $members,
            'search' => $search,
            'selectedMemberId' => $request->input('member_id'),
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ];

        if ($user->isOwner() && $request->query('view') !== 'transactions' && ! $request->query('page')) {
            return view('consignments.owner-report', $filters + $this->ownerReport($query));
        }

        $consignments = $query->orderByDesc('consignment_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('consignments.index', $filters + ['consignments' => $consignments]);
    }

    private function ownerReport(Builder $consignments): array
    {
        $byLapak = DB::table('consignment_details')
            ->whereIn('consignment_id', (clone $consignments)->select('id'))
            ->join('lapaks', 'lapaks.id', '=', 'consignment_details.lapak_id')
            ->selectRaw('lapaks.lapak_name as label, SUM(consignment_details.quantity) as value')
            ->groupBy('lapaks.id', 'lapaks.lapak_name')
            ->orderByDesc('value')
            ->orderBy('lapaks.id')
            ->get();

        return [
            'quantity' => $byLapak->sum('value'),
            'lapakCount' => $byLapak->count(),
            'consignmentCount' => $consignments->count(),
            'lapakTotals' => $byLapak,
        ];
    }

    /**
     * Menampilkan formulir pencatatan barang titipan konsinyasi baru oleh Admin Base.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', Consignment::class);

        $user = $request->user();
        $activeMembers = Member::where('is_active', true)->orderBy('name')->get();
        $activeLapaks = $user->isAdminLapak()
            ? $user->getDirectConsignmentLapaks()->orderBy('lapak_name')->get()
            : Lapak::where('is_active', true)->orderBy('lapak_name')->get();

        // Ambil semua produk aktif dikelompokkan berdasarkan member_id untuk dropdown dinamis
        $activeProducts = Product::where('is_active', true)
            ->whereHas('member', function ($q) {
                $q->where('is_active', true);
            })
            ->orderBy('product_name')
            ->get();

        $suggestedNumber = $this->consignmentService->generateUniqueConsignmentNumber(now()->toDateString());
        $preselectedMemberId = $request->input('member_id');

        return view('consignments.create', [
            'members' => $activeMembers,
            'lapaks' => $activeLapaks,
            'products' => $activeProducts,
            'suggestedNumber' => $suggestedNumber,
            'preselectedMemberId' => $preselectedMemberId,
        ]);
    }

    /**
     * Menyimpan batch penerimaan konsinyasi baru beserta detail dan snapshot harga.
     */
    public function store(StoreConsignmentRequest $request): RedirectResponse
    {
        Gate::authorize('create', Consignment::class);

        try {
            $consignment = $this->consignmentService->recordConsignment(
                $request->user(),
                $request->validated()
            );

            return redirect()->route('consignments.show', $consignment)->with(
                'success',
                "Penerimaan barang konsinyasi '{$consignment->consignment_number}' dari '{$consignment->member->name}' berhasil dicatat dengan aman."
            );
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors([
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Menampilkan detail informasi dan alokasi penerimaan konsinyasi.
     */
    public function show(Consignment $consignment): View
    {
        Gate::authorize('view', $consignment);

        $consignment->load([
            'member',
            'receivedByUser',
            'details.product',
            'details.lapak',
        ]);

        $totalUnits = $consignment->details->sum('quantity');
        $totalSellingValue = $consignment->details->sum(function ($d) {
            return $d->quantity * (float) $d->selling_price_snapshot;
        });
        $totalMemberValue = $consignment->details->sum(function ($d) {
            return $d->quantity * (float) $d->member_price_snapshot;
        });
        $totalOwnerFeeValue = $consignment->details->sum(function ($d) {
            return $d->quantity * (float) $d->owner_fee_snapshot;
        });

        return view('consignments.show', [
            'consignment' => $consignment,
            'totalUnits' => $totalUnits,
            'totalSellingValue' => $totalSellingValue,
            'totalMemberValue' => $totalMemberValue,
            'totalOwnerFeeValue' => $totalOwnerFeeValue,
        ]);
    }
}
