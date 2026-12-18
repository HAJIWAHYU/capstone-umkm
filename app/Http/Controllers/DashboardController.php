<?php

namespace App\Http\Controllers;

use App\Models\DailySaleDetail;
use App\Models\Lapak;
use App\Models\MemberDailyEarning;
use App\Models\ProductReturn;
use App\Models\Role;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dispatcher utama: Mengarahkan user ke dashboard sesuai role yang sah.
     */
    public function index(Request $request): RedirectResponse
    {
        $user = $request->user();

        return match ($user->role?->name) {
            Role::OWNER => redirect()->route('owner.dashboard'),
            Role::ADMIN_BASE => redirect()->route('admin-base.dashboard'),
            Role::ADMIN_LAPAK => redirect()->route('admin-lapak.dashboard'),
            Role::MEMBER => redirect()->route('member.dashboard'),
            default => redirect()->route('login'),
        };
    }

    /**
     * Dashboard untuk OWNER.
     */
    public function owner(Request $request): View
    {
        $user = $request->user();
        $period = $request->query('period', '30d');
        if (! in_array($period, ['today', '7d', '30d', 'month'], true)) {
            $period = '30d';
        }

        $endDate = now()->endOfDay();
        $startDate = match ($period) {
            'today' => now()->startOfDay(),
            '7d' => now()->subDays(6)->startOfDay(),
            'month' => now()->startOfMonth()->startOfDay(),
            default => now()->subDays(29)->startOfDay(),
        };

        $startDateStr = $startDate->toDateString();
        $endDateStr = $endDate->toDateString();

        // KPI Periode: Omzet, Fee UMKM, Total Qty Terjual
        // Read aggregate aliases directly, bypassing DailySaleDetail's per-row fee accessor.
        $summary = static fn ($from, $until) => DailySaleDetail::query()->toBase()
            ->join('daily_sales', 'daily_sales.id', '=', 'daily_sales_details.daily_sales_id')
            ->where('daily_sales.sale_date', '>=', $from)
            ->where('daily_sales.sale_date', '<', $until)
            ->selectRaw('
                COALESCE(SUM(daily_sales_details.normal_qty + daily_sales_details.promo_qty), 0) as total_qty,
                COALESCE(SUM((daily_sales_details.normal_qty * daily_sales_details.normal_selling_price_snapshot) + (daily_sales_details.promo_qty * daily_sales_details.promo_selling_price_snapshot)), 0) as total_revenue,
                COALESCE(SUM((daily_sales_details.normal_qty * daily_sales_details.normal_owner_fee_snapshot) + (daily_sales_details.promo_qty * daily_sales_details.promo_owner_fee_snapshot)), 0) as total_owner_fee
            ')
            ->first();

        $until = $endDate->copy()->addDay()->toDateString();
        $salesSummary = $summary($startDateStr, $until);
        $days = (int) $startDate->diffInDays($endDate->copy()->startOfDay()) + 1;
        $previous = $summary(
            $startDate->copy()->subDays($days)->toDateString(),
            $startDateStr
        );
        $growth = [];
        foreach (['total_revenue', 'total_owner_fee', 'total_qty'] as $metric) {
            $base = (float) $previous->$metric;
            $growth[$metric] = $base > 0 ? round(($salesSummary->$metric / $base - 1) * 100, 1) : null;
        }

        // KPI Keuangan & Operasional (Live)
        $unpaidAmount = (float) MemberDailyEarning::query()
            ->where('payment_status', MemberDailyEarning::STATUS_BELUM_DIBAYAR)
            ->sum('net_earning');

        $paidAmount = (float) MemberDailyEarning::query()
            ->where('payment_status', MemberDailyEarning::STATUS_SUDAH_DIBAYAR)
            ->sum('net_earning');

        $unpaidCount = MemberDailyEarning::query()
            ->where('payment_status', MemberDailyEarning::STATUS_BELUM_DIBAYAR)
            ->count();

        $missingLapaks = Lapak::where('is_active', true)
            ->whereDoesntHave('dailySales', fn ($query) => $query->whereDate('sale_date', $endDateStr))
            ->orderBy('lapak_name')->get(['id', 'lapak_name']);
        $pendingReturnsCount = ProductReturn::where('status', ProductReturn::STATUS_DIAJUKAN_LAPAK)->count();

        // Chart 1: Tren Penjualan & Fee UMKM Harian
        $dailyTrendRows = DailySaleDetail::query()
            ->join('daily_sales', 'daily_sales.id', '=', 'daily_sales_details.daily_sales_id')
            ->where('daily_sales.sale_date', '>=', $startDateStr)
            ->where('daily_sales.sale_date', '<', $until)
            ->groupBy('daily_sales.sale_date')
            ->orderBy('daily_sales.sale_date')
            ->selectRaw('
                daily_sales.sale_date as sale_date,
                COALESCE(SUM((daily_sales_details.normal_qty * daily_sales_details.normal_selling_price_snapshot) + (daily_sales_details.promo_qty * daily_sales_details.promo_selling_price_snapshot)), 0) as revenue,
                COALESCE(SUM((daily_sales_details.normal_qty * daily_sales_details.normal_owner_fee_snapshot) + (daily_sales_details.promo_qty * daily_sales_details.promo_owner_fee_snapshot)), 0) as owner_fee
            ')
            ->get()
            ->keyBy(fn ($row) => \Carbon\Carbon::parse($row->sale_date)->toDateString());

        $trendLabels = [];
        $trendRevenues = [];
        $trendOwnerFees = [];

        foreach (CarbonPeriod::create($startDateStr, $endDateStr) as $date) {
            $key = $date->toDateString();
            $row = $dailyTrendRows->get($key);
            $trendLabels[] = $date->translatedFormat('d M');
            $trendRevenues[] = $row ? round((float) $row->revenue, 2) : 0;
            $trendOwnerFees[] = $row ? round((float) $row->owner_fee, 2) : 0;
        }

        // Chart 2: Performa Penjualan per Lapak
        $lapakRows = DailySaleDetail::query()
            ->join('daily_sales', 'daily_sales.id', '=', 'daily_sales_details.daily_sales_id')
            ->join('lapaks', 'lapaks.id', '=', 'daily_sales.lapak_id')
            ->where('daily_sales.sale_date', '>=', $startDateStr)
            ->where('daily_sales.sale_date', '<', $until)
            ->groupBy('lapaks.id', 'lapaks.lapak_name')
            ->orderByDesc(DB::raw('SUM((daily_sales_details.normal_qty * daily_sales_details.normal_selling_price_snapshot) + (daily_sales_details.promo_qty * daily_sales_details.promo_selling_price_snapshot))'))
            ->selectRaw('
                lapaks.lapak_name,
                COALESCE(SUM(daily_sales_details.normal_qty + daily_sales_details.promo_qty), 0) as total_qty,
                COALESCE(SUM((daily_sales_details.normal_qty * daily_sales_details.normal_selling_price_snapshot) + (daily_sales_details.promo_qty * daily_sales_details.promo_selling_price_snapshot)), 0) as revenue
            ')
            ->get();

        // Tabel 1: Top 5 Produk Terlaris
        $topProducts = DailySaleDetail::query()
            ->join('daily_sales', 'daily_sales.id', '=', 'daily_sales_details.daily_sales_id')
            ->join('consignment_details', 'consignment_details.id', '=', 'daily_sales_details.consignment_detail_id')
            ->join('products', 'products.id', '=', 'consignment_details.product_id')
            ->where('daily_sales.sale_date', '>=', $startDateStr)
            ->where('daily_sales.sale_date', '<', $until)
            ->groupBy('products.id', 'products.product_code', 'products.product_name')
            ->orderByDesc(DB::raw('SUM(daily_sales_details.normal_qty + daily_sales_details.promo_qty)'))
            ->orderBy('products.id')
            ->when($request->query('section') !== 'products', fn ($query) => $query->limit(5))
            ->selectRaw('
                products.product_code,
                products.product_name,
                COALESCE(SUM(daily_sales_details.normal_qty + daily_sales_details.promo_qty), 0) as total_qty,
                COALESCE(SUM((daily_sales_details.normal_qty * daily_sales_details.normal_selling_price_snapshot) + (daily_sales_details.promo_qty * daily_sales_details.promo_selling_price_snapshot)), 0) as revenue
            ')
            ->get();

        return view('dashboards.owner', [
            'user' => $user,
            'period' => $period,
            'kpis' => [
                'total_revenue' => (float) ($salesSummary->total_revenue ?? 0),
                'total_owner_fee' => (float) ($salesSummary->total_owner_fee ?? 0),
                'total_qty' => (int) ($salesSummary->total_qty ?? 0),
                'unpaid_amount' => $unpaidAmount,
                'unpaid_count' => $unpaidCount,
                'pending_returns' => $pendingReturnsCount,
            ],
            'charts' => [
                'trend' => [
                    'labels' => $trendLabels,
                    'revenues' => $trendRevenues,
                    'owner_fees' => $trendOwnerFees,
                ],
                'lapak' => [
                    'labels' => $lapakRows->pluck('lapak_name')->values()->all(),
                    'revenues' => $lapakRows->pluck('revenue')->map(fn ($v) => round((float) $v, 2))->values()->all(),
                    'quantities' => $lapakRows->pluck('total_qty')->map(fn ($v) => (int) $v)->values()->all(),
                ],
                'settlement' => [
                    'paid' => round($paidAmount, 2),
                    'unpaid' => round($unpaidAmount, 2),
                ],
            ],
            'topProducts' => $topProducts,
            'growth' => $growth,
            'days' => $days,
            'missingLapaks' => $missingLapaks,
            'section' => match ($request->query('section')) {
                'finance' => 'finance',
                'lapak' => 'lapak',
                'products' => 'products',
                default => 'dashboard',
            },
        ]);
    }

    /**
     * Dashboard untuk ADMIN_BASE.
     */
    public function adminBase(Request $request): View
    {
        $user = $request->user();

        return view('dashboards.admin-base', [
            'user' => $user,
        ]);
    }

    /**
     * Dashboard untuk ADMIN_LAPAK.
     */
    public function adminLapak(Request $request): View
    {
        $user = $request->user();
        $activeLapaks = $user->getActiveAssignedLapaks()->get();

        return view('dashboards.admin-lapak', [
            'user' => $user,
            'activeLapaks' => $activeLapaks,
        ]);
    }

    /**
     * Dashboard untuk MEMBER.
     */
    public function member(Request $request): View
    {
        $user = $request->user();
        // Identitas anggota diperoleh secara ketat dari relasi akun terautentikasi
        $member = $user->member;

        return view('dashboards.member', [
            'user' => $user,
            'member' => $member,
        ]);
    }
}
