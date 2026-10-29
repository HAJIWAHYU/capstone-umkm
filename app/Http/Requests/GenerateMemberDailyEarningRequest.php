<?php

namespace App\Http\Requests;

use App\Models\MemberDailyEarning;
use Illuminate\Foundation\Http\FormRequest;

class GenerateMemberDailyEarningRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', MemberDailyEarning::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'daily_sales_id' => ['required', 'integer', 'exists:daily_sales,id'],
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
            'daily_sales_id' => 'Rekap Penjualan Harian',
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
            'daily_sales_id.required' => 'Rekap penjualan harian wajib dipilih.',
            'daily_sales_id.exists' => 'Rekap penjualan harian yang dipilih tidak valid atau tidak ditemukan.',
        ];
    }
}
