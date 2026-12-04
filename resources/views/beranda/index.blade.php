@php
    use App\Support\Angka;
    use App\Support\Bulan;
    use App\Support\Dasbor;
    use App\Support\RekapPkp;
    use App\Support\RingkasanBulan;

    $pengguna = auth()->user();
    $warnaStatus = ['tercapai' => '#1E8A4C', 'mendekati' => '#E0A526', 'kurang' => '#C53030', 'baik' => '#1E8A4C', 'cukup' => '#E0A526'];
    $bulanLapor = \App\Policies\CapaianPolicy::bulanLapor($tahun);
    $targetProporsional = round(100 * $bulan / 12, 1);
    $statusSpm = RingkasanBulan::statusBanding($ringkasSpm['rata_rata'], $targetProporsional);
    $dinilaiMutu = count($mutuBulan['baris']) - ($mutuBulan['hitung']['belum'] ?? 0);
    $persenMutu = $dinilaiMutu > 0 ? round(($mutuBulan['hitung']['tercapai'] ?? 0) / $dinilaiMutu * 100, 1) : null;
    $milikSaya = fn ($indikator) => $pegawaiSaya !== null && $indikator->pj->contains('id', $pegawaiSaya);
    $filter = array_filter(['bulan' => $bulan, 'klaster' => $kelompok?->id]);
    $namaBulan = Bulan::nama($mutu['bulan']);
    $persenDitetapkan = array_sum($statusIndikator) > 0
        ? $statusIndikator['ditetapkan'] / array_sum($statusIndikator) * 100
        : 0;
@endphp

<x-layouts.app judul="Beranda" :keterangan="'Ringkasan kinerja dan data master tahun '.$tahun.'.'">
    <x-slot:aksi>
        <form method="GET" action="{{ route('beranda') }}" class="flex flex-wrap items-end gap-2">
            <div>
                <x-label untuk="bulan">Bulan</x-label>
                <select id="bulan" name="bulan" class="isian-kecil">
                    @foreach (Bulan::NAMA as $nomor => $nama)
                        <option value="{{ $nomor }}" @selected($nomor === $bulan)>{{ $nama }}{{ $nomor === $bulanLapor ? ' (dilaporkan)' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-label untuk="klaster">Klaster / kelompok</x-label>
                <select id="klaster" name="klaster" class="isian-kecil">
                    <option value="">Semua</option>
                    @foreach ($daftarKelompok as $satu)
                        <option value="{{ $satu->id }}" @selected($kelompok?->id === $satu->id)>{{ $satu->nama }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="tombol-netral tombol-kecil">Tampilkan</button>
            @if ($filter !== [] && ($bulan !== $bulanLapor || $kelompok))
                <a href="{{ route('beranda') }}" class="tombol-netral tombol-kecil">Atur ulang</a>
            @endif
        </form>
    </x-slot:aksi>

    {{-- Banner sapaan dengan garis detak jantung beranimasi. --}}
    <section class="banner mb-5">
        <svg class="pointer-events-none absolute inset-x-0 bottom-2 h-24 w-full text-white/30" viewBox="0 0 1200 100"
             preserveAspectRatio="xMidYMid slice" fill="none" aria-hidden="true" focusable="false">
            <path d="M0 60h120l12-22 14 46 16-70 14 62 10-16h150l12-22 14 46 16-70 14 62 10-16h150l12-22 14 46 16-70 14 62 10-16h150l12-22 14 46 16-70 14 62 10-16h150"
                  pathLength="1" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"
                  class="anim-denyut"/>
        </svg>
        <svg class="pointer-events-none absolute -right-10 -top-10 h-48 w-48 text-white/10" viewBox="0 0 24 24"
             fill="currentColor" aria-hidden="true" focusable="false">
            <path d="M9 2h6v7h7v6h-7v7H9v-7H2V9h7Z"/>
        </svg>

        <div class="relative flex flex-wrap items-end justify-between gap-5">
            <div class="max-w-2xl">
                <p class="text-tabel font-medium text-white/80">{{ Dasbor::sekarang()->translatedFormat('l, j F Y') }}</p>
                <h2 class="mt-1 text-[26px] font-bold leading-8 tracking-tight">
                    {{ Dasbor::sapaan() }}, {{ $pengguna->namaTampil() }}
                </h2>
                <p class="mt-2 text-isi text-white/85">
                    {{ $pengguna->peranTampil() }} &middot; {{ \App\Models\Setting::namaPuskesmas() }}.
                    {{ $bulan === $bulanLapor ? 'Bulan yang sedang dilaporkan' : 'Bulan yang ditampilkan' }}:
                    <strong class="text-white">{{ $namaBulan }} {{ $tahun }}</strong>{{ $kelompok ? ' · '.$kelompok->nama : '' }}.
                </p>
            </div>

            <div class="flex items-center gap-3 rounded-2xl bg-white/15 px-4 py-3 ring-1 ring-white/25 backdrop-blur">
                <x-grafik.cincin :persen="$kelengkapan['persen']" warna="#FFFFFF" ukuran="h-14 w-14"
                                 class="[&_circle:first-child]:stroke-white/25 [&_span]:text-white" />
                <div>
                    <p class="text-[12px] text-white/80">Angka {{ $namaBulan }} terisi</p>
                    <p class="text-isi font-semibold">
                        {{ $kelengkapan['terisi'] }} dari {{ $kelengkapan['aktif'] }} indikator
                    </p>
                    <p class="text-[12px] text-white/80">{{ $kelengkapan['terverifikasi'] }} sudah diverifikasi</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Kartu kinerja bulan terpilih --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <a href="{{ route('rekap.spm', ['tahun' => $tahun]) }}" class="kartu-angka tunda-1 block transition hover:-translate-y-0.5">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-tabel font-medium teks-redup">SPM s.d. {{ $namaBulan }}</p>
                    <p class="angka-besar mt-1">{{ $ringkasSpm['rata_rata'] === null ? '-' : Angka::persen($ringkasSpm['rata_rata']) }}</p>
                    <p class="text-tabel teks-redup">target proporsional {{ Angka::persen($targetProporsional) }}</p>
                </div>
                <x-grafik.cincin :persen="$ringkasSpm['rata_rata'] ?? 0" :warna="$warnaStatus[$statusSpm] ?? '#94A3A1'" />
            </div>
            <p class="mt-2 flex flex-wrap gap-1 text-tabel">
                <span class="badge-tercapai">{{ $ringkasSpm['hitung']['tercapai'] ?? 0 }} sesuai</span>
                <span class="badge-aksen">{{ $ringkasSpm['hitung']['mendekati'] ?? 0 }} mendekati</span>
                <span class="badge-kurang">{{ $ringkasSpm['hitung']['kurang'] ?? 0 }} tertinggal</span>
            </p>
        </a>

        <a href="{{ route('rekap.mutu', ['tahun' => $tahun]) }}" class="kartu-angka tunda-2 block transition hover:-translate-y-0.5">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-tabel font-medium teks-redup">Mutu tercapai {{ $namaBulan }}</p>
                    <p class="angka-besar mt-1">{{ $persenMutu === null ? '-' : Angka::persen($persenMutu) }}</p>
                    <p class="text-tabel teks-redup">{{ $mutuBulan['hitung']['tercapai'] ?? 0 }} dari {{ $dinilaiMutu }} indikator yang sudah ada angka</p>
                </div>
                <x-grafik.cincin :persen="$persenMutu ?? 0" :warna="$persenMutu === null ? '#94A3A1' : ($persenMutu >= 80 ? '#1E8A4C' : ($persenMutu >= 64 ? '#E0A526' : '#C53030'))" />
            </div>
            <p class="mt-2 flex flex-wrap gap-1 text-tabel">
                <span class="badge-aksen">{{ $mutuBulan['hitung']['mendekati'] ?? 0 }} mendekati</span>
                <span class="badge-kurang">{{ $mutuBulan['hitung']['kurang'] ?? 0 }} di bawah target</span>
                <span class="badge-netral">{{ $mutuBulan['hitung']['belum'] ?? 0 }} belum ada angka</span>
            </p>
        </a>

        <a href="{{ route('rekap.pkp', ['tahun' => $tahun]) }}" class="kartu-angka tunda-3 block transition hover:-translate-y-0.5">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-tabel font-medium teks-redup">Nilai PKP s.d. {{ $namaBulan }}</p>
                    <p class="angka-besar mt-1">{{ $pkp['nilai'] === null ? '-' : Angka::persen($pkp['nilai']) }}</p>
                    <p class="text-tabel teks-redup">{{ $pkp['judul'] ?? 'rata-rata Klaster 2–5 dan UKM Pengembangan' }}</p>
                </div>
                <x-grafik.cincin :persen="$pkp['nilai'] ?? 0" :warna="$warnaStatus[$pkp['kategori']] ?? '#94A3A1'" />
            </div>
            <p class="mt-2 text-tabel">
                <span class="{{ ['baik' => 'badge-tercapai', 'cukup' => 'badge-aksen', 'kurang' => 'badge-kurang'][$pkp['kategori']] ?? 'badge-netral' }}">{{ RekapPkp::namaKategori($pkp['kategori']) }}</span>
            </p>
        </a>

        <a href="{{ route('minilokakarya.index', ['tahun' => $tahun, 'bulan' => $bulan]) }}#belum" class="kartu-angka tunda-4 block transition hover:-translate-y-0.5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-tabel font-medium teks-redup">Belum diisi {{ $namaBulan }}</p>
                    <p class="angka-besar mt-1 {{ $belum['terlambat'] && $belum['daftar']->isNotEmpty() ? 'text-kurang' : '' }}">{{ Angka::format($belum['daftar']->count(), 0) }}</p>
                </div>
                <span class="chip-ikon {{ $belum['terlambat'] && $belum['daftar']->isNotEmpty() ? 'bg-kurang-latar text-kurang' : 'bg-mendekati-latar text-mendekati' }}"><x-ikon nama="lonceng" kelas="h-5 w-5" /></span>
            </div>
            <p class="mt-2 text-tabel teks-redup">{{ $belum['batas'] }}{{ $belum['terlambat'] ? ' (sudah lewat)' : '' }}</p>
        </a>
    </div>

    {{-- Tugas sesuai peran akun yang sedang masuk. --}}
    <x-kartu :judul="'Tugas Anda sebagai '.$pengguna->peranTampil()" class="mt-5">
        <ul class="space-y-3">
            @foreach ($tugas as $satu)
                <li class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-garis/70 px-4 py-3 transition hover:border-primer/30 hover:bg-primer-muda/30">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="chip-ikon h-9 w-9 {{ $satu['penting'] ? 'bg-kurang-latar text-kurang' : 'bg-primer-muda text-primer' }}">
                            <x-ikon :nama="$satu['penting'] ? 'lonceng' : 'centang'" kelas="h-[18px] w-[18px]" />
                        </span>
                        <p class="min-w-0 text-isi">
                            @if ($satu['jumlah'] !== null)
                                <span class="font-bold {{ $satu['penting'] ? 'text-kurang' : '' }}">{{ Angka::format($satu['jumlah'], 0) }}</span>
                            @endif
                            {{ $satu['teks'] }}
                        </p>
                    </div>
                    <a href="{{ $satu['tautan'] }}"
                       class="{{ $satu['penting'] ? 'tombol-primer' : 'tombol-netral' }} tombol-kecil shrink-0">
                        {{ $satu['tombol'] }}
                        <x-ikon nama="panah-kanan" kelas="h-3.5 w-3.5" />
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="mt-4 rounded-xl bg-latar px-4 py-3 text-tabel teks-redup">
            @foreach ($hak as $nama => $keterangan)
                <p><span class="font-semibold text-teks">{{ $nama }}:</span> {{ $keterangan }}</p>
            @endforeach
        </div>
    </x-kartu>

    {{-- Indikator yang perlu dibahas atau ditagih. --}}
    <x-kartu :judul="'Perlu perhatian · '.$namaBulan.' '.$tahun" class="mt-5"
             keterangan="Indikator di bawah target dan angka yang belum diisi. Tanda “Anda” = Anda PJ-nya.">
        <x-slot:aksi>
            <a href="{{ route('minilokakarya.index', ['tahun' => $tahun, 'bulan' => $bulan]) }}" class="tombol-netral tombol-kecil">
                Bahan minilokakarya <x-ikon nama="panah-kanan" kelas="h-3.5 w-3.5" />
            </a>
        </x-slot:aksi>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <section>
                <h3 class="mb-2 text-[12px] font-bold uppercase tracking-wide text-kurang">Di bawah target ({{ count($merah) }})</h3>
                @if ($merah === [])
                    <x-tanpa-data pesan="Tidak ada indikator SPM atau mutu yang merah." />
                @else
                    <ul class="divide-y divide-garis/70 rounded-xl border border-garis/70">
                        @foreach (array_slice($merah, 0, 8) as $b)
                            @php $spmBaris = array_key_exists('kumulatif', $b); @endphp
                            <li class="flex items-start justify-between gap-3 px-3 py-2.5">
                                <div class="min-w-0">
                                    <p class="text-isi font-medium">{{ $b['indikator']->nama }}</p>
                                    <p class="text-tabel teks-redup">
                                        {{ $b['indikator']->kode }} &middot; {{ $b['indikator']->pj->pluck('nama')->implode(', ') ?: 'Belum ada PJ' }}
                                        @if ($milikSaya($b['indikator']))
                                            <span class="badge-primer">Anda</span>
                                        @endif
                                        @if (blank($b['analisa']))
                                            <span class="badge-aksen">Analisa belum diisi</span>
                                        @endif
                                    </p>
                                </div>
                                <p class="shrink-0 text-right text-tabel">
                                    <span class="block text-isi font-bold text-kurang">{{ Angka::persen($spmBaris ? $b['persen'] : $b['nilai']) }}</span>
                                    <span class="teks-redup">target {{ $spmBaris ? Angka::persen($b['target_banding']) : $b['indikator']->teksTarget() }}</span>
                                </p>
                            </li>
                        @endforeach
                    </ul>
                    @if (count($merah) > 8)
                        <p class="mt-2 text-tabel teks-redup">dan {{ count($merah) - 8 }} lainnya di bahan minilokakarya.</p>
                    @endif
                @endif
            </section>

            <section>
                <h3 class="mb-2 text-[12px] font-bold uppercase tracking-wide {{ $belum['terlambat'] ? 'text-kurang' : 'text-mendekati' }}">
                    Belum diisi per PJ ({{ $belum['daftar']->count() }}){{ $belum['terlambat'] ? ' · terlambat' : '' }}
                </h3>
                @if ($belum['daftar']->isEmpty())
                    <x-tanpa-data pesan="Semua indikator sudah diisi." />
                @else
                    <ul class="divide-y divide-garis/70 rounded-xl border border-garis/70">
                        @foreach ($belum['per_pj']->take(8) as $pj => $daftar)
                            <li class="flex items-center justify-between gap-3 px-3 py-2.5">
                                <div class="min-w-0">
                                    <p class="text-isi font-medium {{ $pj === 'Belum ada PJ' ? 'text-mendekati' : '' }}">
                                        {{ $pj }}
                                        @if ($milikSaya($daftar->first()))
                                            <span class="badge-primer">Anda</span>
                                        @endif
                                    </p>
                                    <p class="truncate text-tabel teks-redup">{{ $daftar->pluck('kode')->take(6)->implode(', ') }}{{ $daftar->count() > 6 ? ', …' : '' }}</p>
                                </div>
                                <span class="shrink-0 text-isi font-bold">{{ $daftar->count() }}</span>
                            </li>
                        @endforeach
                    </ul>
                    @if ($belum['per_pj']->count() > 8)
                        <p class="mt-2 text-tabel teks-redup">dan {{ $belum['per_pj']->count() - 8 }} PJ lainnya di bahan minilokakarya.</p>
                    @endif
                @endif
            </section>
        </div>
    </x-kartu>

    {{-- Akses cepat ke web pelaporan pusat, provinsi, dan kota. --}}
    <x-kartu judul="Tautan pelaporan"
             keterangan="Web pelaporan yang perlu diisi puskesmas. Dibuka di tab baru."
             class="mt-5">
        <x-slot:aksi>
            <a href="{{ route('tautan.index') }}" class="tombol-netral tombol-kecil">
                {{ $bisaKelolaTautan ? 'Kelola' : 'Lihat semua' }}
                <x-ikon nama="panah-kanan" kelas="h-3.5 w-3.5" />
            </a>
        </x-slot:aksi>

        @if ($tautan === [])
            <p class="text-isi teks-redup">
                Belum ada tautan.
                @if ($bisaKelolaTautan)
                    <a href="{{ route('tautan.create') }}" class="font-semibold text-primer hover:underline">Tambah tautan pertama</a>.
                @endif
            </p>
        @else
            <div class="grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($tautan as $judul => $daftar)
                    <section class="anim-muncul tunda-{{ min($loop->iteration, 12) }}">
                        <h3 class="mb-2 flex items-center gap-2 text-[12px] font-bold uppercase tracking-wide text-primer-tua">
                            <x-ikon nama="tautan" kelas="h-3.5 w-3.5" />
                            {{ $judul }}
                        </h3>
                        <ul class="space-y-1">
                            @foreach ($daftar as $satu)
                                <li>
                                    <a href="{{ $satu->url }}" target="_blank" rel="noopener noreferrer"
                                       class="group flex items-center gap-2 rounded-lg px-2 py-1.5 transition hover:bg-primer-muda/60"
                                       title="{{ $satu->keterangan ?? $satu->domain() }}">
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-isi font-medium text-teks group-hover:text-primer-tua">{{ $satu->nama }}</span>
                                            <span class="block truncate text-[11.5px] teks-redup">{{ $satu->bagian ? $satu->bagian.' · ' : '' }}{{ $satu->domain() }}</span>
                                        </span>
                                        <x-ikon nama="keluar" kelas="h-3.5 w-3.5 shrink-0 text-redup group-hover:text-primer" />
                                        <span class="sr-only">(buka di tab baru)</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>
        @endif
    </x-kartu>

    {{-- Grafik capaian indikator mutu --}}
    <div class="mt-5 grid grid-cols-1 gap-5 xl:grid-cols-5">
        <x-kartu :judul="'Indikator mutu bulan '.$namaBulan"
                 keterangan="Status tiap indikator terhadap targetnya." class="xl:col-span-2">
            @if ($mutu['jumlah'] === 0)
                <x-tanpa-data pesan="Belum ada indikator mutu yang ditetapkan." />
            @else
                <x-grafik.donat :keterangan="'indikator'" :bagian="[
                    ['Tercapai', $mutu['status']['tercapai'], '#1E8A4C'],
                    ['Mendekati', $mutu['status']['mendekati'], '#E0A526'],
                    ['Kurang', $mutu['status']['kurang'], '#C53030'],
                    ['Belum diisi', $mutu['status']['belum'], '#CBD8D5'],
                ]" />
                <a href="{{ route('rekap.mutu', ['tahun' => $tahun]) }}"
                   class="mt-4 inline-flex items-center gap-1.5 text-isi font-semibold text-primer hover:underline">
                    Lihat rekap indikator mutu <x-ikon nama="panah-kanan" kelas="h-4 w-4" />
                </a>
            @endif
        </x-kartu>

        <x-kartu judul="Tren indikator mutu tercapai"
                 :keterangan="'Persentase indikator yang memenuhi target tiap bulan, tahun '.$tahun.'. Garis putus-putus: 80%.'"
                 class="xl:col-span-3">
            <x-grafik.batang :target="80" judul="Persentase indikator mutu tercapai per bulan"
                             :nilai="array_map(fn ($b) => $b['persen'], $mutu['tren'])"
                             :label="\App\Support\Bulan::SINGKAT" />
        </x-kartu>
    </div>

    {{-- Angka data master --}}
    <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="kartu-angka tunda-1">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-tabel font-medium teks-redup">Indikator SPM</p>
                    <p class="angka-besar mt-1">{{ Angka::format($jumlahSpm, 0) }}</p>
                </div>
                <span class="chip-ikon bg-info-latar text-spm"><x-ikon nama="stetoskop" kelas="h-5 w-5" /></span>
            </div>
            <p class="mt-2 text-tabel teks-redup">
                {{ Angka::format($jumlahSpmPkp, 0) }} di antaranya juga dihitung sebagai PKP
            </p>
        </div>

        <div class="kartu-angka tunda-2">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-tabel font-medium teks-redup">Indikator mutu</p>
                    <p class="angka-besar mt-1">{{ Angka::format($jumlahMutu, 0) }}</p>
                </div>
                <span class="chip-ikon bg-primer-muda text-primer"><x-ikon nama="detak" kelas="h-5 w-5" /></span>
            </div>
            <p class="mt-2 text-tabel teks-redup">Klaster 1&ndash;5, PPI, Keselamatan Pasien, dan K3</p>
        </div>

        <div class="kartu-angka tunda-3">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-tabel font-medium teks-redup">Status penetapan</p>
                    <div class="mt-2 space-y-1 text-tabel">
                        <p class="flex items-center gap-2"><span class="titik bg-tercapai"></span>Ditetapkan <strong>{{ $statusIndikator['ditetapkan'] }}</strong></p>
                        <p class="flex items-center gap-2"><span class="titik bg-aksen"></span>Diusulkan <strong>{{ $statusIndikator['diusulkan'] }}</strong></p>
                        <p class="flex items-center gap-2"><span class="titik bg-redup"></span>Draf <strong>{{ $statusIndikator['draf'] }}</strong></p>
                    </div>
                </div>
                <x-grafik.cincin :persen="$persenDitetapkan" warna="#1E8A4C" />
            </div>
        </div>

        <div class="kartu-angka tunda-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-tabel font-medium teks-redup">Pegawai aktif</p>
                    <p class="angka-besar mt-1">{{ Angka::format($pegawaiAktif, 0) }}</p>
                </div>
                <span class="chip-ikon bg-mendekati-latar text-mendekati"><x-ikon nama="pengguna" kelas="h-5 w-5" /></span>
            </div>
            <p class="mt-2 text-tabel teks-redup">
                {{ Angka::format($pegawaiBerakun, 0) }} sudah punya akun,
                {{ Angka::format($pegawaiAktif - $pegawaiBerakun, 0) }} belum
            </p>
        </div>
    </div>

    {{-- Kesiapan data master dan aktivitas --}}
    <div class="mt-5 grid grid-cols-1 gap-5 xl:grid-cols-3">
        <div class="xl:col-span-2">
            <x-kartu judul="Kesiapan data master"
                     keterangan="Hal yang perlu dilengkapi agar pengisian capaian berjalan lancar." :padat="true">
                <div class="bungkus-tabel">
                    <table class="tabel">
                        <thead>
                            <tr>
                                <th scope="col">Hal yang diperiksa</th>
                                <th scope="col">Jumlah</th>
                                <th scope="col">Status</th>
                                <th scope="col"><span class="sr-only">Tautan</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($kesiapan as $baris)
                                <tr>
                                    <td>
                                        <p class="font-semibold">{{ $baris['judul'] }}</p>
                                        <p class="teks-redup">{{ $baris['penjelasan'] }}</p>
                                    </td>
                                    <td class="font-bold">{{ Angka::format($baris['jumlah'], 0) }}</td>
                                    <td>
                                        @if ($baris['beres'])
                                            <span class="badge-tercapai"><x-ikon nama="centang" />Beres</span>
                                        @else
                                            <span class="badge-aksen"><x-ikon nama="peringatan" />Perlu dilengkapi</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{-- Tautan hanya muncul bila peran pengguna memang boleh membukanya. --}}
                                        @if ($baris['bisaBuka'])
                                            <a href="{{ $baris['tautan'] }}" class="inline-flex items-center gap-1 font-semibold text-primer hover:underline">
                                                Lihat <x-ikon nama="panah-kanan" kelas="h-3.5 w-3.5" />
                                            </a>
                                        @else
                                            <span class="text-redup">Diurus Admin</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-kartu>
        </div>

        <x-kartu judul="8 aktivitas terakhir">
            @if ($aktivitas->isEmpty())
                <x-tanpa-data pesan="Belum ada aktivitas tercatat." />
            @else
                <ol class="relative space-y-4 border-l-2 border-primer-muda pl-5">
                    @foreach ($aktivitas as $log)
                        <li class="relative">
                            <span class="absolute -left-[27px] top-1 h-3 w-3 rounded-full border-2 border-white bg-primer ring-2 ring-primer-muda"></span>
                            <p class="text-isi">
                                <span class="font-semibold">{{ str_replace('_', ' ', $log->aksi) }}</span>
                                <span class="teks-redup">pada {{ $log->objek }}</span>
                            </p>
                            <p class="text-tabel teks-redup">
                                {{ $log->user?->username ?? 'sistem' }} &middot;
                                {{ $log->created_at?->format('d-m-Y H:i') }}
                            </p>
                        </li>
                    @endforeach
                </ol>

                @can('lihat-log')
                    <a href="{{ route('log.index') }}" class="mt-4 inline-flex items-center gap-1.5 font-semibold text-primer hover:underline">
                        Lihat semua log <x-ikon nama="panah-kanan" kelas="h-4 w-4" />
                    </a>
                @endcan
            @endif
        </x-kartu>
    </div>
</x-layouts.app>
