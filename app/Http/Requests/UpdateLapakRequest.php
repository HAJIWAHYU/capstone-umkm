<?php

namespace App\Http\Requests;

use App\Models\Lapak;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLapakRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Lapak|null $lapak */
        $lapak = $this->route('lapak');

        return $lapak !== null && ($this->user()?->can('update', $lapak) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Lapak $lapak */
        $lapak = $this->route('lapak');

        return [
            'lapak_name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('lapaks', 'lapak_name')->ignore($lapak->id),
            ],
            'address' => ['nullable', 'string', 'max:500'],
            'use_shipping' => ['nullable', 'boolean'],
            'allow_direct_consignment' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lapak_name.required' => 'Nama lapak wajib diisi.',
            'lapak_name.unique' => 'Nama lapak sudah digunakan oleh lapak lain.',
        ];
    }
}
