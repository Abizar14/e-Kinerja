<?php

namespace App\Casts;

use App\Support\Angka;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Cast agar kolom angka tetap benar meskipun diisi dengan tulisan
 * gaya Indonesia seperti "85,5" atau "1.234,5".
 */
class AngkaIndonesia implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?float
    {
        return $value === null ? null : (float) $value;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?float
    {
        return Angka::parse($value);
    }
}
