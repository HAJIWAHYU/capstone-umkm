<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreConsignmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && ($user->isOwner() || $user->isAdminBase() || $user->canRecordDirectConsignment());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'member_id' => ['required', 'integer', 'exists:members,id'],
            'consignment_date' => ['required', 'date'],
            'consignment_number' => ['nullable', 'string', 'max:50', 'unique:consignments,consignment_number'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.lapak_id' => ['required', 'integer', 'exists:lapaks,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * Get custom error messages in Indonesian.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'member_id.required' => 'Anggota pemilik barang titipan wajib dipilih.',
            'member_id.exists' => 'Anggota yang dipilih tidak terdaftar di sistem.',
            'consignment_date.required' => 'Tanggal penerimaan barang wajib diisi.',
            'consignment_date.date' => 'Format tanggal penerimaan tidak valid.',
            'consignment_number.unique' => 'Nomor konsinyasi sudah terdaftar. Kosongkan untuk penomoran otomatis.',
            'items.required' => 'Daftar barang titipan konsinyasi wajib diisi.',
            'items.min' => 'Minimal harus ada 1 item barang konsinyasi yang diterima.',
            'items.*.product_id.required' => 'Produk titipan wajib dipilih.',
            'items.*.product_id.exists' => 'Produk titipan yang dipilih tidak valid.',
            'items.*.lapak_id.required' => 'Lapak tujuan alokasi barang wajib dipilih.',
            'items.*.lapak_id.exists' => 'Lapak yang dipilih tidak valid.',
            'items.*.quantity.required' => 'Jumlah barang yang diterima wajib diisi.',
            'items.*.quantity.integer' => 'Jumlah barang harus berupa bilangan bulat positif.',
            'items.*.quantity.min' => 'Jumlah barang titipan minimal 1 unit.',
        ];
    }
}
