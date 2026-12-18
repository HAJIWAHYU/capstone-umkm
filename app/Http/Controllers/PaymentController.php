<?php

namespace App\Http\Controllers;

use App\Exceptions\InvalidPaymentException;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Lapak;
use App\Models\Member;
use App\Models\MemberDailyEarning;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService
    ) {}

    /**
     * Menampilkan riwayat pembayaran bagi hasil (disbursement history).
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Payment::class);

        $user = $request->user();
        $query = Payment::with(['member', 'processedBy'])
            ->withCount('details');

        // Scoping Anti-IDOR: Member hanya melihat riwayat pembayarannya sendiri
        if ($user->isMember()) {
            $query->where('member_id', $user->member_id);
        }

        // Filter Member (Owner / Base)
        if ($memberId = $request->input('member_id')) {
            if ($user->isMember() && (int) $memberId !== (int) $user->member_id) {
                abort(403, 'Anda hanya dapat mengakses data pembayaran milik Anda sendiri.');
            }
            $query->where('member_id', $memberId);
        }

        // Filter Metode Pembayaran
        if ($method = $request->input('payment_method')) {
            $query->where('payment_method', $method);
        }

        // Filter Rentang Tanggal Pembayaran
        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('payment_date', '>=', $dateFrom);
        }
        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('payment_date', '<=', $dateTo);
        }

        // Pencarian Nomor Pembayaran atau Catatan
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('payment_number', 'LIKE', "%{$search}%")
                    ->orWhere('notes', 'LIKE', "%{$search}%")
                    ->orWhereHas('member', function ($mq) use ($search) {
                        $mq->where('name', 'LIKE', "%{$search}%")
                            ->orWhere('member_code', 'LIKE', "%{$search}%");
                    });
            });
        }

        $payments = $query->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $availableMembers = match (true) {
            $user->isOwner() || $user->isAdminBase() => Member::orderBy('name')->get(),
            default => collect(),
        };

        return view('payments.index', [
            'payments' => $payments,
            'availableMembers' => $availableMembers,
            'selectedMemberId' => $request->input('member_id'),
            'selectedMethod' => $request->input('payment_method'),
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'search' => $search,
        ]);
    }

    /**
     * Menampilkan daftar tagihan pendapatan yang siap dibayar (settlement ready).
     */
    public function settlements(Request $request): View
    {
        Gate::authorize('viewSettlements', Payment::class);

        $query = MemberDailyEarning::where('payment_status', MemberDailyEarning::STATUS_BELUM_DIBAYAR)
            ->with([
                'member',
                'dailySale.lapak',
                'shippingTariff',
            ]);

        // Filter Member
        if ($memberId = $request->input('member_id')) {
            $query->where('member_id', $memberId);
        }

        // Filter Lapak
        if ($lapakId = $request->input('lapak_id')) {
            $query->whereHas('dailySale', function ($q) use ($lapakId) {
                $q->where('lapak_id', $lapakId);
            });
        }

        // Filter Rentang Tanggal Penjualan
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

        // Pencarian Nama Member / Kode Member / Lapak
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('member', function ($mq) use ($search) {
                    $mq->where('name', 'LIKE', "%{$search}%")
                        ->orWhere('member_code', 'LIKE', "%{$search}%");
                })->orWhereHas('dailySale.lapak', function ($lq) use ($search) {
                    $lq->where('lapak_name', 'LIKE', "%{$search}%");
                });
            });
        }

        $earnings = $query->join('daily_sales', 'member_daily_earnings.daily_sales_id', '=', 'daily_sales.id')
            ->orderByDesc('daily_sales.sale_date')
            ->orderBy('member_daily_earnings.member_id')
            ->select('member_daily_earnings.*')
            ->paginate(20)
            ->withQueryString();

        $availableMembers = Member::whereHas('dailyEarnings', function ($q) {
            $q->where('payment_status', MemberDailyEarning::STATUS_BELUM_DIBAYAR);
        })->orderBy('name')->get();

        $availableLapaks = Lapak::orderBy('lapak_name')->get();

        return view('payments.settlements', [
            'earnings' => $earnings,
            'availableMembers' => $availableMembers,
            'availableLapaks' => $availableLapaks,
            'selectedMemberId' => $request->input('member_id'),
            'selectedLapakId' => $request->input('lapak_id'),
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'search' => $search,
        ]);
    }

    /**
     * Menampilkan formulir pencairan / pembayaran batch bagi hasil member.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', Payment::class);

        // Ambil daftar member yang memiliki tagihan BELUM_DIBAYAR
        $eligibleMembers = Member::whereHas('dailyEarnings', function ($q) {
            $q->where('payment_status', MemberDailyEarning::STATUS_BELUM_DIBAYAR);
        })->orderBy('name')->get();

        // Tentukan member terpilih (dari request query atau member pertama yang memiliki tagihan)
        $selectedMemberId = (int) $request->input('member_id', $eligibleMembers->first()?->id ?? 0);
        $selectedMember = $eligibleMembers->firstWhere('id', $selectedMemberId);

        // Ambil seluruh tagihan BELUM_DIBAYAR untuk member terpilih
        $unpaidEarnings = collect();
        if ($selectedMember) {
            $unpaidEarnings = MemberDailyEarning::where('member_id', $selectedMember->id)
                ->where('payment_status', MemberDailyEarning::STATUS_BELUM_DIBAYAR)
                ->with(['dailySale.lapak', 'shippingTariff'])
                ->join('daily_sales', 'member_daily_earnings.daily_sales_id', '=', 'daily_sales.id')
                ->orderBy('daily_sales.sale_date', 'asc')
                ->orderBy('member_daily_earnings.id', 'asc')
                ->select('member_daily_earnings.*')
                ->get();
        }

        $preselectedEarningIds = array_map('intval', (array) $request->input('earning_ids', []));

        return view('payments.create', [
            'eligibleMembers' => $eligibleMembers,
            'selectedMember' => $selectedMember,
            'unpaidEarnings' => $unpaidEarnings,
            'preselectedEarningIds' => $preselectedEarningIds,
            'paymentDate' => $request->input('payment_date', now()->toDateString()),
        ]);
    }

    /**
     * Memproses pembayaran bagi hasil batch secara atomik.
     */
    public function store(StorePaymentRequest $request): RedirectResponse
    {
        Gate::authorize('create', Payment::class);

        $data = $request->validated();

        try {
            $payment = $this->paymentService->processPayment(
                $request->user()->id,
                (int) $data['member_id'],
                $data['earning_ids'],
                $data['payment_date'],
                $data['payment_method'],
                $data['notes'] ?? null
            );

            return redirect()->route('payments.show', $payment)->with(
                'success',
                "Pembayaran bagi hasil '{$payment->payment_number}' sebesar Rp" .
                number_format((float) $payment->total_amount, 0, ',', '.') .
                " untuk mitra {$payment->member?->name} berhasil dicatat dan dilunasi."
            );
        } catch (InvalidPaymentException $e) {
            return back()->withInput()->withErrors([
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Menampilkan rincian pembayaran bagi hasil.
     */
    public function show(Payment $payment): View
    {
        Gate::authorize('view', $payment);

        $payment->load([
            'member',
            'processedBy',
            'details.memberDailyEarning.dailySale.lapak',
            'details.memberDailyEarning.shippingTariff',
        ]);

        return view('payments.show', [
            'payment' => $payment,
        ]);
    }

    /**
     * Menampilkan halaman bukti pembayaran siap cetak (receipt).
     */
    public function print(Payment $payment): View
    {
        Gate::authorize('print', $payment);

        $payment->load([
            'member',
            'processedBy',
            'details.memberDailyEarning.dailySale.lapak',
            'details.memberDailyEarning.shippingTariff',
        ]);

        return view('payments.print', [
            'payment' => $payment,
        ]);
    }
}
