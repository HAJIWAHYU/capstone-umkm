<?php

namespace App\Services;

use App\Models\Consignment;
use App\Models\ConsignmentDetail;
use App\Models\Lapak;
use App\Models\Member;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ConsignmentService
{
    /**
     * Mencatat penerimaan barang konsinyasi dari anggota.
     *
     * @param  User  $receivedByUser  Admin Base atau Karyawan yang mencatat penerimaan
     * @param  array{
     *     member_id: int,
     *     consignment_date?: string,
     *     consignment_number?: string|null,
     *     notes?: string|null,
     *     items: array<int, array{
     *         product_id: int,
     *         lapak_id: int,
     *         quantity: int
     *     }>
     * } $data
     * @return Consignment
     *
     * @throws InvalidArgumentException
     */
    public function recordConsignment(User $receivedByUser, array $data): Consignment
    {
        if (! $receivedByUser->isAdminBase() && ! $receivedByUser->isAdminLapak()) {
            throw new AuthorizationException('Anda tidak berwenang mencatat penerimaan barang konsinyasi.');
        }

        if (! isset($data['member_id'])) {
            throw new InvalidArgumentException('ID Anggota (mitra titip) wajib diisi.');
        }

        if (empty($data['items']) || ! is_array($data['items'])) {
            throw new InvalidArgumentException('Daftar barang titipan konsinyasi tidak boleh kosong.');
        }

        return DB::transaction(function () use ($receivedByUser, $data) {
            // 1. Validasi Anggota Pemilik dengan Lock untuk mencegah race condition status
            $member = Member::lockForUpdate()->find($data['member_id']);
            if (! $member) {
                throw new InvalidArgumentException("Anggota dengan ID #{$data['member_id']} tidak ditemukan.");
            }

            if (! $member->is_active) {
                throw new InvalidArgumentException(
                    "Anggota '{$member->name}' ({$member->member_code}) berstatus nonaktif. Tidak dapat menerima barang konsinyasi."
                );
            }

            $consignmentDate = isset($data['consignment_date']) && ! empty($data['consignment_date'])
                ? Carbon::parse($data['consignment_date'])->format('Y-m-d')
                : now()->format('Y-m-d');

            // 2. Generate Nomor Konsinyasi Unik
            $consignmentNumber = ! empty($data['consignment_number'])
                ? trim($data['consignment_number'])
                : $this->generateUniqueConsignmentNumber($consignmentDate);

            // Periksa jika nomor konsinyasi sudah terdaftar
            if (Consignment::where('consignment_number', $consignmentNumber)->exists()) {
                throw new InvalidArgumentException("Nomor penerimaan konsinyasi '{$consignmentNumber}' sudah pernah digunakan.");
            }

            // 3. Buat Header Penerimaan Konsinyasi
            $consignment = Consignment::create([
                'consignment_number' => $consignmentNumber,
                'consignment_date' => $consignmentDate,
                'member_id' => $member->id,
                'received_by_user_id' => $receivedByUser->id,
                'notes' => $data['notes'] ?? null,
            ]);

            // 4. Validasi dan Buat Detail Item Konsinyasi
            foreach ($data['items'] as $index => $item) {
                $itemIndex = $index + 1;

                if (! isset($item['product_id'], $item['lapak_id'], $item['quantity'])) {
                    throw new InvalidArgumentException("Item #{$itemIndex} memiliki atribut yang tidak lengkap (product_id, lapak_id, dan quantity wajib diisi).");
                }

                // Ambil produk dengan lock
                $product = Product::lockForUpdate()->find($item['product_id']);
                if (! $product) {
                    throw new InvalidArgumentException("Produk pada item #{$itemIndex} (ID #{$item['product_id']}) tidak ditemukan.");
                }

                // INVARIANT UTAMA: Produk wajib dimiliki oleh anggota konsinyasi
                if ((int) $product->member_id !== (int) $member->id) {
                    throw new InvalidArgumentException(
                        "Pelanggaran integritas kepemilikan: Produk '{$product->product_name}' (ID #{$product->id}) bukan milik anggota '{$member->name}' (ID #{$member->id})."
                    );
                }

                // Produk harus aktif
                if (! $product->is_active) {
                    throw new InvalidArgumentException(
                        "Produk '{$product->product_name}' (ID #{$product->id}) berstatus nonaktif dan tidak dapat diterima pada konsinyasi."
                    );
                }

                // Validasi Lapak
                $lapak = Lapak::find($item['lapak_id']);
                if (! $lapak) {
                    throw new InvalidArgumentException("Lapak tujuan pada item #{$itemIndex} (ID #{$item['lapak_id']}) tidak ditemukan.");
                }

                if (! $lapak->is_active) {
                    throw new InvalidArgumentException(
                        "Lapak tujuan '{$lapak->lapak_name}' (ID #{$lapak->id}) berstatus nonaktif."
                    );
                }

                // Jika dicatat oleh ADMIN_LAPAK, lapak wajib mengizinkan barang masuk langsung & ditugaskan aktif pada tanggal konsinyasi
                if ($receivedByUser->isAdminLapak()) {
                    if (! $lapak->allow_direct_consignment || ! $receivedByUser->hasActiveLapakAssignment($lapak, $consignmentDate)) {
                        throw new InvalidArgumentException(
                            "Anda tidak berwenang mencatat barang masuk untuk lapak '{$lapak->lapak_name}'. Barang masuk untuk lapak ini harus diinput oleh Admin Pusat."
                        );
                    }
                }

                // Validasi Kuantitas: harus bilangan bulat positif
                $quantity = $item['quantity'];
                if (! is_numeric($quantity) || (int) $quantity <= 0 || (int) $quantity != $quantity) {
                    throw new InvalidArgumentException(
                        "Kuantitas untuk produk '{$product->product_name}' pada item #{$itemIndex} harus berupa bilangan bulat positif (minimal 1)."
                    );
                }
                $qty = (int) $quantity;

                // Ambil snapshot harga saat penerimaan barang (tidak boleh berubah walaupun master product diubah nanti)
                $memberPriceSnapshot = (float) $product->member_price;
                $ownerFeeSnapshot = (float) $product->default_owner_fee;
                $sellingPriceSnapshot = $memberPriceSnapshot + $ownerFeeSnapshot;

                ConsignmentDetail::create([
                    'consignment_id' => $consignment->id,
                    'product_id' => $product->id,
                    'lapak_id' => $lapak->id,
                    'quantity' => $qty,
                    'member_price_snapshot' => $memberPriceSnapshot,
                    'owner_fee_snapshot' => $ownerFeeSnapshot,
                    'selling_price_snapshot' => $sellingPriceSnapshot,
                ]);
            }

            return $consignment->load(['member', 'receivedByUser', 'details.product', 'details.lapak']);
        });
    }

    /**
     * Menghasilkan nomor konsinyasi unik berformat CSG-YYYYMMDD-XXXX.
     */
    public function generateUniqueConsignmentNumber(string $dateString): string
    {
        $dateFormatted = Carbon::parse($dateString)->format('Ymd');
        $prefix = "CSG-{$dateFormatted}-";

        // Cari nomor urut harian tertinggi dengan lock
        $latest = Consignment::where('consignment_number', 'LIKE', "{$prefix}%")
            ->orderByDesc('consignment_number')
            ->value('consignment_number');

        $sequence = 1;
        if ($latest && preg_match('/-(\d{4})$/', $latest, $matches)) {
            $sequence = ((int) $matches[1]) + 1;
        }

        $candidate = sprintf('%s%04d', $prefix, $sequence);

        // Jika nomor sudah ada (karena seeder atau input manual), cari sequence berikutnya
        while (Consignment::where('consignment_number', $candidate)->exists()) {
            $sequence++;
            $candidate = sprintf('%s%04d', $prefix, $sequence);
        }

        return $candidate;
    }
}
