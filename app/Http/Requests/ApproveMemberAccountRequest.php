<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApproveMemberAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() || $this->user()?->isAdminBase();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'mode' => ['required', Rule::in(['existing', 'new'])],
            'member_id' => ['required_if:mode,existing', 'nullable', 'integer', 'exists:members,id'],
            'member_code' => ['required_if:mode,new', 'nullable', 'string', 'max:50', Rule::unique('members', 'member_code')],
            'member_name' => ['required_if:mode,new', 'nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'member_id.required_if' => 'Silakan pilih data mitra yang akan ditautkan.',
            'member_code.required_if' => 'Kode mitra wajib diisi saat membuat data mitra baru.',
            'member_code.unique' => 'Kode mitra sudah terdaftar, gunakan kode lain.',
            'member_name.required_if' => 'Nama mitra wajib diisi saat membuat data mitra baru.',
        ];
    }
}
