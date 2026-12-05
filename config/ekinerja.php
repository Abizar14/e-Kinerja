<?php

return [

    // Zona waktu untuk sapaan dan tanggal yang tampil di layar.
    'zona_waktu' => env('EKINERJA_ZONA_WAKTU', 'Asia/Jakarta'),

    /*
    |--------------------------------------------------------------------------
    | Berkas data awal
    |--------------------------------------------------------------------------
    | Dipakai DataAwalSeeder. Berkas ini berisi data yang disalin dari file
    | Excel puskesmas: pegawai, alias, posyandu, indikator mutu, dan SPM.
    */
    'berkas_data_awal' => env('EKINERJA_DATA_AWAL') ?: database_path('seed/data_awal.json'),

    /*
    |--------------------------------------------------------------------------
    | Aturan masuk aplikasi
    |--------------------------------------------------------------------------
    */
    'login' => [
        'batas_gagal' => 5,       // berapa kali salah sandi sebelum akun dikunci
        'menit_kunci' => 15,      // lama akun terkunci, dalam menit
    ],

    /*
    |--------------------------------------------------------------------------
    | Aturan kata sandi
    |--------------------------------------------------------------------------
    */
    'sandi' => [
        'panjang_minimal' => 8,
    ],

    /*
    |--------------------------------------------------------------------------
    | Jumlah baris per halaman
    |--------------------------------------------------------------------------
    */
    'per_halaman' => [
        'pegawai' => 30,
        'indikator' => 50,
        'lokasi' => 50,
        'log' => 50,
    ],

    /*
    |--------------------------------------------------------------------------
    | Pemetaan kelompok untuk indikator SPM
    |--------------------------------------------------------------------------
    | SPM 1-5 masuk Klaster 2, SPM 6-10 Klaster 3, SPM 11-12 Klaster 4.
    */
    'spm' => [
        'kelompok' => [
            1 => 'K2', 2 => 'K2', 3 => 'K2', 4 => 'K2', 5 => 'K2',
            6 => 'K3', 7 => 'K3', 8 => 'K3', 9 => 'K3', 10 => 'K3',
            11 => 'K4', 12 => 'K4',
        ],
        // Nomor SPM yang juga dihitung sebagai indikator PKP.
        'juga_pkp' => [1, 2, 3, 5, 7, 8, 9, 11, 12],
    ],

    /*
    |--------------------------------------------------------------------------
    | Kategori nilai PKP
    |--------------------------------------------------------------------------
    | Dari kaki lembar Excel PKP: Baik bila rata-rata di atas 91%, Cukup
    | 81-91%, Kurang di bawah 81%.
    */
    'pkp' => [
        'kategori' => [
            'baik' => 91,   // nilai > 91 = Baik
            'cukup' => 81,  // nilai >= 81 = Cukup, di bawahnya Kurang
        ],
        // Klaster 1 (manajemen), skala skor 0-10.
        'manajemen' => [
            'baik' => 8.5,  // nilai > 8,5 = Baik
            'cukup' => 5.5, // nilai >= 5,5 = Cukup, di bawahnya Kurang
        ],
    ],

    // Batas ukuran satu berkas bukti capaian (KB). Pastikan upload_max_filesize
    // dan post_max_size di php.ini tidak lebih kecil.
    'bukti_maks_kb' => (int) env('EKINERJA_BUKTI_MAKS_KB', 5120),

];
