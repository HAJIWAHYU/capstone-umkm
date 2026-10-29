<?php

namespace App\Http\Controllers;

use App\Exceptions\ImmutableEarningException;
use App\Http\Requests\GenerateMemberDailyEarningRequest;
use App\Models\DailySale;
use App\Models\Lapak;
use App\Models\Member;
use App\Models\MemberDailyEarning;
use App\Services\MemberDailyEarningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

class MemberDailyEarningController extends Controller
{
    public function __construct(
        protected MemberDailyEarningService $earningService
    ) {}

    /**
     * Menampilkan daftar rekap pendapatan member dengan filter dan otorisasi role.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', MemberDailyEarning::class);

        $user = $request->user();
        $query = MemberDailyEarning::with([
            'member',
            'dailySale.lapak',
            'shippingTariff',
        ]);

        $assignedLapakIds = [];

        // 1. Scoping Berdasarkan Role
        if ($user->isMember()) {
            $query->where('member_id', $user->member_id);
        } elseif ($user->isAdminLapak()) {
            $assignedLapakIds = $user->userLapaks()->pluck('lapak_id')->all();
            $query->whereHas('dailySale', function ($q) use ($assignedLapakIds) {
                $q->whereIn('lapak_id', $assignedLapakIds);
            });
        }

        // 2. Filter Lapak
        if ($lapakId = $request->input('lapak_id')) {
            if ($user->isAdminLapak() && ! in_array((int) $lapakId, $assignedLapakIds, true)) {
                abort(403, 'Anda tidak berhak mengakses pendapatan pada lapak ini.');
            }
            $query->whereHas('dailySale', function ($q) use ($lapakId) {
                $q->where('lapak_id', $lapakId);
            });
        }

        // 3. Filter Member
        if ($memberId = $request->input('member_id')) {
            if ($user->isMember() && (int) $memberId !== (int) $user->member_id) {
                abort(403, 'Anda hanya dapat mengakses pendapatan milik Anda sendiri.');
            }
            $query->where('member_id', $memberId);
        }

        // 4. Filter Status Pembayaran
        if ($paymentStatus = $request->input('payment_status')) {
            $query->where('payment_status', $paymentStatus);
        }

        // 5. Filter Rentang Tanggal Penjualan
        if ($dateFrom = $request->input('date_from')) {
            $query->whereHas('dailySale', function ($q) use ($dateFrom) {
                $q->whereDate('sale_date', '>=', $dateFrom);
            });
        }
        if ($dateTo = $request->input('date_to')) {
            $query->whereHas('dailySale', function ($q) use ($dateTo) {
                $q->whereDate('sale_date', '<=', $dateTo);
            });
        }

        $earnings = $query->join('daily_sales', 'member_daily_earnings.daily_sales_id', '=', 'daily_sales.id')
            ->orderByDesc('daily_sales.sale_date')
            ->orderByDesc('member_daily_earnings.id')
            ->select('member_daily_earnings.*')
            ->paginate(15)
            ->withQueryString();

        // Lapak dan Member options untuk filter
        $availableLapaks = match (true) {
            $user->isOwner() || $user->isAdminBase() => Lapak::orderBy('lapak_name')->get(),
            $user->isAdminLapak() => $user->lapaks()->orderBy('lapak_name')->get(),
            default => collect(),
        };

        $availableMembers = match (true) {
            $user->isOwner() || $user->isAdminBase() || $user->isAdminLapak() => Member::orderBy('name')->get(),
            default => collect(),
        };

        return view('member_daily_earnings.index', [
            'earnings' => $earnings,
            'availableLapaks' => $availableLapaks,
            'availableMembers' => $availableMembers,
            'selectedLapakId' => $request->input('lapak_id'),
            'selectedMemberId' => $request->input('member_id'),
            'selectedStatus' => $request->input('payment_status'),
            'dateFrom' => $request->input('date_from'),
            'dateTo' => $request->input('date_to'),
        ]);
    }

    /**
     * Menampilkan rincian pendapatan harian seorang member dari penjualan tertentu.
     */
    public function show(MemberDailyEarning $memberDailyEarning): View
    {
        Gate::authorize('view', $memberDailyEarning);

        $memberDailyEarning->load([
            'member',
            'dailySale.lapak',
            'dailySale.recordedByUser',
            'shippingTariff',
            'paymentDetail.payment',
        ]);

        // Ambil rincian produk titipan milik member ini pada daily sale tersebut
        $saleItems = $memberDailyEarning->dailySale->details()
            ->whereHas('consignmentDetail.product', function ($q) use ($memberDailyEarning) {
                $q->where('member_id', $memberDailyEarning->member_id);
            })
            ->with(['consignmentDetail.product', 'promoRule'])
            ->get();

        return view('member_daily_earnings.show', [
            'earning' => $memberDailyEarning,
            'saleItems' => $saleItems,
        ]);
    }

    /**
     * Menjalankan proses kalkulasi pendapatan harian untuk sebuah transaksi penjualan harian.
     */
    public function generate(GenerateMemberDailyEarningRequest $request): RedirectResponse
    {
        Gate::authorize('create', MemberDailyEarning::class);

        $dailySaleId = (int) $request->validated('daily_sales_id');

        try {
            $earnings = $this->earningService->generateAndStoreForDailySale($dailySaleId);

            return back()->with(
                'success',
                "Pendapatan harian untuk " . $earnings->count() . " member berhasil dihitung dan disimpan."
            );
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors([
                'error' => $e->getMessage(),
            ]);
        } catch (ImmutableEarningException $e) {
            return back()->withInput()->withErrors([
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Menjalankan generate langsung dari halaman detail penjualan harian.
     */
    public function generateFromDailySale(DailySale $dailySale): RedirectResponse
    {
        Gate::authorize('create', MemberDailyEarning::class);

        try {
            $earnings = $this->earningService->generateAndStoreForDailySale($dailySale);

            return back()->with(
                'success',
                "Pendapatan harian untuk " . $earnings->count() . " member pada rekap penjualan ini berhasil dihitung dan disimpan."
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors([
                'error' => $e->getMessage(),
            ]);
        } catch (ImmutableEarningException $e) {
            return back()->withErrors([
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Menghitung ulang satu baris pendapatan member yang belum dibayar.
     */
    public function recalculate(MemberDailyEarning $memberDailyEarning): RedirectResponse
    {
        Gate::authorize('update', $memberDailyEarning);

        try {
            $this->earningService->recalculateSingleEarning($memberDailyEarning);

            return back()->with(
                'success',
                "Pendapatan harian member '{$memberDailyEarning->member?->name}' berhasil dihitung ulang."
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors([
                'error' => $e->getMessage(),
            ]);
        } catch (ImmutableEarningException $e) {
            return back()->withErrors([
                'error' => $e->getMessage(),
            ]);
        }
    }
}
