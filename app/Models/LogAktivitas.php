<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Catatan perubahan data: siapa mengubah apa, dari nilai apa ke nilai apa. */
class LogAktivitas extends Model
{
    protected $table = 'log_aktivitas';

    public $timestamps = false;

    protected $fillable = ['user_id', 'aksi', 'objek', 'objek_id', 'detail', 'ip', 'created_at'];

    protected $casts = ['created_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Detail perubahan sebagai array; kembalikan array kosong bila tidak ada. */
    public function detailArray(): array
    {
        if (! $this->detail) {
            return [];
        }

        $hasil = json_decode((string) $this->detail, true);

        return is_array($hasil) ? $hasil : ['keterangan' => (string) $this->detail];
    }

    public function scopeObjek(Builder $query, ?string $objek): Builder
    {
        return $objek ? $query->where('objek', $objek) : $query;
    }

    public function scopeCari(Builder $query, ?string $kata): Builder
    {
        $kata = trim((string) $kata);

        if ($kata === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($kata) {
            $q->where('aksi', 'like', "%{$kata}%")
                ->orWhere('objek', 'like', "%{$kata}%")
                ->orWhere('detail', 'like', "%{$kata}%")
                ->orWhereHas('user', fn (Builder $u) => $u->where('username', 'like', "%{$kata}%"));
        });
    }
}
