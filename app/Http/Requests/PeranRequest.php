<?php

namespace App\Http\Requests;

use App\Enums\Peran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PeranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('kelola-akun');
    }

    public function rules(): array
    {
        return [
            'peran' => ['array'],
            'peran.*' => ['string', Rule::in(Peran::semuaKode())],
            'aktif' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'peran' => array_values(array_filter((array) $this->input('peran', []))),
            'aktif' => $this->boolean('aktif'),
        ]);
    }
}
