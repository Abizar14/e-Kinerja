@php
    use App\Support\Angka;
    use App\Support\Bulan;
    use App\Support\Dasbor;

    $pengguna = auth()->user();
    $namaBulan = Bulan::nama($mutu['bulan']);
    $persenDitetapkan = array_sum($statusIndikator) > 0
        ? $statusIndikator['ditetapkan'] / array_sum($statusIndikator) * 100
        : 0;
@endphp

<x-layouts.app judul="Beranda" :keterangan="'Ringkasan kinerja dan data master tahun '.$tahun.'.'">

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
                    Bulan yang sedang dilaporkan: <strong class="text-white">{{ $namaBulan }} {{ $tahun }}</strong>.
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

    {{-- Kartu angka ringkas --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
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
