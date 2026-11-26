<?php

namespace App\Http\Requests;

use App\Models\Lapak;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLapakRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Lapak::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'lapak_name' => ['required', 'string', 'max:100', Rule::unique('lapaks', 'lapak_name')],
            'address' => ['nullable', 'string', 'max:500'],
            'use_shipping' => ['nullable', 'boolean'],
            'allow_direct_consignment' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],

            // Opsional: buat akun Admin Lapak sekaligus
            'create_admin' => ['nullable', 'boolean'],
            'admin_name' => ['required_if:create_admin,1', 'nullable', 'string', 'max:255'],
            'admin_email' => ['required_if:create_admin,1', 'nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'admin_password' => ['required_if:create_admin,1', 'nullable', 'string', 'min:8', 'confirmed'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lapak_name.required' => 'Nama lapak wajib diisi.',
            'lapak_name.unique' => 'Nama lapak sudah terdaftar.',
            'admin_name.required_if' => 'Nama admin lapak wajib diisi jika membuat akun admin.',
            'admin_email.required_if' => 'Email admin lapak wajib diisi jika membuat akun admin.',
            'admin_email.unique' => 'Email tersebut sudah terdaftar pada akun lain.',
            'admin_password.required_if' => 'Kata sandi admin lapak wajib diisi.',
            'admin_password.min' => 'Kata sandi minimal 8 karakter.',
            'admin_password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'end_date.after_or_equal' => 'Tanggal selesai tugas tidak boleh sebelum tanggal mulai.',
        ];
    }
}
