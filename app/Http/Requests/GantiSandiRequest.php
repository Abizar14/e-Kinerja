<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Validator;

class GantiSandiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $minimal = (int) config('ekinerja.sandi.panjang_minimal', 8);

        return [
            'sandi_lama' => ['required', 'string'],
            'sandi_baru' => [
                'required', 'string', 'min:'.$minimal, 'max:255', 'confirmed',
                'regex:/[A-Za-z]/', 'regex:/[0-9]/',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'sandi_lama' => 'kata sandi lama',
            'sandi_baru' => 'kata sandi baru',
        ];
    }

    public function messages(): array
    {
        $minimal = (int) config('ekinerja.sandi.panjang_minimal', 8);

        return [
            'sandi_baru.min' => "Kata sandi baru minimal {$minimal} karakter.",
            'sandi_baru.confirmed' => 'Ulangi kata sandi baru dengan tulisan yang sama.',
            'sandi_baru.regex' => 'Kata sandi baru harus berisi huruf dan angka.',
        ];
    }

    /** Pemeriksaan tambahan yang perlu melihat data akun. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $user = $this->user();
                $lama = (string) $this->input('sandi_lama');
                $baru = (string) $this->input('sandi_baru');

                if ($user === null) {
                    return;
                }

                if (! Hash::check($lama, $user->password)) {
                    $validator->errors()->add('sandi_lama', 'Kata sandi lama tidak sesuai.');
                }

                if ($baru !== '' && mb_stripos($baru, $user->username) !== false) {
                    $validator->errors()->add('sandi_baru', 'Kata sandi baru tidak boleh memuat username Anda.');
                }

                if ($baru !== '' && Hash::check($baru, $user->password)) {
                    $validator->errors()->add('sandi_baru', 'Kata sandi baru harus berbeda dari kata sandi lama.');
                }
            },
        ];
    }
}
