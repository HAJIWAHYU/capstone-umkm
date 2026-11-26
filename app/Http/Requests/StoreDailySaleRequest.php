<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDailySaleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && ($user->isOwner() || $user->isAdminBase() || $user->isAdminLapak());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'lapak_id' => ['required', 'integer', 'exists:lapaks,id'],
            'sale_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.consignment_detail_id' => ['required', 'integer', 'exists:consignment_details,id'],
            'items.*.normal_qty' => ['required', 'integer', 'min:0'],
            'items.*.promo_qty' => ['nullable', 'integer', 'min:0'],
            'items.*.promo_rule_id' => ['nullable', 'integer', 'exists:promo_rules,id'],
            'items.*.promo_member_reduction' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * Configure the validator instance with custom complex rules.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $items = $this->input('items', []);
            if (! is_array($items) || empty($items)) {
                return;
            }

            foreach ($items as $index => $item) {
                $itemIndex = $index + 1;
                $normalQty = (int) ($item['normal_qty'] ?? 0);
                $promoQty = (int) ($item['promo_qty'] ?? 0);

                if ($normalQty + $promoQty <= 0) {
                    $validator->errors()->add(
                        "items.{$index}.normal_qty",
                        "Baris barang #{$itemIndex} wajib memiliki kuantitas terjual minimal 1 unit (normal atau promo)."
                    );
                }

                if ($promoQty > 0 && empty($item['promo_rule_id'])) {
                    $validator->errors()->add(
                        "items.{$index}.promo_rule_id",
                        "Aturan promo wajib dipilih untuk baris barang #{$itemIndex} jika kuantitas promo lebih dari nol."
                    );
                }
            }
        });
    }

    /**
     * Get custom validation messages in Indonesian.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lapak_id.required' => 'Lapak cabang transaksi penjualan wajib dipilih.',
            'lapak_id.exists' => 'Lapak yang dipilih tidak valid atau tidak terdaftar.',
            'sale_date.required' => 'Tanggal transaksi penjualan wajib diisi.',
            'sale_date.date' => 'Format tanggal transaksi tidak valid.',
            'items.required' => 'Daftar barang terjual tidak boleh kosong.',
            'items.min' => 'Minimal harus ada 1 barang titipan yang dilaporkan terjual.',
            'items.*.consignment_detail_id.required' => 'Barang konsinyasi wajib dipilih.',
            'items.*.consignment_detail_id.exists' => 'Barang konsinyasi yang dipilih tidak valid.',
            'items.*.normal_qty.required' => 'Jumlah penjualan normal wajib diisi.',
            'items.*.normal_qty.integer' => 'Jumlah penjualan normal harus berupa bilangan bulat.',
            'items.*.normal_qty.min' => 'Jumlah penjualan normal tidak boleh bernilai negatif.',
            'items.*.promo_qty.integer' => 'Jumlah penjualan promo harus berupa bilangan bulat.',
            'items.*.promo_qty.min' => 'Jumlah penjualan promo tidak boleh bernilai negatif.',
            'items.*.promo_rule_id.exists' => 'Aturan promo yang dipilih tidak valid.',
            'items.*.promo_member_reduction.numeric' => 'Potongan promo member harus berupa angka.',
            'items.*.promo_member_reduction.min' => 'Potongan promo member tidak boleh bernilai negatif.',
        ];
    }
}
