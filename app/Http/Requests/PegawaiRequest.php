<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PegawaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('kelola-pegawai');
    }

    public function rules(): array
    {
        $id = $this->route('pegawai')?->id;

        return [
            'nama' => ['required', 'string', 'max:150'],
            'nip' => [
                'nullable', 'string', 'max:30', 'regex:/^[0-9]+$/',
                Rule::unique('pegawai', 'nip')->ignore($id),
            ],
            'profesi' => ['nullable', 'string', 'max:100'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'kelompok_id' => ['nullable', 'integer', 'exists:kelompok,id'],
            'aktif' => ['boolean'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama' => 'nama',
            'nip' => 'NIP',
            'kelompok_id' => 'klaster/kelompok',
        ];
    }

    public function messages(): array
    {
        return [
            'nip.regex' => 'NIP hanya boleh berisi angka.',
            'nip.unique' => 'NIP ini sudah dipakai pegawai lain.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama' => trim((string) $this->input('nama')),
            'nip' => trim((string) $this->input('nip')) ?: null,
            'kelompok_id' => $this->input('kelompok_id') ?: null,
            'aktif' => $this->boolean('aktif'),
        ]);
    }
}
