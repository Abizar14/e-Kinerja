@php
    use App\Support\Angka;
    use App\Support\RekapPkp;

    $warna = ['baik' => '#1E8A4C', 'cukup' => '#E0A526', 'kurang' => '#E05252'];
    $badge = ['baik' => 'badge-tercapai', 'cukup' => 'badge-aksen', 'kurang' => 'badge-kurang'];
    $batas = (array) config('ekinerja.pkp.kategori');
    $batasK1 = (array) config('ekinerja.pkp.manajemen');
    $warnaSkor = fn ($skor) => match (true) {
        $skor === null => 'teks-redup',
        $skor >= 10 => 'text-tercapai',
        $skor >= 7 => 'text-mendekati',
        default => 'text-kurang',
    };
@endphp

<x-layouts.app judul="Penilaian Kinerja Puskesmas"
               :keterangan="'Skor manajemen Klaster 1, cakupan Klaster 2-5 dan UKM Pengembangan tahun '.$tahun.'.'">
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

    @if ($rekap['klaster'] === [] && $manajemen['kelompok'] === [])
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
                    <p class="text-tabel text-white/70">Klaster 2&ndash;5 dan UKM Pengembangan &middot; {{ $rekap['dinilai'] }} dari {{ $rekap['jumlah'] }} indikator sudah bisa dinilai</p>
                </div>
            </section>

            @if ($manajemen['kelompok'] !== [])
                <a href="#klaster-K1"
                   class="kartu anim-muncul tunda-1 flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-lg">
                    <x-grafik.cincin :persen="($manajemen['nilai'] ?? 0) * 10" :warna="$warna[$manajemen['kategori']] ?? '#CBD5D3'"
                                     ukuran="h-16 w-16"
                                     :label="$manajemen['nilai'] === null ? '-' : Angka::format(round($manajemen['nilai'], 1), 1)" />
                    <div class="min-w-0">
                        <p class="truncate font-semibold">Klaster 1 - Manajemen</p>
                        <p class="mt-1">
                            <span class="{{ $badge[$manajemen['kategori']] ?? 'badge-netral' }}">{{ RekapPkp::namaKategori($manajemen['kategori']) }}</span>
                        </p>
                        <p class="mt-1 text-tabel teks-redup">skor 0&ndash;10 &middot; {{ $manajemen['dinilai'] }} dari {{ $manajemen['jumlah'] }} variabel dinilai</p>
                    </div>
                </a>
            @endif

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

        @if ($manajemen['kelompok'] !== [])
            <x-kartu judul="Klaster 1 - Manajemen" :padat="true" id="klaster-K1" class="mb-4 scroll-mt-20"
                     :keterangan="'Skor 0/4/7/10 per variabel. Nilai '.($manajemen['nilai'] === null ? 'belum ada' : Angka::format($manajemen['nilai'], 2)).' dari 10 · '.RekapPkp::namaKategori($manajemen['kategori']).' · '.$manajemen['dinilai'].' dari '.$manajemen['jumlah'].' variabel dinilai. Baik > '.Angka::format($batasK1['baik'] ?? 8.5).', Cukup '.Angka::format($batasK1['cukup'] ?? 5.5).'–'.Angka::format($batasK1['baik'] ?? 8.5).', Kurang < '.Angka::format($batasK1['cukup'] ?? 5.5).'.'">
                <div class="bungkus-tabel">
                    <table class="tabel">
                        <thead>
                            <tr>
                                <th scope="col">Kelompok / variabel</th>
                                @foreach (\App\Support\Bulan::SINGKAT as $singkat)
                                    <th scope="col" class="text-center">{{ $singkat }}</th>
                                @endforeach
                                <th scope="col" class="text-right">Skor</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($manajemen['kelompok'] as $kel)
                                <tr>
                                    <th scope="rowgroup" colspan="13" class="bg-latar text-left font-semibold">
                                        {{ $kel['judul'] }}
                                        <span class="font-normal teks-redup">&middot; {{ $kel['dinilai'] }} dari {{ $kel['jumlah'] }} dinilai</span>
                                    </th>
                                    <td class="bg-latar whitespace-nowrap text-right">
                                        <span class="font-bold">{{ $kel['nilai'] === null ? '-' : Angka::format($kel['nilai'], 2) }}</span>
                                        <span class="{{ $badge[$kel['kategori']] ?? 'badge-netral' }}">{{ RekapPkp::namaKategori($kel['kategori']) }}</span>
                                    </td>
                                </tr>
                                @php $subLalu = null; @endphp
                                @foreach ($kel['indikator'] as $v)
                                    @if ($v['sub'] !== null && $v['sub'] !== $subLalu)
                                        <tr>
                                            <td colspan="14" class="pl-6 text-tabel font-semibold uppercase tracking-wide teks-redup">{{ $v['sub'] }}</td>
                                        </tr>
                                    @endif
                                    @php $subLalu = $v['sub']; @endphp
                                    <tr>
                                        <td class="min-w-[18rem] {{ $v['sub'] !== null ? 'pl-8' : 'pl-6' }}">
                                            <details>
                                                <summary class="cursor-pointer font-medium">{{ $v['indikator']->nama }}</summary>
                                                <div class="mt-1 space-y-1 text-tabel teks-redup">
                                                    <p>{{ $v['indikator']->kode }}{{ $v['indikator']->pj->isNotEmpty() ? ' · PJ '.$v['indikator']->pj->pluck('nama')->implode(', ') : ' · belum ada PJ' }}</p>
                                                    @if ($v['indikator']->definisi)
                                                        <p>{{ $v['indikator']->definisi }}</p>
                                                    @endif
                                                    <ul class="space-y-0.5">
                                                        @foreach ($v['indikator']->pilihanSkor() as $skor => $teks)
                                                            <li><span class="font-semibold text-teks">{{ $skor }}</span> = {{ $teks ?: '-' }}</li>
                                                        @endforeach
                                                    </ul>
                                                    @if ($v['analisa'] || $v['rtl'])
                                                        <p><span class="font-semibold">Bukti/analisa:</span> {{ $v['analisa'] ?: '-' }} <span class="font-semibold">RTL:</span> {{ $v['rtl'] ?: '-' }}</p>
                                                    @endif
                                                </div>
                                            </details>
                                        </td>
                                        @foreach ($v['bulanan'] as $skorBulan)
                                            <td class="text-center"><span class="{{ $warnaSkor($skorBulan) }}">{{ $skorBulan === null ? '·' : Angka::format($skorBulan, 0) }}</span></td>
                                        @endforeach
                                        <td class="whitespace-nowrap text-right font-bold">
                                            <span class="{{ $warnaSkor($v['skor']) }}">{{ $v['skor'] === null ? 'Belum' : Angka::format($v['skor'], 0) }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-kartu>
        @endif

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
                <li>Indikator tanpa sasaran atau target belum ikut dirata-rata. Tim Mutu dapat melengkapinya lewat tautan <em>Lengkapi</em> (form indikator, bagian Penilaian PKP).</li>
                <li>Indikator bertanda <span class="badge-primer">angka dari SPM</span> juga indikator SPM. Angka bulanannya diambil dari isian SPM, jadi cukup diisi sekali di SPM; sasaran dan target tetap versi PKP.</li>
                <li>Klaster 1 (manajemen) dinilai terpisah dengan skor 0/4/7/10: skor variabel = skor bulan terakhir yang diisi, nilai kelompok = rata-rata skor variabel, nilai Klaster 1 = rata-rata kelompok (skala 0&ndash;10). Variabel yang belum diberi skor belum ikut dirata-rata.</li>
            </ul>
        </x-kartu>
    @endif
</x-layouts.app>
