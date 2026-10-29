<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');
        return $this->user()?->can('update', $product) ?? false;
    }

    public function rules(): array
    {
        $productId = $this->route('product')?->id;

        return [
            'member_id' => ['required', 'integer', 'exists:members,id'],
            'product_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('products', 'product_code')->ignore($productId),
            ],
            'product_name' => ['required', 'string', 'max:150'],
            'member_price' => ['required', 'numeric', 'min:1'],
            'default_owner_fee' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'member_id.required' => 'Anggota pemilik produk wajib dipilih.',
            'member_id.exists' => 'Anggota yang dipilih tidak ditemukan di sistem.',
            'product_code.required' => 'Kode produk wajib diisi.',
            'product_code.unique' => 'Kode produk sudah terdaftar di sistem.',
            'product_code.max' => 'Kode produk maksimal 50 karakter.',
            'product_name.required' => 'Nama produk wajib diisi.',
            'product_name.max' => 'Nama produk maksimal 150 karakter.',
            'member_price.required' => 'Harga pokok member wajib diisi.',
            'member_price.numeric' => 'Harga pokok member harus berupa angka.',
            'member_price.min' => 'Harga pokok member harus lebih besar dari nol.',
            'default_owner_fee.required' => 'Fee owner default wajib diisi.',
            'default_owner_fee.numeric' => 'Fee owner default harus berupa angka.',
            'default_owner_fee.min' => 'Fee owner default tidak boleh bernilai negatif.',
        ];
    }
}
