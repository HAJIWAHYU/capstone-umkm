<?php

namespace App\Http\Requests;

use App\Models\ProductReturn;
use Illuminate\Foundation\Http\FormRequest;

class StoreProductReturnRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', ProductReturn::class) ?? false;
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
            'return_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.consignment_detail_id' => ['required', 'integer', 'exists:consignment_details,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.reason' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'lapak_id' => 'Lapak Cabang',
            'return_date' => 'Tanggal Pengajuan Retur',
            'notes' => 'Catatan Retur',
            'items' => 'Daftar Barang Retur',
            'items.*.consignment_detail_id' => 'Barang Konsinyasi',
            'items.*.quantity' => 'Kuantitas Retur',
            'items.*.reason' => 'Alasan Retur',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lapak_id.required' => 'Lapak cabang wajib dipilih.',
            'return_date.required' => 'Tanggal pengajuan retur wajib diisi.',
            'items.required' => 'Daftar barang yang diretur tidak boleh kosong.',
            'items.min' => 'Minimal satu barang harus dipilih untuk diretur.',
            'items.*.quantity.min' => 'Kuantitas retur minimal 1 unit.',
            'items.*.reason.required' => 'Alasan retur wajib diisi untuk setiap barang.',
        ];
    }
}
