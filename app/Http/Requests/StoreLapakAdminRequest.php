<?php

namespace App\Http\Requests;

use App\Models\Lapak;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLapakAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Lapak|null $lapak */
        $lapak = $this->route('lapak');

        return $lapak !== null && ($this->user()?->can('manageAdmins', $lapak) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'mode' => ['required', Rule::in(['new', 'existing'])],
            'user_id' => ['required_if:mode,existing', 'nullable', 'integer', 'exists:users,id'],
            'name' => ['required_if:mode,new', 'nullable', 'string', 'max:255'],
            'email' => ['required_if:mode,new', 'nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required_if:mode,new', 'nullable', 'string', 'min:8', 'confirmed'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.required_if' => 'Silakan pilih akun admin lapak yang ingin ditugaskan.',
            'name.required_if' => 'Nama admin lapak wajib diisi.',
            'email.required_if' => 'Email admin lapak wajib diisi.',
            'email.unique' => 'Email tersebut sudah terdaftar pada akun lain.',
            'password.required_if' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'start_date.required' => 'Tanggal mulai tugas wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai tugas tidak boleh sebelum tanggal mulai.',
        ];
    }
}
