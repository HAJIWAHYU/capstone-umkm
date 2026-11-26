<?php

namespace App\Http\Requests;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Member::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'member_code' => ['nullable', 'string', 'max:30', 'unique:members,member_code'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],

            // Opsional: sekalian buatkan akun login Member saat Admin mendaftarkan mitra manual
            'create_account' => ['nullable', 'boolean'],
            'email' => ['required_if:create_account,1', 'nullable', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'password' => ['required_if:create_account,1', 'nullable', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'member_code.unique' => 'Kode anggota sudah terdaftar di sistem.',
            'member_code.max' => 'Kode anggota maksimal 30 karakter.',
            'name.required' => 'Nama anggota/usaha wajib diisi.',
            'name.max' => 'Nama anggota maksimal 150 karakter.',
            'phone.max' => 'Nomor telepon maksimal 30 karakter.',
            'address.max' => 'Alamat maksimal 500 karakter.',
            'email.required_if' => 'Email login wajib diisi jika membuat akun member.',
            'email.unique' => 'Email tersebut sudah terdaftar pada akun lain.',
            'password.required_if' => 'Kata sandi wajib diisi jika membuat akun member.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ];
    }
}
