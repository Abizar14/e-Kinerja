<?php

namespace App\Http\Requests;

use App\Enums\Peran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AkunRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('kelola-akun');
    }

    public function rules(): array
    {
        return [
            'username' => [
                'required', 'string', 'min:3', 'max:60', 'regex:/^[a-z0-9._-]+$/',
                Rule::unique('users', 'username'),
            ],
            'peran' => ['array'],
            'peran.*' => ['string', Rule::in(Peran::semuaKode())],
        ];
    }

    public function messages(): array
    {
        return [
            'username.regex' => 'Username hanya boleh berisi huruf kecil, angka, titik, garis bawah, dan tanda hubung.',
            'username.unique' => 'Username ini sudah dipakai akun lain.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => trim(mb_strtolower((string) $this->input('username'))),
            'peran' => array_values(array_filter((array) $this->input('peran', []))),
        ]);
    }
}
