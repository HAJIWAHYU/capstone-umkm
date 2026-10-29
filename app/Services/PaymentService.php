<?php

namespace App\Services;

use App\Exceptions\InvalidPaymentException;
use App\Models\MemberDailyEarning;
use App\Models\Payment;
use App\Models\PaymentDetail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    /**
     * Memproses pembayaran bagi hasil member secara atomik.
     *
     * @param array<int> $earningIds
     * @throws InvalidPaymentException
     */
    public function processPayment(
        int $processedByUserId,
        int $memberId,
        array $earningIds,
        string $paymentDate,
        string $paymentMethod = 'TRANSFER',
        ?string $notes = null
    ): Payment {
        if (empty($earningIds)) {
            throw new InvalidPaymentException("Daftar tagihan pendapatan (earning) tidak boleh kosong.");
        }

        return DB::transaction(function () use (
            $processedByUserId,
            $memberId,
            $earningIds,
            $paymentDate,
            $paymentMethod,
            $notes
        ) {
            $sortedEarningIds = collect($earningIds)
                ->map(fn($id) => (int) $id)
                ->unique()
                ->sort()
                ->values()
                ->all();

            // Lock semua record earning dalam urutan ID deterministik untuk mencegah deadlock
            $earnings = MemberDailyEarning::whereIn('id', $sortedEarningIds)
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->get();

            // Validasi kelengkapan data
            if ($earnings->count() !== count(array_unique($earningIds))) {
                throw new InvalidPaymentException("Satu atau lebih ID tagihan pendapatan tidak ditemukan di sistem.");
            }

            $totalAmount = 0.0;

            foreach ($earnings as $earning) {
                // Invariant: Member pada semua earning harus cocok dengan target pembayaran
                if ($earning->member_id !== $memberId) {
                    throw new InvalidPaymentException(
                        "Tagihan pendapatan #{$earning->id} bukan milik member #{$memberId}. Pembayaran lintas-member dilarang."
                    );
                }

                // Invariant: Earning belum boleh dibayar sebelumnya
                if ($earning->payment_status === MemberDailyEarning::STATUS_SUDAH_DIBAYAR) {
                    throw new InvalidPaymentException(
                        "Tagihan pendapatan #{$earning->id} sudah pernah dibayar sebelumnya."
                    );
                }

                // Pastikan nilai pendapatan valid
                $netEarning = (float) $earning->net_earning;
                if ($netEarning <= 0) {
                    throw new InvalidPaymentException(
                        "Tagihan pendapatan #{$earning->id} memiliki nominal Rp" . number_format($netEarning, 2) . " (tidak valid untuk dibayar)."
                    );
                }

                $totalAmount += $netEarning;
            }

            $paymentNumber = 'PAY-' . date('Ymd', strtotime($paymentDate)) . '-' . strtoupper(Str::random(6));

            $payment = Payment::create([
                'payment_number' => $paymentNumber,
                'payment_date' => $paymentDate,
                'member_id' => $memberId,
                'processed_by_user_id' => $processedByUserId,
                'total_amount' => round($totalAmount, 2),
                'payment_method' => $paymentMethod,
                'notes' => $notes,
            ]);

            foreach ($earnings as $earning) {
                PaymentDetail::create([
                    'payment_id' => $payment->id,
                    'member_daily_earning_id' => $earning->id,
                    'amount_paid' => $earning->net_earning,
                ]);

                // Tandai earning sebagai sudah dibayar
                $earning->update([
                    'payment_status' => MemberDailyEarning::STATUS_SUDAH_DIBAYAR,
                ]);
            }

            return $payment->load('details.memberDailyEarning');
        });
    }
}
