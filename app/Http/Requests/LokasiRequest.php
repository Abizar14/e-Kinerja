<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class LokasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('kelola-lokasi');
    }

    public function rules(): array
    {
        return [
            'nama' => [
                'required', 'string', 'max:150',
                Rule::unique('lokasi', 'nama')->ignore($this->route('lokasi')?->id),
            ],
            'jenis' => ['required', 'string', 'max:50'],
            'kelurahan' => ['nullable', 'string', 'max:100'],
            'aktif' => ['boolean'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'pembina' => ['array'],
            'pembina.*' => ['integer', 'exists:pegawai,id'],
        ];
    }

    public function messages(): array
    {
        return ['nama.unique' => 'Nama lokasi ini sudah ada.'];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama' => trim((string) $this->input('nama')),
            'jenis' => trim((string) $this->input('jenis')) ?: 'Posyandu',
            'kelurahan' => trim((string) $this->input('kelurahan')) ?: null,
            'aktif' => $this->boolean('aktif'),
            'pembina' => array_values(array_filter((array) $this->input('pembina', []))),
        ]);
    }
}
