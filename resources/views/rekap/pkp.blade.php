@php
    use App\Support\Angka;
    use App\Support\RekapPkp;

    $warna = ['baik' => '#1E8A4C', 'cukup' => '#E0A526', 'kurang' => '#E05252'];
    $badge = ['baik' => 'badge-tercapai', 'cukup' => 'badge-aksen', 'kurang' => 'badge-kurang'];
    $batas = (array) config('ekinerja.pkp.kategori');
@endphp

<x-layouts.app judul="Penilaian Kinerja Puskesmas"
               :keterangan="'Cakupan PKP Klaster 2-5 dan UKM Pengembangan tahun '.$tahun.'.'">
    <x-slot:aksi>
        <form method="GET" action="{{ route('rekap.pkp') }}" class="flex items-end gap-2">
            <div>
                <x-label untuk="tahun">Tahun</x-label>
                <select id="tahun" name="tahun" class="isian-kecil">
                    @foreach (($daftarTahun === [] ? [$tahun] : $daftarTahun) as $satu)
                        <option value="{{ $satu }}" @selected((int) $satu === $tahun)>{{ $satu }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="tombol-netral tombol-kecil">Tampilkan</button>
        </form>
        <a href="{{ route('ekspor.unduh', ['jenis' => 'pkp', 'tahun' => $tahun]) }}" class="tombol-netral tombol-kecil">
            <x-ikon nama="unduh" kelas="h-4 w-4" /> Unduh Excel
        </a>
    </x-slot:aksi>

    @if ($rekap['klaster'] === [])
        <x-kartu>
            <x-tanpa-data pesan="Belum ada indikator PKP pada tahun ini." />
            @can('kelola-pengaturan')
                <p class="mt-3 text-center text-tabel teks-redup">
                    Indikator PKP diambil dari Excel PKP dengan perintah
                    <code class="rounded bg-latar px-1.5 py-0.5">php artisan ekinerja:impor-pkp "nama-berkas.xlsx"</code>.
                </p>
            @endcan
        </x-kartu>
    @else
        {{-- Ringkasan nilai per klaster --}}
        <div class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <section class="kartu latar-sidebar anim-muncul flex items-center gap-4 p-5 text-white">
                <x-grafik.cincin :persen="$rekap['nilai'] ?? 0" :warna="$warna[$rekap['kategori']] ?? '#9FB5B1'"
                                 ukuran="h-20 w-20"
                                 :label="$rekap['nilai'] === null ? '-' : Angka::format(round($rekap['nilai'], 1), 1).'%'"
                                 class="rounded-full bg-white" />
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-primer-terang">Rata-rata semua klaster</p>
                    <p class="mt-1 text-lg font-bold">{{ RekapPkp::namaKategori($rekap['kategori']) }}</p>
                    <p class="text-tabel text-white/70">{{ $rekap['dinilai'] }} dari {{ $rekap['jumlah'] }} indikator sudah bisa dinilai</p>
                </div>
            </section>

            @foreach ($rekap['klaster'] as $i => $k)
                <a href="#klaster-{{ $k['kode'] }}"
                   class="kartu anim-muncul tunda-{{ min($i + 2, 12) }} flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-lg">
                    <x-grafik.cincin :persen="$k['nilai'] ?? 0" :warna="$warna[$k['kategori']] ?? '#CBD5D3'"
                                     ukuran="h-16 w-16"
                                     :label="$k['nilai'] === null ? '-' : Angka::format(round($k['nilai']), 0).'%'" />
                    <div class="min-w-0">
                        <p class="truncate font-semibold">{{ $k['judul'] }}</p>
                        <p class="mt-1">
                            <span class="{{ $badge[$k['kategori']] ?? 'badge-netral' }}">{{ RekapPkp::namaKategori($k['kategori']) }}</span>
                        </p>
                        <p class="mt-1 text-tabel teks-redup">{{ $k['dinilai'] }} dari {{ $k['jumlah'] }} indikator dinilai</p>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="mb-4 flex flex-wrap items-center gap-x-4 gap-y-2 text-tabel teks-redup">
            <span class="badge-tercapai">Baik</span> nilai di atas {{ $batas['baik'] ?? 91 }}%
            <span class="badge-aksen">Cukup</span> {{ $batas['cukup'] ?? 81 }}&ndash;{{ $batas['baik'] ?? 91 }}%
            <span class="badge-kurang">Kurang</span> di bawah {{ $batas['cukup'] ?? 81 }}%
        </div>

        @foreach ($rekap['klaster'] as $k)
            <x-kartu :judul="$k['judul']" :padat="true" id="klaster-{{ $k['kode'] }}" class="mb-4 scroll-mt-20"
                     :keterangan="'Nilai '.($k['nilai'] === null ? 'belum ada' : Angka::persen($k['nilai'])).' · '.RekapPkp::namaKategori($k['kategori']).' · '.$k['dinilai'].' dari '.$k['jumlah'].' indikator dinilai'">
                <div class="bungkus-tabel">
                    <table class="tabel">
                        <thead>
                            <tr>
                                <th scope="col">Variabel / indikator</th>
                                <th scope="col" class="text-right">Sasaran</th>
                                <th scope="col" class="text-right">Target</th>
                                <th scope="col" class="text-right">Target sasaran (T)</th>
                                <th scope="col" class="text-right">Capaian (H)</th>
                                <th scope="col" class="min-w-[10rem]">Cakupan (H/T)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @include('rekap.pkp.simpul', ['simpul' => $k, 'tingkat' => 0, 'akar' => true])
                        </tbody>
                    </table>
                </div>
            </x-kartu>
        @endforeach

        <x-kartu judul="Cara menghitung">
            <ul class="list-disc space-y-1.5 pl-5 text-isi">
                <li>Target sasaran (T) = sasaran &times; target %, kecuali Excel menulis angka T sendiri.</li>
                <li>Capaian (H) = jumlah angka bulanan. Beberapa indikator mengikuti rumus Excel-nya: jumlah &divide; 12 atau angka bulan terakhir.</li>
                <li>Cakupan = H &divide; T &times; 100. Indikator persen: rata-rata persen &divide; target &times; 100.</li>
                <li>Nilai variabel dan klaster = rata-rata cakupan di bawahnya. Cakupan di atas 100% dihitung 100.</li>
                <li>Indikator tanpa sasaran atau target belum ikut dirata-rata. Lengkapi lewat menu Indikator &amp; target atau Sasaran.</li>
                <li>Indikator bertanda <span class="badge-primer">SPM</span> memakai angka bulanan SPM, jadi cukup diisi sekali.</li>
                <li>Klaster 1 (manajemen, skor 0/4/7/10) belum masuk rekap ini.</li>
            </ul>
        </x-kartu>
    @endif
</x-layouts.app>
