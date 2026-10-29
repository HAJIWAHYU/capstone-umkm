<?php

namespace App\Http\Requests;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Payment::class) ?? false;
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
            'earning_ids' => ['required', 'array', 'min:1'],
            'earning_ids.*' => ['required', 'integer', 'exists:member_daily_earnings,id'],
            'payment_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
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
            'member_id' => 'Mitra Member',
            'earning_ids' => 'Daftar Tagihan Pendapatan',
            'earning_ids.*' => 'Tagihan Pendapatan',
            'payment_date' => 'Tanggal Pembayaran',
            'payment_method' => 'Metode Pembayaran',
            'notes' => 'Catatan Pembayaran',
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
            'member_id.required' => 'Mitra member penerima pembayaran wajib dipilih.',
            'member_id.exists' => 'Data mitra member tidak valid.',
            'earning_ids.required' => 'Minimal harus memilih satu tagihan pendapatan untuk dicairkan.',
            'earning_ids.min' => 'Minimal harus memilih satu tagihan pendapatan untuk dicairkan.',
            'payment_date.required' => 'Tanggal pembayaran aktual wajib diisi.',
            'payment_date.date' => 'Format tanggal pembayaran tidak valid.',
            'payment_method.required' => 'Metode pembayaran wajib dipilih.',
        ];
    }
}
