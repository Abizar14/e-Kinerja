<?php

namespace App\Support;

use App\Enums\Peran;
use App\Models\Capaian;
use App\Models\Indikator;
use App\Models\User;
use App\Policies\CapaianPolicy;

/**
 * Isi kartu "Tugas Anda" di Beranda: pekerjaan yang menunggu, sesuai peran
 * akun yang sedang masuk. Satu akun bisa punya beberapa peran, jadi
 * tugasnya digabung.
 */
class TugasBeranda
{
    /**
     * Bulan yang sedang dilaporkan: bulan lalu untuk tahun berjalan,
     * Desember untuk tahun yang sudah lewat.
     */
    public static function bulanLapor(int $tahun): int
    {
        return CapaianPolicy::bulanLapor($tahun);
    }

    /**
     * @return list<array{teks: string, jumlah: int|null, tautan: string, tombol: string, penting: bool}>
     */
    public static function untuk(User $user, int $tahun): array
    {
        $bulan = self::bulanLapor($tahun);
        $namaBulan = Bulan::nama($bulan);
        $tugas = [];

        if ($user->punyaPeran(Peran::Kapus->value)) {
            $diusulkan = Indikator::query()->tahun($tahun)->where('status', 'diusulkan')->count();
            $tugas[] = [
                'teks' => $diusulkan > 0
                    ? "indikator diusulkan dan menunggu penetapan Anda. Indikator yang belum ditetapkan tidak muncul di halaman input."
                    : 'Tidak ada indikator yang menunggu penetapan.',
                'jumlah' => $diusulkan > 0 ? $diusulkan : null,
                'tautan' => route('indikator.index', ['tahun' => $tahun, 'status' => 'diusulkan']),
                'tombol' => 'Tetapkan indikator',
                'penting' => $diusulkan > 0,
            ];
        }

        if ($user->punyaPeran(Peran::Admin->value, Peran::TimMutu->value)) {
            $menunggu = Capaian::query()
                ->where('bulan', $bulan)
                ->where('status', 'terkirim')
                ->whereHas('indikator', fn ($q) => $q->tahun($tahun))
                ->count();
            $tugas[] = [
                'teks' => $menunggu > 0
                    ? "angka bulan {$namaBulan} sudah dikirim PJ dan menunggu verifikasi."
                    : "Belum ada angka bulan {$namaBulan} yang menunggu verifikasi.",
                'jumlah' => $menunggu > 0 ? $menunggu : null,
                'tautan' => route('capaian.index', ['tahun' => $tahun, 'bulan' => $bulan, 'status' => 'menunggu']),
                'tombol' => 'Verifikasi',
                'penting' => $menunggu > 0,
            ];
        }

        if ($user->pegawai_id && $user->punyaPeran('pj_program', 'pj_klaster', 'petugas')) {
            $milik = Indikator::query()
                ->tahun($tahun)
                ->where('aktif', true)
                ->where('status', 'ditetapkan')
                ->whereHas('pj', fn ($q) => $q->where('pegawai.id', $user->pegawai_id))
                ->pluck('id');

            $sudah = Capaian::query()
                ->whereIn('indikator_id', $milik)
                ->where('bulan', $bulan)
                ->count();
            $belum = $milik->count() - $sudah;
            $dikembalikan = Capaian::query()
                ->whereIn('indikator_id', $milik)
                ->where('status', 'draf')
                ->whereNotNull('catatan_verifikasi')
                ->get();

            foreach ($dikembalikan->groupBy('bulan') as $bulanKembali => $baris) {
                $tugas[] = [
                    'teks' => 'angka bulan '.Bulan::nama((int) $bulanKembali).' dikembalikan Tim Mutu untuk diperbaiki. Lihat alasannya di kolom Status.',
                    'jumlah' => $baris->count(),
                    'tautan' => route('capaian.index', ['tahun' => $tahun, 'bulan' => $bulanKembali]),
                    'tombol' => 'Perbaiki',
                    'penting' => true,
                ];
            }
            $batas = CapaianPolicy::keteranganBatas($tahun, $bulan);

            $tugas[] = [
                'teks' => match (true) {
                    $milik->isEmpty() => 'Belum ada indikator ditetapkan dengan Anda sebagai PJ. Minta Admin atau Tim Mutu mengisi PJ indikator.',
                    $belum > 0 => "dari {$milik->count()} indikator Anda belum diisi untuk bulan {$namaBulan}. {$batas}.",
                    default => "Semua {$milik->count()} indikator Anda sudah diisi untuk bulan {$namaBulan}.",
                },
                'jumlah' => $belum > 0 ? $belum : null,
                'tautan' => route('capaian.index', ['tahun' => $tahun, 'bulan' => $bulan]),
                'tombol' => 'Isi capaian',
                'penting' => $belum > 0,
            ];
        }

        if ($user->punyaPeran(Peran::Admin->value, Peran::Kapus->value)) {
            $tugas[] = [
                'teks' => 'Periksa nama yang belum cocok dan capaian yang janggal (di atas 100%).',
                'jumlah' => null,
                'tautan' => route('cekdata.index'),
                'tombol' => 'Data perlu dicek',
                'penting' => false,
            ];
        }

        if ($tugas === [] || $user->punyaPeran(Peran::Kapus->value, Peran::Dinkes->value)) {
            $tugas[] = [
                'teks' => 'Lihat capaian SPM dan indikator mutu per bulan, semester, dan setahun.',
                'jumlah' => null,
                'tautan' => route('rekap.mutu', ['tahun' => $tahun]),
                'tombol' => 'Rekap indikator mutu',
                'penting' => false,
            ];
        }

        return $tugas;
    }

    /** Penjelasan hak tiap peran milik akun, untuk ditampilkan di kartu. */
    public static function hak(User $user): array
    {
        $hasil = [];
        foreach ($user->peran() as $kode) {
            $peran = Peran::tryFrom($kode);
            if ($peran) {
                $hasil[$peran->nama()] = $peran->keterangan();
            }
        }

        return $hasil;
    }
}
