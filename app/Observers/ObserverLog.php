<?php

namespace App\Observers;

use App\Support\Catat;
use Illuminate\Database\Eloquent\Model;

/**
 * Observer umum yang mencatat setiap perubahan data master ke log_aktivitas,
 * beserta nilai lama dan nilai baru.
 */
class ObserverLog
{
    /** Kolom yang tidak pernah ditulis ke log. */
    private const DISEMBUNYIKAN = ['password', 'remember_token', 'created_at', 'updated_at'];

    public function created(Model $model): void
    {
        Catat::tulis('tambah', $this->objek($model), $this->objekId($model), [
            'baru' => $this->bersih($model->getAttributes()),
        ] + $this->kunciTambahan($model));
    }

    public function updated(Model $model): void
    {
        $berubah = $this->bersih($model->getChanges());

        if ($berubah === []) {
            return;
        }

        $detail = [];

        foreach ($berubah as $kolom => $nilaiBaru) {
            $detail[$kolom] = [
                'lama' => $this->rapikan($model->getOriginal($kolom)),
                'baru' => $this->rapikan($nilaiBaru),
            ];
        }

        Catat::tulis('ubah', $this->objek($model), $this->objekId($model), $detail + $this->kunciTambahan($model));
    }

    public function deleted(Model $model): void
    {
        Catat::tulis('hapus', $this->objek($model), $this->objekId($model), [
            'lama' => $this->bersih($model->getOriginal()),
        ] + $this->kunciTambahan($model));
    }

    /** Nama tabel dipakai sebagai nama jenis data di log. */
    private function objek(Model $model): string
    {
        return $model->getTable();
    }

    /** Hanya kunci berupa angka yang disimpan di kolom objek_id. */
    private function objekId(Model $model): ?int
    {
        $kunci = $model->getKey();

        return is_numeric($kunci) ? (int) $kunci : null;
    }

    /** Untuk tabel dengan kunci bukan angka (mis. settings), simpan kuncinya di detail. */
    private function kunciTambahan(Model $model): array
    {
        $kunci = $model->getKey();

        return is_numeric($kunci) ? [] : ['kunci' => (string) $kunci];
    }

    private function bersih(array $data): array
    {
        foreach (self::DISEMBUNYIKAN as $kolom) {
            unset($data[$kolom]);
        }

        return array_map(fn ($nilai) => $this->rapikan($nilai), $data);
    }

    private function rapikan(mixed $nilai): mixed
    {
        if (is_bool($nilai)) {
            return $nilai ? 'ya' : 'tidak';
        }

        if ($nilai instanceof \DateTimeInterface) {
            return $nilai->format('Y-m-d H:i:s');
        }

        if (is_array($nilai)) {
            return json_encode($nilai, JSON_UNESCAPED_UNICODE);
        }

        return $nilai;
    }
}
