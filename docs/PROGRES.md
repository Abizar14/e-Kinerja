# Progres e-Kinerja Puskesmas

Dokumen ini mencatat apa yang **sudah jadi**, apa yang **belum**, apa yang
**perlu dicoba** setelah Fase 1, dan **langkah berikutnya**. Acuan utamanya
adalah PRD *Web Kinerja Puskesmas* versi 1.0 (1 Desember 2026). Kode di dalam
kurung, misalnya (F1.1) atau (R2), menunjuk ke nomor bagian di PRD.

Centang `[x]` berarti sudah ada di aplikasi dan sudah diuji dengan tes otomatis.

Terakhir diperbarui: 3 Desember 2026.

---

## 1. Gambaran singkat: Excel dan web

| | Peran | Kapan dipakai |
|---|---|---|
| **File Excel** | Data awal dan patokan | Diimpor sekali dengan `php artisan ekinerja:impor-excel`. Boleh diulang kalau Excel dibetulkan; isian dari web tidak akan tertimpa. |
| **Aplikasi web** | Tempat kerja rutin | Mulai **November 2026**, capaian diisi lewat menu **Input capaian bulanan**, bukan lagi di Excel. |

Alur rutin di web:

1. **Admin / Tim Mutu** menyusun indikator, target, dan sifat datanya (menu *Indikator & target*).
2. **Tim Mutu** mengusulkan, lalu **Kepala Puskesmas** menetapkan indikator.
3. **PJ Program** mengisi pembilang dan penyebut setiap bulan, paling lambat tanggal batas (bawaan: tanggal 5 bulan berikutnya).
4. **Tim Mutu** memverifikasi dan mengunci angka bulanan.
5. Rekap SPM dan mutu terhitung otomatis.

Aturan hitung (sesuai PRD):

- Persen selalu dihitung sistem dari pembilang ÷ penyebut (R1).
- Total triwulan, semester, dan setahun = Σ pembilang ÷ Σ penyebut (R2).
- Indikator bersifat **kumulatif** (misalnya imunisasi) memakai capaian bulan terakhir (R2).
- **Pengecualian data impor 2026:** bulan Januari–Oktober 2026 dari Excel hanya berisi persen, jadi periode yang memuatnya dihitung rata-rata persen seperti di Excel dan diberi keterangan "ada data impor Excel".
- Status warna: ✓ Tercapai (≥ target), ! Mendekati (≥ 80% target), ✕ Kurang (< 80% target). Untuk "semakin kecil semakin baik", aturannya dibalik (R4).

---

## 2. Checklist

### Fase 0: Fondasi

- [x] Login, wajib ganti sandi saat login pertama, reset sandi oleh Admin (F0.1)
- [x] Akun terkunci 15 menit setelah 5 kali salah sandi
- [x] Keluar otomatis setelah 30 menit tidak aktif (F0.1; atur lewat `SESSION_LIFETIME` di `.env`)
- [x] 8 peran: Admin, Kepala Puskesmas, Tim Mutu, PJ Klaster, PJ Program, PJ Keuangan, Petugas, Dinkes (bagian 3)
- [x] Master pegawai, nama alias, dan pembuatan akun massal (F0.2)
- [x] Master klaster dan kelompok: K1–K5, PPI, KP, K3, UKMP (F0.3)
- [x] Master indikator dengan label SPM, PKP, MUTU, dan INM, PJ lebih dari satu, salin dari tahun lalu (F0.4)
- [x] Sifat data indikator: bulanan atau kumulatif (F0.4, R2)
- [x] Target "semakin kecil semakin baik" ditampilkan sebagai batas maksimal, misalnya "maks. 2%" (F0.4 `batas_maks`)
- [x] Penanda indikator yang boleh di atas 100% (F1.1)
- [x] Alur penetapan: Draf → Diusulkan → Ditetapkan oleh Kepala Puskesmas
- [x] Master sasaran riil dan DKK (F0.5)
- [x] Master posyandu dan lokasi (F0.6)
- [x] Menu "Data perlu dicek": nama belum cocok, indikator tanpa PJ atau target, capaian di atas 100%
- [x] Log aktivitas (siapa, kapan, data sebelum dan sesudah)
- [x] Halaman tidak diindeks mesin pencari dan dipaksa HTTPS di server
- [x] Halaman galat berbahasa Indonesia (403, 404, 419, 429, 500, 503); sesi habis saat menekan Simpan diarahkan ke halaman masuk dengan pesan, bukan "Page Expired"
- [x] Tautan pelaporan: daftar web pelaporan pusat, provinsi, dan kota per klaster, tampil di Beranda; dikelola Admin dan Tim Mutu, bisa diimpor dari JSON
- [x] Tampilan bertema kesehatan dengan grafik beranimasi (Beranda, Rekap SPM, Rekap mutu, halaman masuk)

### Fase 1: Indikator Mutu dan SPM

- [x] Input capaian bulanan berupa pembilang dan penyebut, persen dihitung sistem (F1.1)
- [x] Pembilang tidak boleh melebihi penyebut, kecuali indikator bertanda "boleh di atas 100%" (F1.1)
- [x] Penyebut 0 ditampilkan sebagai "Tidak ada sasaran bulan ini", bukan error (F1.1)
- [x] Analisa dan RTL wajib diisi bila capaian di bawah target (F1.1); bila sudah diisi, angka di bawah target tetap terkirim ke Tim Mutu
- [x] Penyebut tetap per indikator: diisi Tim Mutu di data indikator, di halaman input terisi otomatis dan terkunci, PJ cukup mengisi pembilang
- [x] Batas tanggal input: PJ ditolak setelah lewat batas, Admin dan Tim Mutu tetap boleh mengisi (F1.2)
- [x] Verifikasi dan kunci oleh Tim Mutu; buka kunci wajib alasan dan tercatat di log (F1.2, R8)
- [x] Rekap mutu per kelompok (K1–K5, PPI, KP, K3) dengan kolom Januari–Desember, semester 1 dan 2, dan setahun (F1.3)
- [x] Angka bulanan diberi warna hijau, kuning, atau merah; kolom Kode tetap di kiri saat tabel digeser (F1.3, bagian 9.1)
- [x] Status tiga warna: Tercapai, Mendekati, Kurang (R4)
- [x] Input SPM berupa jumlah orang per bulan; SPM berlabel PKP cukup diinput sekali (F1.4)
- [x] Rekap SPM: per bulan, TW1–TW4, total, sasaran riil dan DKK, % riil, % DKK (F1.5)
- [x] Grafik kumulatif SPM dengan garis sasaran 100% (F1.5)
- [x] Perbandingan SPM dengan tahun 2025 (F1.5)
- [x] Impor Excel SPM dan mutu cukup dengan PHP, aman diulang, tidak menimpa isian web
- [x] Impor menyarankan indikator yang kemungkinan kumulatif dan mencetak angka Excel yang meragukan

### Fase 2: PKP, Dashboard, Minilokakarya, Ekspor

- [x] Penilaian manajemen Klaster 1 dengan skor 0/4/7/10 (F2.1), menu **PKP** bagian Klaster 1
  - Ikut diimpor oleh `ekinerja:impor-pkp` dari lembar "Klaster 1": 52 variabel menjadi indikator `PKP-K1-nn` beserta keterangan tiap skor.
  - PJ memilih skor di Capaian bulanan (pilihan berketerangan). Skor variabel = skor bulan terakhir; nilai Klaster 1 = rata-rata kelompok, skala 0–10.
  - [x] Unggah berkas bukti (PDF, foto, Word, Excel, PowerPoint; maks. 5 MB, 10 berkas per indikator per bulan) di kolom analisa halaman Capaian bulanan, ikut tombol Simpan. Bisa diunduh semua peran yang boleh melihat data, juga di halaman Periksa.
- [x] Penilaian cakupan Klaster 2–5 dan UKM Pengembangan, termasuk rumus sub-variabel dan variabel PKP (F2.2)
  - Impor dari Excel PKP: `ekinerja:impor-pkp`. Indikator yang angkanya sama dengan SPM memakai angka SPM (tidak diisi dua kali).
  - PJ mengisi jumlah per bulan di Input capaian; sasaran PKP menjadi penyebut otomatis.
- [x] Grafik PKP dan kategori Baik, Cukup, atau Kurang (F2.3), menu **PKP**
- [x] PJ untuk banyak indikator sekaligus (centang di daftar Indikator & target)
- [x] Impor penyebut tetap indikator mutu dari templat: `ekinerja:impor-penyebut`
- [x] Indikator "terlaksana atau tidak" bisa dijawab **Ya/Tidak** (centang *Jawaban Ya/Tidak* di form indikator, atau kolom "Ya/Tidak" berisi `ya` di templat penyebut). Disimpan 1/1 atau 0/1; setahun = persen bulan terlaksana
- [x] Dashboard di Beranda (F2.4): rata-rata SPM terhadap target proporsional, persen mutu tercapai, nilai PKP, jumlah belum diisi; filter bulan dan klaster; daftar "Perlu perhatian" (di bawah target, analisa kosong, belum diisi per PJ)
- [x] Bahan minilokakarya bulanan (F2.5), menu **Laporan > Bahan minilokakarya**: ringkasan, indikator merah dengan analisa/RTL, SPM, mutu, PKP, belum diisi per PJ, catatan rapat; tombol **Cetak / simpan PDF** (A4 mendatar)
- [x] Draf undangan lokmin (nota dinas + lampiran agenda) dan daftar hadir, siap dicetak A4 tegak; templat agenda lokmin; kop surat (logo di kiri, judul bertingkat, alamat, garis tebal-tipis seperti kop dinas) dan penandatangan di Pengaturan. Surat resmi tetap dinomori dan di-TTE di aplikasi persuratan.
- [x] Ekspor Excel (F2.6), menu **Laporan > Ekspor Excel** dan tombol **Unduh Excel** di halaman rekap SPM, mutu, dan PKP
- [x] **Definisi & cara hitung** per indikator: dilipat di bawah nama indikator pada Capaian bulanan dan rekap SPM, mutu, dan PKP (definisi operasional, rumus, pembilang, penyebut, target)
  - Klaster 2–5 dan pengembangan: dari Excel PKP. Indikator SPM yang ditautkan ke PKP ikut dilengkapi bila masih kosong.
  - Lembar "Mutu" Excel PKP dibaca untuk definisi saja: dipasangkan dengan indikator mutu yang namanya mirip; yang ragu hanya dilaporkan. Kolom yang sudah terisi tidak ditimpa.
  - Indikator mutu yang tidak ada di lembar Mutu diisi Tim Mutu lewat form indikator atau kolom **Definisi operasional** di templat penyebut.
- [x] Sasaran, target, target sasaran (T), cara hitung, dan letak PKP bisa diubah di form indikator (bagian **Penilaian PKP**); tautan **Lengkapi** di rekap PKP untuk indikator yang sasarannya kosong
- [x] Label indikator PKP yang memakai angka SPM ditulis **angka dari SPM**
- [x] Pencarian di daftar Indikator & target juga mencari nama program/variabel PKP, untuk memberi PJ massal per program (Excel SPM dan PKP tidak punya kolom PJ)

### Fase 3: BOK (belum)

- [ ] Usulan dan pagu BOK beserta riwayat revisi (F3.1)
- [ ] Kegiatan harian dengan aturan anti-double: 1 petugas, 1 kegiatan per tanggal (F3.2, R6)
- [ ] Unggah SPJ, batas tanggal 10, dan pengingat H-3 (F3.3, R7)
- [ ] Verifikasi keuangan (F3.4)
- [ ] Serapan dan evaluasi triwulan (F3.5)
- [ ] Pendapatan BOK, BLUD, dan JKN (F3.6)
- [ ] Impor data BOK 2027 yang sudah berjalan (F3.7)

### Catatan yang masih terbuka

- [ ] Isi Excel berupa teks seperti `<2 %` (MUT-K5-07) tidak bisa dijadikan angka. Isi ulang lewat web dengan pembilang dan penyebut.
- [ ] Salah ketik yang masih di bawah 100%, misalnya `10.01` di MUT-KP-03 bulan Februari, tidak terdeteksi otomatis. Perlu dibetulkan manual.

---

## 3. Yang perlu dicoba setelah Fase 1 (uji terima)

Lakukan di laptop setelah `git pull`, `php artisan migrate`, dan
`php artisan optimize:clear`.

**Akun uji.** Jalankan impor Excel dulu (langkah A pertama), lalu:

```
php artisan ekinerja:akun-uji
```

Perintah ini membuat lima akun dengan kata sandi `Uji12345`:

| Username | Peran | Dipakai di langkah |
|---|---|---|
| `uji.admin` | Admin | A, B: impor, pengaturan indikator, Data perlu dicek, Log aktivitas |
| `uji.kapus` | Kepala Puskesmas | B: menetapkan indikator yang diubah |
| `uji.mutu` | Tim Mutu | B, D: ubah indikator, verifikasi, buka kunci, isi bulan lewat batas |
| `uji.pj` | PJ Program | C: isi capaian. Menjadi PJ SPM-01, MUT-K1-02, MUT-K2-04, MUT-K5-07 (PJ asli tetap ada) |
| `uji.dinkes` | Dinkes | F: hanya melihat |

Setelah masuk, lihat kotak **Tugas Anda** di Beranda. Isinya berbeda untuk tiap
akun dan langsung menunjuk halaman yang perlu dibuka:

| Akun | Yang tampil di "Tugas Anda" | Yang tidak bisa dilakukan |
|---|---|---|
| Admin | Angka yang menunggu verifikasi, Data perlu dicek | Menetapkan indikator |
| Kepala Puskesmas | Indikator yang menunggu penetapan, Data perlu dicek, Rekap | Mengisi atau memverifikasi capaian, mengubah indikator, Pengaturan |
| Tim Mutu | Angka bulan lalu yang menunggu verifikasi | Menetapkan indikator, Data perlu dicek, Log |
| PJ Program | Indikator miliknya yang belum diisi dan batas tanggalnya | Melihat indikator orang lain, mengisi setelah batas |
| Dinkes | Rekap | Mengisi atau mengubah apa pun |

Pakai jendela penyamaran (incognito) atau browser lain supaya bisa masuk dengan
dua akun sekaligus, mis. PJ di Chrome dan Tim Mutu di jendela penyamaran.
Setelah uji selesai dan sebelum aplikasi dipakai sungguhan, hapus akunnya dengan
`php artisan ekinerja:akun-uji --hapus`. Angka capaian yang diisi saat uji tidak
ikut terhapus.

### A. Persiapan data

- [ ] Jalankan `php artisan ekinerja:impor-excel --spm="SPM_TC_2026.xlsx" --mutu="REKAP_Indikator_Mutu_2026.xlsx"`. Hasilnya harus 24 indikator SPM dan 63 indikator mutu.
- [ ] Buka **Rekap SPM 2026** dan bandingkan dengan Excel. SPM-01 harus 63,15% DKK, SPM-06 harus 52,17%.
- [ ] Buka **Rekap indikator mutu 2026**. Urutannya harus Klaster 1–5, PPI, Keselamatan Pasien, K3, dan kolom Januari–Desember harus terisi.

### B. Pengaturan indikator (akun Admin atau Tim Mutu)

- [ ] Buka MUT-K2-04 (imunisasi), ubah **Sifat data** menjadi **Kumulatif**, lalu simpan. Statusnya harus kembali "diusulkan".
- [ ] Masuk sebagai **Kepala Puskesmas** dan tetapkan MUT-K2-04. Di rekap, nilai setahunnya harus 82,43% dengan status **Mendekati**.
- [ ] Buka MUT-K5-07 (rujukan). Targetnya harus tampil "maks. 2%".
- [ ] Buka satu indikator rasio, isi **Penyebut tetap** (mis. 45), lalu simpan. Status kembali "Diusulkan" dan perlu ditetapkan Kepala Puskesmas. Di halaman input, kolom penyebut indikator itu terkunci berisi 45.
- [ ] Buka **Data perlu dicek**. Bagian "Capaian di atas 100%" harus berisi antara lain MUT-K5-01 (166%) dan MUT-K3-01 (200%).
- [ ] Cocokkan beberapa nama PJ yang belum dikenali dengan pegawai.

### C. Input capaian (akun PJ Program)

Pilih bulan yang **belum lewat batas**, misalnya November 2026 sebelum 5 Desember.

- [ ] Isi pembilang 9, penyebut 10. Hasilnya harus 90%.
- [ ] Isi pembilang 12, penyebut 10. Harus muncul peringatan "pembilang lebih besar dari penyebut" dan angkanya tidak tersimpan.
- [ ] Isi pembilang 0, penyebut 0. Harus tampil "Tidak ada sasaran bulan ini".
- [ ] Isi angka di bawah target tanpa analisa. Tidak boleh tersimpan sebelum analisa dan RTL diisi.
- [ ] Coba isi bulan yang sudah lewat batas, misalnya Oktober. PJ harus ditolak.
- [ ] Pastikan PJ hanya melihat indikator miliknya sendiri.
- [ ] Buka menu **Input capaian bulanan** tanpa memilih bulan. Yang terbuka harus bulan lalu (bulan yang sedang dilaporkan), bukan bulan berjalan.
- [ ] Pilih bulan berjalan. Harus ada peringatan kuning "masih berjalan". Pilih bulan depan: kotak isian tidak muncul.
- [ ] Isi angka di bulan yang salah, lalu kosongkan lagi semua kolomnya dan simpan. Angka itu harus terhapus.
- [ ] Isi SPM-01 dengan jumlah orang bulan ini, misalnya 32. Kolom Hasil harus menampilkan "Sampai bulan ini: … dari sasaran 483 (…%)", tanpa tanda "Di bawah target".
- [ ] Tekan **Simpan** lagi tanpa mengubah angka. Harus muncul "Tidak ada angka yang berubah", dan kolom Status menulis nama pengisinya.

### D. Verifikasi (akun Tim Mutu)

Verifikasi artinya **angkanya benar**, bukan targetnya tercapai. Angka di bawah
target boleh diverifikasi asal analisa dan RTL sudah diisi PJ.

- [ ] Di Beranda klik **Verifikasi**. Halaman terbuka dalam mode **Periksa**: hanya indikator yang menunggu, tanpa kotak isian.
- [ ] Tekan **Periksa** pada satu indikator. Halaman pemeriksaan menampilkan target, hasil, analisa, RTL, bulan sebelumnya, dan hasil cek otomatis.
- [ ] Tekan **Ya, verifikasi dan kunci**. Kembali ke daftar, indikator itu hilang dari daftar "menunggu".
- [ ] Periksa indikator lain, isi alasan di **Kembalikan ke PJ**, lalu kirim. Tanpa alasan harus ditolak.
- [ ] Sebagai PJ: status indikator itu **Dikembalikan** beserta alasannya, dan Beranda menampilkan tugas "Perbaiki". Ubah angka atau analisanya lalu simpan; status kembali Terkirim.
- [ ] Angka di bawah target tanpa analisa (mis. data lama): tombol verifikasi tidak ada, hanya bisa dikembalikan.
- [ ] Tekan **Verifikasi semua yang menunggu**. Muncul halaman konfirmasi berisi daftar yang akan dikunci dan yang tidak ikut. Tekan **Ya, verifikasi N angka**.
- [ ] Sebagai PJ, angka yang terverifikasi hanya bisa dilihat.
- [ ] Tim Mutu klik **Buka kunci** pada indikator terverifikasi. Tanpa alasan ditolak; dengan alasan, status kembali Terkirim dan alasannya tercatat di **Log aktivitas** (akun Admin).
- [ ] Tim Mutu pilih mode **Isi atas nama PJ**, pilih bulan yang sudah lewat batas, lalu isi satu angka. Harus berhasil.

### E. Rekap setelah ada isian web

- [ ] **Rekap indikator mutu**: angka November muncul di kolom Nov dengan warna sesuai target (hijau/kuning/merah).
- [ ] Angka November yang belum diverifikasi diberi tanda **\*** di sebelahnya. Setelah diverifikasi Tim Mutu, tandanya hilang.
- [ ] Indikator yang semester 2-nya memuat Juli–Oktober dari Excel tetap bertanda "ada data impor Excel". Mulai 2027 tanda ini tidak muncul lagi.
- [ ] **Rekap SPM**: isi SPM-01 November (jumlah orang). Total, % DKK, dan grafik kumulatif ikut bertambah, mis. 305 + 32 = 337 dari sasaran 483 = 69,77%.
- [ ] Indikator kumulatif (MUT-K2-04 bila sifatnya sudah diubah ke Kumulatif): halaman input menulis "Kumulatif: isi jumlah sejak Januari" dan angka bulan lalu. Isi angka yang lebih kecil dari bulan lalu: tetap tersimpan, tetapi muncul peringatan, dan halaman Periksa Tim Mutu memberi tanda merah.
- [ ] Nilai setahun indikator kumulatif mengikuti bulan terakhir yang terisi (bukan rata-rata).

### H. PKP

- [ ] Jalankan `php artisan migrate`, lalu `php artisan ekinerja:impor-pkp "PKP_2026_TC.xlsx" --coba`. Periksa tabel hasil baca.
- [ ] Jalankan lagi tanpa `--coba`. Catat daftar "Perlu dicek" (sasaran kosong atau janggal) dan bawa ke Tim Mutu.
- [ ] Buka menu **PKP**. Nilai tiap variabel harus mendekati kolom VARIABEL di Excel (lihat catatan beda di bawah).
- [ ] Buka **Indikator & target**, saring Label = PKP dan Kelompok = K2, centang beberapa indikator, pilih pegawai, lalu **Simpan PJ**. Ulangi per klaster.
- [ ] Masuk sebagai PJ tersebut. Di Input capaian, indikator PKP tampil dengan kotak penyebut abu-abu berisi sasaran setahun dan target PKP-nya. Cukup isi jumlah bulan ini.
- [ ] Beda yang disengaja dengan Excel: indikator tanpa sasaran tidak dihitung (Excel #DIV/0!), dan cakupan di atas 100% dihitung 100 saat dirata-rata.

### I. Klaster 1, dashboard, minilokakarya, ekspor

- [ ] Jalankan `php artisan migrate`, lalu `php artisan ekinerja:impor-pkp "PKP_2026_TC.xlsx"`. Harus tertulis "Terbaca 52 variabel manajemen dari lembar Klaster 1". Bawa daftar "Perlu dicek" (mis. isian 95, ✓) ke Tim Mutu.
- [ ] Menu **PKP**: kartu dan tabel **Klaster 1 - Manajemen** muncul. Klik nama variabel untuk melihat keterangan skor 0/4/7/10.
- [ ] Beri PJ untuk variabel Klaster 1 (Indikator & target, Label PKP, Kelompok K1). Sebagai PJ, pilih skor di Capaian bulanan.
- [ ] **Beranda**: ganti bulan dan klaster, lalu **Tampilkan**. Kartu dan daftar "Perlu perhatian" ikut berubah.
- [ ] **Laporan > Bahan minilokakarya**: pilih bulan, isi catatan rapat (Tim Mutu/Kapus), simpan, lalu **Cetak / simpan PDF**.
- [ ] **Laporan > Ekspor Excel**: unduh SPM, mutu, dan PKP; buka di Excel dan bandingkan dengan berkas lama.

### K. Bukti, Penilaian PKP, PJ per program

- [ ] Jalankan `php artisan migrate` (tabel bukti_capaian). Bila memakai XAMPP/hosting, pastikan `upload_max_filesize` dan `post_max_size` di php.ini minimal 8M.
- [ ] Sebagai PJ: di Capaian bulanan pilih berkas di kolom analisa, tekan Simpan. Nama berkas muncul dan bisa diunduh; centang **hapus** lalu Simpan untuk menghapus.
- [ ] Rekap PKP: indikator bertanda **angka dari SPM**; indikator yang "Sasaran belum diisi" punya tautan **Lengkapi** (Tim Mutu).
- [ ] Form indikator, bagian **Penilaian PKP**: isi sasaran PKP, simpan, cakupan di rekap PKP berubah.
- [ ] Indikator & target: cari nama program (mis. "ibu"), label PKP, centang **tanpa PJ**, pilih semua, beri PJ sekaligus.

### L. Undangan dan daftar hadir lokmin

- [ ] Jalankan `php artisan migrate` (kolom jam, nomor dan tanggal surat di catatan lokmin).
- [ ] Admin: **Pengaturan > Kop surat dan penandatangan**, isi judul kop (satu baris per tingkat, mis. pemerintah kota, dinas, UPTD puskesmas), unggah logo (PNG/JPG/WEBP maks. 1 MB), isi alamat dan kontak, serta nama, pangkat, dan NIP Kepala Puskesmas.
- [ ] Kop tampil dengan logo di kiri; baris situs web dan surel lebih kecil dan tautannya biru. Centang **hapus logo** lalu simpan, logo hilang dari kop.
- [ ] Zona waktu: di `.env` isi `EKINERJA_ZONA_WAKTU=Asia/Makassar` agar jam tertulis WITA (bawaan WIB), lalu `php artisan optimize:clear`.
- [ ] Bahan minilokakarya bulan data (mis. November): agenda sudah terisi templat; isi tanggal, jam, tempat, lalu Simpan catatan.
- [ ] Tombol **Draf undangan**: nota dinas dan lampiran agenda; **Cetak / simpan PDF** menghasilkan A4 tegak 2 lembar.
- [ ] Tombol **Daftar hadir**: semua pegawai aktif plus 5 baris kosong.

### J. Definisi & cara hitung

- [ ] Jalankan `php artisan ekinerja:impor-pkp "PKP_2026_TC.xlsx"` lagi. Harus tertulis "Lembar Mutu: definisi/cara hitung … indikator mutu dilengkapi" beserta daftarnya, dan daftar "nama mirip tapi tidak yakin".
- [ ] Capaian bulanan: klik **Definisi & cara hitung** di bawah nama indikator. Definisi, rumus, pembilang, dan penyebut tampil.
- [ ] Indikator yang belum punya definisi: Tim Mutu melihat tautan **Lengkapi**; PJ melihat "Minta Tim Mutu melengkapinya".
- [ ] Isi kolom **Definisi operasional** di templat penyebut, lalu `php artisan ekinerja:impor-penyebut "Templat_Penyebut_Indikator_Mutu_2026.xlsx"`.

### G. Tautan pelaporan

- [ ] Jalankan `php artisan migrate`, lalu `php artisan ekinerja:impor-tautan`. Harus tertulis "25 tautan baru".
- [ ] Beranda menampilkan kartu **Tautan pelaporan** per klaster; klik satu tautan, harus terbuka di tab baru.
- [ ] Sebagai Tim Mutu, buka menu **Tautan pelaporan**, tambah tautan yang belum ada (mis. ASIK), lalu ubah dan sembunyikan satu tautan.
- [ ] Sebagai PJ, tombol **Tambah tautan** dan ikon ubah tidak muncul.

### F. Peran lain

- [ ] Akun **Dinkes** hanya bisa melihat rekap, tanpa tombol isi atau ubah.
- [ ] Biarkan aplikasi tidak dipakai lebih dari 30 menit, lalu klik menu. Harus diminta masuk lagi.
- [ ] Buka halaman Input capaian, ketik angka, tunggu lebih dari 30 menit, lalu tekan Simpan. Harus diarahkan ke halaman masuk dengan pesan "Sesi Anda berakhir…", bukan halaman "Page Expired".
- [ ] Buka alamat yang salah, mis. `/abc`. Harus muncul halaman "Halaman tidak ditemukan" berbahasa Indonesia.

Catat temuan atau bug di bagian 5 di bawah.

---

## 4. Langkah berikutnya

| Urutan | Pekerjaan | Yang dibutuhkan dari puskesmas |
|---|---|---|
| 1 | **Uji terima Fase 1** (bagian 3), lalu perbaiki temuan | Waktu PJ dan Tim Mutu untuk mencoba |
| 2 | **Uji Fase 2** (bagian 3 H dan I) dan bedah sisa masalah: sasaran PKP kosong, unggah bukti Klaster 1, lembar Mutu PKP, ubah sasaran/target PKP lewat web | Masukan Tim Mutu dan Kapus |
| 3 | **BOK** (Fase 3) | Jawaban pertanyaan terbuka PRD: ambang serapan optimal, format SPJ, menu BOK 2027 |
| 4 | **Pasang di server Pemda** (subdomain `.go.id`) dan backup harian | Persetujuan Dinkes dan Diskominfo; panduan ada di README bagian 2 dan 5 |

---

## 5. Catatan temuan uji

| Tanggal | Yang dicoba | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|
| | | | | |

---

## 6. Perintah yang sering dipakai

```bash
git pull origin main          # ambil kode terbaru
php artisan migrate           # tambah tabel/kolom baru (aman, tidak menghapus data)
php artisan optimize:clear    # bersihkan cache setelah update
php artisan ekinerja:impor-excel --spm="SPM_TC_2026.xlsx" --mutu="REKAP_Indikator_Mutu_2026.xlsx"
php artisan ekinerja:impor-tautan      # impor database/seed/tautan.json (aman diulang)
php artisan ekinerja:impor-pkp "PKP_2026_TC.xlsx"   # impor indikator PKP (aman diulang; --coba untuk melihat dulu)
php artisan ekinerja:impor-penyebut "Templat_Penyebut_Indikator_Mutu_2026.xlsx"   # penyebut tetap indikator mutu
php artisan ekinerja:akun-uji          # buat akun uji (sandi Uji12345)
php artisan ekinerja:akun-uji --hapus  # hapus akun uji
php artisan test              # jalankan tes otomatis
```

Simpan file Excel di folder aplikasi, tetapi **jangan di-commit**: repo ini
publik dan file Excel memuat nama pegawai.

Hal yang sama berlaku untuk `database/seed/tautan.json` (daftar tautan
pelaporan): berkas ini sudah masuk `.gitignore` karena memuat alamat web
khusus daerah. Contoh bentuknya ada di `database/seed/contoh-tautan.json`.
