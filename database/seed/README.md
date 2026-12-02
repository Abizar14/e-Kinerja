# Berkas data awal

Folder ini menampung satu berkas: **`data_awal.json`**.

Isinya data yang disalin dari file Excel puskesmas (daftar pegawai, posyandu,
indikator mutu, dan rekap SPM). Berkas ini **tidak** disertakan di dalam kode
karena memuat nama pegawai, jadi harus disalin sendiri ke folder ini.

```
database/seed/data_awal.json
```

Jalankan ulang seeder setelah berkasnya ada:

```bash
php artisan migrate:fresh --seed
```

Bila berkas belum ada, seeder **tidak gagal**. Tabel pengaturan dan kelompok
tetap terisi, lalu muncul pesan bahwa data pegawai dan indikator dilewati.

Jalur berkas dapat dipindah lewat `.env`:

```
EKINERJA_DATA_AWAL=/jalur/lain/data_awal.json
```

## Bentuk berkas

Lihat `contoh-data_awal.json` di folder ini sebagai contoh lengkap yang bisa
langsung dicoba.

```jsonc
{
  "pegawai": [
    {
      "no": 1,                      // nomor urut; nomor 1 otomatis jadi Kepala Puskesmas
      "nama": "Hendra Wijaya",      // nama resmi, dipakai untuk mencocokkan PJ dan pembina
      "profesi": "Dokter",
      "alias": ["dr. Hendra", "HENDRA WIJAYA"]   // cara lain nama ini ditulis di data lama
    }
  ],

  "belum_cocok": [
    { "alias": "Atul (Camar)", "keterangan": "Muncul 4 kali pada rekap BOK" }
  ],

  "posyandu": [
    {
      "nama": "Posyandu Merpati",
      "jenis": "Posyandu",
      "kelurahan": "Sukamaju",          // boleh dikosongkan, nanti ditandai di aplikasi
      "pembina": ["Hendra Wijaya"]      // harus sama persis dengan "nama" pegawai
    }
  ],

  "mutu": [
    {
      "kode": "MUT-K1-03",
      "kelompok": "K1",                 // K1-K5, PPI, KP, K3L, atau UKMP
      "jenis_pelayanan": "Manajemen umum",
      "nama": "Kelengkapan pengisian jabatan sesuai persyaratan kompetensi",
      "pj": ["Ni Ketut Asri Hartini", "Nadia Rosselini"],   // nama pegawai persis
      "pj_teks": "Asri / Nadia",        // tulisan asli di Excel, disimpan di catatan status
      "profil": true,
      "target": 100,                    // boleh "85,5"
      "operator": ">="                  // ">=" atau "<="
    }
  ],

  "spm": [
    {
      "tahun": 2026,
      "kode_spm": "SPM 6",              // menjadi kode SPM-06
      "nama": "Pelayanan kesehatan pada usia produktif",
      "target": 100,
      "sasaran_riil": "19.800",         // boleh gaya Indonesia
      "sasaran_dkk": "20.195",
      "bulanan": [1550, 1620, 1710, null, null, null, null, null, null, null, null, null]
    }
  ]
}
```

## Yang dilakukan seeder

| Bagian        | Hasil |
|---------------|-------|
| `pegawai`     | Tabel `pegawai` + `pegawai_alias`. Pegawai `no = 1` diberi jabatan "Kepala Puskesmas". |
| `belum_cocok` | Tabel `nama_belum_cocok`, sumber "Rekap frekuensi petugas BOK Oktober 2026". |
| `posyandu`    | Tabel `lokasi` + `lokasi_pembina`. Pembina dicocokkan dengan nama pegawai persis. |
| `mutu`        | Indikator tahun 2026, tipe `rasio_bulanan`, label MUTU, satuan %, status ditetapkan. `tingkat_mutu` = program untuk K1–K5, puskesmas untuk kelompok lintas. |
| `spm`         | Indikator `SPM-01`…`SPM-12` per tahun, tipe `kumulatif_sasaran`, label SPM (+ PKP untuk nomor 1, 2, 3, 5, 7, 8, 9, 11, 12), satuan "orang", target 100, status ditetapkan. |
| `bulanan`     | Tabel `capaian_awal`, dipakai pada Fase 1. |

## Nama yang tidak cocok

Nama pembina atau PJ yang tidak ditemukan di daftar pegawai **tidak dibuang**.
Nama tersebut masuk ke menu **Data perlu dicek** dengan sumber yang menjelaskan
asalnya, lalu bisa dicocokkan Admin lewat aplikasi.

Hal yang sama berlaku untuk alias kembar: bila satu alias muncul pada dua
pegawai berbeda, alias kedua tidak disimpan dan dicatat sebagai "Alias ganda
pada data awal".

## Catatan tentang jumlah alias

`alias_norm` dibuat dengan mengecilkan semua huruf dan merapatkan spasi, lalu
diberi batasan unik. Karena itu `"SETIANA"` dan `"setiana"` dihitung **satu**
alias, bukan dua. Bila jumlah alias setelah seeding lebih kecil dari jumlah
baris alias di berkas, selisihnya adalah alias yang hanya berbeda huruf
besar/kecil. Buka menu Data perlu dicek untuk melihat yang bertabrakan.

## Mengambil angka SPM dan mutu langsung dari Excel

Supaya rekap di aplikasi sama dengan Excel, bagian `spm` dan `mutu` dapat
dibuat ulang dari file Excel aslinya (bagian pegawai, alias, dan posyandu
tidak disentuh; PJ indikator mutu yang sudah ada tetap dipakai):

```bash
pip install openpyxl
python3 tools/excel_ke_data_awal.py --spm SPM_TC_2026.xlsx --mutu REKAP_Indikator_Mutu_2026.xlsx
php artisan migrate:fresh --seed
```

Skrip mencetak daftar angka Excel yang meragukan (misalnya di atas 100% atau
berupa teks seperti `<2 %`) supaya bisa dibetulkan di Excel lalu diimpor ulang.
