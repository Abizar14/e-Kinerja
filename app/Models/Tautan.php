<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tautan web pelaporan (aplikasi pusat, provinsi, atau kota) yang diisi puskesmas. */
class Tautan extends Model
{
    protected $table = 'tautan';

    public const TINGKAT = [
        'pusat' => 'Pusat',
        'provinsi' => 'Provinsi',
        'kabkota' => 'Kab/Kota',
        'puskesmas' => 'Puskesmas',
    ];

    protected $fillable = ['kelompok_id', 'bagian', 'nama', 'url', 'keterangan', 'tingkat', 'urutan', 'aktif'];

    protected $casts = [
        'urutan' => 'integer',
        'aktif' => 'boolean',
    ];

    public function kelompok(): BelongsTo
    {
        return $this->belongsTo(Kelompok::class, 'kelompok_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    /** Nama domain tanpa "www.", untuk ditampilkan di bawah nama tautan. */
    public function domain(): string
    {
        $host = (string) parse_url($this->url, PHP_URL_HOST);

        return preg_replace('/^www\./i', '', $host) ?: $this->url;
    }

    public function namaTingkat(): ?string
    {
        return self::TINGKAT[$this->tingkat] ?? null;
    }

    /**
     * Tautan dikelompokkan per klaster sesuai urutan klaster; yang tanpa
     * klaster masuk "Umum" di paling akhir.
     *
     * @return array<string, Collection<int, Tautan>>
     */
    public static function perKelompok(bool $hanyaAktif = true, ?string $cari = null): array
    {
        $daftar = self::query()
            ->with('kelompok')
            ->when($hanyaAktif, fn ($q) => $q->aktif())
            ->when($cari, function ($q, $cari) {
                $pola = '%'.str_replace(['%', '_'], ['\%', '\_'], $cari).'%';
                $q->where(fn ($w) => $w->where('nama', 'like', $pola)
                    ->orWhere('bagian', 'like', $pola)
                    ->orWhere('keterangan', 'like', $pola)
                    ->orWhere('url', 'like', $pola));
            })
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        return $daftar
            ->sortBy(fn (Tautan $t) => [$t->kelompok->urutan ?? PHP_INT_MAX, $t->kelompok->kode ?? 'zzz'])
            ->groupBy(fn (Tautan $t) => $t->kelompok->nama ?? 'Umum')
            ->all();
    }
}
