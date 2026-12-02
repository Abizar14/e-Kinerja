<?php

namespace App\Models;

use App\Enums\Peran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

/** Akun untuk masuk aplikasi. Login memakai username. */
class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'pegawai_id', 'username', 'password', 'harus_ganti_sandi', 'aktif',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'password' => 'hashed',
        'harus_ganti_sandi' => 'boolean',
        'aktif' => 'boolean',
        'gagal_login' => 'integer',
        'kunci_sampai' => 'datetime',
        'login_terakhir' => 'datetime',
    ];

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    /** Nama yang ditampilkan di topbar. */
    public function namaTampil(): string
    {
        return $this->pegawai?->nama ?? $this->username;
    }

    // ------------------------------------------------------------------
    // Peran
    // ------------------------------------------------------------------

    /** Daftar kode peran milik akun ini. */
    public function peran(): array
    {
        return DB::table('user_peran')
            ->where('user_id', $this->id)
            ->pluck('peran_kode')
            ->all();
    }

    /** Nama peran untuk ditampilkan, mis. "Admin, Tim Mutu". */
    public function peranTampil(): string
    {
        $nama = array_map(fn (string $kode) => Peran::namaDari($kode), $this->peran());
        sort($nama);

        return $nama === [] ? 'Tanpa peran' : implode(', ', $nama);
    }

    public function punyaPeran(string ...$kode): bool
    {
        return array_intersect($kode, $this->peran()) !== [];
    }

    public function adalahAdmin(): bool
    {
        return $this->punyaPeran(Peran::Admin->value);
    }

    public function adalahKapus(): bool
    {
        return $this->punyaPeran(Peran::Kapus->value);
    }

    /** Ganti seluruh daftar peran akun ini. */
    public function aturPeran(array $kode): void
    {
        $sah = array_values(array_unique(array_intersect($kode, Peran::semuaKode())));

        DB::table('user_peran')->where('user_id', $this->id)->delete();

        foreach ($sah as $satu) {
            DB::table('user_peran')->insert(['user_id' => $this->id, 'peran_kode' => $satu]);
        }
    }

    public function tambahPeran(string $kode): void
    {
        if (! in_array($kode, Peran::semuaKode(), true) || $this->punyaPeran($kode)) {
            return;
        }

        DB::table('user_peran')->insert(['user_id' => $this->id, 'peran_kode' => $kode]);
    }

    // ------------------------------------------------------------------
    // Penguncian akun
    // ------------------------------------------------------------------

    public function terkunci(): bool
    {
        return $this->kunci_sampai !== null && $this->kunci_sampai->isFuture();
    }

    public function sisaMenitKunci(): int
    {
        if (! $this->terkunci()) {
            return 0;
        }

        return max(1, (int) ceil(now()->diffInMinutes($this->kunci_sampai, true)));
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    /** Jumlah admin yang masih aktif; dipakai agar admin terakhir tidak hilang. */
    public static function jumlahAdminAktif(): int
    {
        return static::query()
            ->where('aktif', true)
            ->whereIn('id', DB::table('user_peran')->where('peran_kode', Peran::Admin->value)->pluck('user_id'))
            ->count();
    }
}
