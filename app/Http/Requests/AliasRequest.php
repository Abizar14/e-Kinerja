<?php

namespace App\Http\Requests;

use App\Models\PegawaiAlias;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class AliasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('kelola-pegawai');
    }

    public function rules(): array
    {
        return [
            'alias' => ['required', 'string', 'max:150'],
        ];
    }

    /** Satu alias hanya boleh dimiliki satu pegawai. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $alias = (string) $this->input('alias');
                $pegawai = $this->route('pegawai');
                $pemilik = PegawaiAlias::pemilik($alias);

                if ($pemilik === null) {
                    return;
                }

                if ($pegawai && $pemilik->id === $pegawai->id) {
                    $validator->errors()->add('alias', 'Alias ini sudah terdaftar pada pegawai yang sama.');

                    return;
                }

                $validator->errors()->add('alias', 'Alias ini sudah dipakai oleh '.$pemilik->nama.'.');
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['alias' => trim((string) $this->input('alias'))]);
    }
}
