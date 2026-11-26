<?php

namespace App\Http\Controllers;

use App\Models\Lapak;
use App\Models\ShippingTariff;
use App\Services\ShippingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ShippingTariffController extends Controller
{
    /**
     * Menampilkan daftar aturan tarif ongkir lapak beserta form tambah/ubah.
     */
    public function index(): View
    {
        $tariffs = ShippingTariff::query()
            ->withCount('memberDailyEarnings')
            ->orderByDesc('is_active')
            ->orderBy('min_qty')
            ->get();

        $shippingLapaks = Lapak::query()
            ->where('is_active', true)
            ->where('use_shipping', true)
            ->orderBy('lapak_name')
            ->get();

        return view('shipping_tariffs.index', [
            'tariffs' => $tariffs,
            'shippingLapaks' => $shippingLapaks,
            'maxAllowedQty' => ShippingService::MAX_ALLOWED_QTY,
        ]);
    }

    /**
     * Menyimpan aturan tarif ongkir baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateTariff($request);
        $isActive = $request->boolean('is_active', true);

        if ($isActive) {
            $this->assertNoOverlap((int) $validated['min_qty'], (int) $validated['max_qty']);
        }

        $tariff = ShippingTariff::create([
            'min_qty' => (int) $validated['min_qty'],
            'max_qty' => (int) $validated['max_qty'],
            'shipping_fee' => (float) $validated['shipping_fee'],
            'is_active' => $isActive,
        ]);

        return redirect()->route('shipping-tariffs.index')->with(
            'success',
            "Tarif ongkir {$tariff->min_qty}–{$tariff->max_qty} pcs (Rp" . number_format((float) $tariff->shipping_fee, 0, ',', '.') . ") berhasil ditambahkan."
        );
    }

    /**
     * Memperbarui aturan tarif ongkir yang sudah ada.
     */
    public function update(Request $request, ShippingTariff $shippingTariff): RedirectResponse
    {
        $validated = $this->validateTariff($request);
        $isActive = $request->boolean('is_active', false);

        if ($isActive) {
            $this->assertNoOverlap((int) $validated['min_qty'], (int) $validated['max_qty'], $shippingTariff->id);
        }

        $shippingTariff->update([
            'min_qty' => (int) $validated['min_qty'],
            'max_qty' => (int) $validated['max_qty'],
            'shipping_fee' => (float) $validated['shipping_fee'],
            'is_active' => $isActive,
        ]);

        return redirect()->route('shipping-tariffs.index')->with(
            'success',
            "Tarif ongkir {$shippingTariff->min_qty}–{$shippingTariff->max_qty} pcs berhasil diperbarui menjadi Rp" . number_format((float) $shippingTariff->shipping_fee, 0, ',', '.') . "."
        );
    }

    /**
     * Menghapus atau menonaktifkan tarif ongkir (menjaga integritas histori pendapatan).
     */
    public function destroy(ShippingTariff $shippingTariff): RedirectResponse
    {
        if ($shippingTariff->memberDailyEarnings()->exists()) {
            $shippingTariff->update(['is_active' => false]);

            return redirect()->route('shipping-tariffs.index')->with(
                'warning',
                "Tarif {$shippingTariff->min_qty}–{$shippingTariff->max_qty} pcs sudah dipakai pada riwayat pendapatan sehingga dinonaktifkan (tidak dihapus fisik)."
            );
        }

        $range = "{$shippingTariff->min_qty}–{$shippingTariff->max_qty} pcs";
        $shippingTariff->delete();

        return redirect()->route('shipping-tariffs.index')->with(
            'success',
            "Tarif ongkir {$range} berhasil dihapus."
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function validateTariff(Request $request): array
    {
        $max = ShippingService::MAX_ALLOWED_QTY;

        return $request->validate([
            'min_qty' => ['required', 'integer', 'min:1', "max:{$max}"],
            'max_qty' => ['required', 'integer', 'gte:min_qty', "max:{$max}"],
            'shipping_fee' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'min_qty.required' => 'Jumlah minimal (pcs) wajib diisi.',
            'min_qty.min' => 'Jumlah minimal paling sedikit 1 pcs.',
            'min_qty.max' => "Jumlah minimal maksimal {$max} pcs.",
            'max_qty.required' => 'Jumlah maksimal (pcs) wajib diisi.',
            'max_qty.gte' => 'Jumlah maksimal tidak boleh lebih kecil dari jumlah minimal.',
            'max_qty.max' => "Jumlah maksimal tidak boleh melebihi {$max} pcs.",
            'shipping_fee.required' => 'Nominal tarif ongkir wajib diisi.',
            'shipping_fee.min' => 'Tarif ongkir tidak boleh negatif.',
        ]);
    }

    /**
     * Memastikan rentang kuantitas tarif aktif tidak bertabrakan dengan tarif aktif lainnya.
     */
    private function assertNoOverlap(int $minQty, int $maxQty, ?int $ignoreId = null): void
    {
        $overlap = ShippingTariff::query()
            ->where('is_active', true)
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('min_qty', '<=', $maxQty)
            ->where('max_qty', '>=', $minQty)
            ->first();

        if ($overlap) {
            throw ValidationException::withMessages([
                'min_qty' => "Rentang {$minQty}–{$maxQty} pcs bertabrakan dengan tarif aktif yang sudah ada ({$overlap->min_qty}–{$overlap->max_qty} pcs). Ubah rentang atau nonaktifkan tarif yang bertabrakan terlebih dahulu.",
            ]);
        }
    }
}
