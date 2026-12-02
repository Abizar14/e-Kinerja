<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MasukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:60'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'username' => 'username',
            'password' => 'kata sandi',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['username' => trim(mb_strtolower((string) $this->input('username')))]);
    }
}
