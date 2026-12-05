<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Pengaturan aplikasi: nama puskesmas, kabupaten, tahun aktif,
 * dan batas tanggal input capaian.
 */
class Setting extends Model
{
    protected $table = 'settings';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    /** Nilai bawaan bila pengaturan belum pernah disimpan. */
    public const BAWAAN = [
        'nama_puskesmas' => 'Puskesmas',
        'nama_kabupaten' => 'Kabupaten',
        'tahun_aktif' => '2026',
        'batas_input_tanggal' => '5',
        // Kop surat dan penandatangan untuk draf undangan minilokakarya.
        'kop_instansi' => '',
        'kop_logo' => '',
        'kop_alamat' => '',
        'kepala_nama' => '',
        'kepala_pangkat' => '',
        'kepala_nip' => '',
    ];

    /** Simpan nilai yang sudah dibaca agar tidak bolak-balik ke basis data. */
    protected static array $ingatan = [];

    public static function ambil(string $key, mixed $bawaan = null): mixed
    {
        if (array_key_exists($key, static::$ingatan)) {
            return static::$ingatan[$key];
        }

        $baris = static::find($key);
        $nilai = $baris?->value ?? $bawaan ?? (self::BAWAAN[$key] ?? null);

        return static::$ingatan[$key] = $nilai;
    }

    public static function simpan(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        static::$ingatan[$key] = (string) $value;
    }

    public static function lupakanIngatan(): void
    {
        static::$ingatan = [];
    }

    public static function tahunAktif(): int
    {
        return (int) static::ambil('tahun_aktif');
    }

    public static function namaPuskesmas(): string
    {
        return (string) static::ambil('nama_puskesmas');
    }
}
