<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Halaman penanda untuk modul yang akan dibangun pada Fase 1-3.
 * Isinya penjelasan singkat agar pengguna tahu apa yang akan datang.
 */
class FaseController extends Controller
{
    /** Keterangan tiap modul yang belum dibangun. */
    private const MODUL = [
        'pkp' => [
            'fase' => 2,
            'judul' => 'Penilaian Kinerja Puskesmas (PKP)',
            'ringkas' => 'Penilaian manajemen dengan skor dan cakupan program.',
            'rincian' => [
                'Klaster 1 memakai skor 0, 4, 7, atau 10 per variabel beserta bukti.',
                'Klaster 2-5 dan UKM Pengembangan memakai cakupan terhadap target sasaran.',
                'Capaian diambil dari data Fase 1 bila indikatornya sama.',
            ],
        ],
        'lokmin' => [
            'fase' => 2,
            'judul' => 'Bahan minilokakarya',
            'ringkas' => 'Bahan rapat bulanan yang bisa dicetak.',
            'rincian' => [
                'Ringkasan SPM, indikator mutu, dan PKP.',
                'Daftar indikator yang belum tercapai beserta analisa dan tindak lanjut.',
                'Bagian agenda, notulen, dan pengenalan program baru.',
                'Dapat diekspor ke PDF dan Excel.',
            ],
        ],
        'bok' => [
            'fase' => 3,
            'judul' => 'Bantuan Operasional Kesehatan (BOK)',
            'ringkas' => 'Usulan, pagu, kegiatan harian, SPJ, dan serapan dana.',
            'rincian' => [
                'Usulan kegiatan dengan status draf sampai pagu ditetapkan.',
                'Pagu per menu dirinci per triwulan.',
                'Satu petugas maksimal satu kegiatan BOK per hari.',
                'Unggah SPJ dengan batas tanggal 10 bulan berikutnya.',
                'Rekap serapan per menu, klaster, bulan, dan triwulan.',
            ],
        ],
        'pendapatan' => [
            'fase' => 3,
            'judul' => 'Pendapatan',
            'ringkas' => 'Catatan pendapatan BOK, BLUD, dan JKN.',
            'rincian' => [
                'Pencatatan dana masuk dan dana keluar.',
                'Rekap per sumber dana dan per bulan.',
            ],
        ],
    ];

    public function __invoke(string $modul): View
    {
        abort_unless(isset(self::MODUL[$modul]), 404);

        return view('fase.belum', ['modul' => self::MODUL[$modul]]);
    }

    /** Dipakai menu samping untuk menandai nomor fase. */
    public static function fase(string $modul): int
    {
        return self::MODUL[$modul]['fase'] ?? 1;
    }
}
