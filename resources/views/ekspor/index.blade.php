@php
    $isi = [
        'spm' => ['Satu lembar: 12 indikator SPM, angka Januari–Desember, total, persen terhadap sasaran riil dan DKK, status, PJ, serta analisa dan RTL terakhir.', 'rekap.spm'],
        'mutu' => ['Lembar rekap per kelompok (Klaster 1–5, PPI, Keselamatan Pasien, K3) dengan warna status tiap bulan, dan lembar pembilang–penyebut untuk pemeriksaan.', 'rekap.mutu'],
        'pkp' => ['Lembar ringkasan nilai per klaster, lalu satu lembar per klaster: sasaran, target, T, angka bulanan, capaian (H), cakupan, kategori, analisa/hambatan, dan RTL.', 'rekap.pkp'],
    ];
@endphp

<x-layouts.app judul="Ekspor Excel" keterangan="Unduh rekap tahunan sebagai berkas Excel untuk arsip atau dikirim ke Dinas Kesehatan.">
    <x-slot:aksi>
        <form method="GET" action="{{ route('ekspor.index') }}" class="flex items-end gap-2">
            <div>
                <x-label untuk="tahun">Tahun</x-label>
                <select id="tahun" name="tahun" class="isian-kecil">
                    @foreach (($daftarTahun === [] ? [$tahun] : $daftarTahun) as $satu)
                        <option value="{{ $satu }}" @selected((int) $satu === $tahun)>{{ $satu }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="tombol-netral tombol-kecil">Ganti tahun</button>
        </form>
    </x-slot:aksi>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        @foreach ($jenis as $kode => $nama)
            <section class="kartu flex flex-col p-5">
                <div class="flex items-center gap-3">
                    <span class="grid h-11 w-11 place-items-center rounded-xl bg-primer/10 text-primer">
                        <x-ikon nama="unduh" kelas="h-5 w-5" />
                    </span>
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-primer">{{ strtoupper($kode) }} {{ $tahun }}</p>
                        <h2 class="judul-kartu">{{ $nama }}</h2>
                    </div>
                </div>
                <p class="mt-3 flex-1 text-isi teks-redup">{{ $isi[$kode][0] }}</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('ekspor.unduh', ['jenis' => $kode, 'tahun' => $tahun]) }}" class="tombol-primer tombol-kecil">
                        <x-ikon nama="unduh" kelas="h-4 w-4" /> Unduh .xlsx
                    </a>
                    <a href="{{ route($isi[$kode][1], ['tahun' => $tahun]) }}" class="tombol-netral tombol-kecil">Lihat di layar</a>
                </div>
            </section>
        @endforeach
    </div>

    <p class="mt-4 text-tabel teks-redup">
        Angka diambil dari rumus yang sama dengan halaman rekap. Angka yang diisi lewat aplikasi tetapi belum diverifikasi Tim Mutu ikut terunduh dan masih dapat berubah.
        Untuk bahan rapat bulanan, pakai <a href="{{ route('minilokakarya.index') }}" class="text-primer hover:underline">Bahan minilokakarya</a> lalu cetak / simpan PDF.
    </p>
</x-layouts.app>
