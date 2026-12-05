@php
    use App\Support\Angka;
    use App\Support\Bulan;
    use App\Support\RekapPkp;

    $badgePkp = ['baik' => 'badge-tercapai', 'cukup' => 'badge-aksen', 'kurang' => 'badge-kurang'];
    $namaPuskesmas = \App\Models\Setting::namaPuskesmas();
    $jumlahMutu = count($mutu['baris']);
@endphp

<x-layouts.app judul="Bahan minilokakarya"
               :keterangan="'Ringkasan kinerja bulan '.$namaBulan.' '.$tahun.' untuk rapat bulanan.'">
    <x-slot:aksi>
        <form method="GET" action="{{ route('minilokakarya.index') }}" class="flex flex-wrap items-end gap-2">
            <div>
                <x-label untuk="tahun">Tahun</x-label>
                <select id="tahun" name="tahun" class="isian-kecil">
                    @foreach (($daftarTahun === [] ? [$tahun] : $daftarTahun) as $satu)
                        <option value="{{ $satu }}" @selected((int) $satu === $tahun)>{{ $satu }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-label untuk="bulan">Bulan</x-label>
                <select id="bulan" name="bulan" class="isian-kecil">
                    @foreach (Bulan::NAMA as $nomor => $nama)
                        <option value="{{ $nomor }}" @selected($nomor === $bulan)>{{ $nama }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="tombol-netral tombol-kecil">Tampilkan</button>
        </form>
        @can('kelola-minilokakarya')
            <a href="{{ route('minilokakarya.undangan', ['tahun' => $tahun, 'bulan' => $bulan]) }}" class="tombol-netral tombol-kecil">Draf undangan</a>
            <a href="{{ route('minilokakarya.daftar-hadir', ['tahun' => $tahun, 'bulan' => $bulan]) }}" class="tombol-netral tombol-kecil">Daftar hadir</a>
        @endcan
        <div x-data="cetak">
            <button type="button" class="tombol-primer tombol-kecil" x-on:click="cetak">
                <x-ikon nama="cetak" kelas="h-4 w-4" /> Cetak / simpan PDF
            </button>
        </div>
    </x-slot:aksi>

    {{-- Kop: tampil di layar dan di kertas. --}}
    <section class="kartu mb-4 p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <x-logo kelas="h-11 w-11" />
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-primer">Bahan minilokakarya bulanan</p>
                    <p class="text-lg font-bold">{{ $namaPuskesmas }} &middot; {{ $namaBulan }} {{ $tahun }}</p>
                </div>
            </div>
            <p class="text-tabel teks-redup">
                Disusun otomatis dari e-Kinerja, {{ $dicetak->translatedFormat('j F Y H:i') }}.
                Angka yang belum diverifikasi Tim Mutu dapat berubah.
            </p>
        </div>
    </section>

    {{-- Ringkasan angka --}}
    <div class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 print:grid-cols-4">
        <section class="kartu p-5">
            <p class="text-tabel font-semibold uppercase tracking-wide teks-redup">SPM s.d. {{ $namaBulan }}</p>
            <p class="mt-1 text-2xl font-bold">{{ $spm['rata_rata'] === null ? '-' : Angka::persen($spm['rata_rata']) }}</p>
            <p class="text-tabel teks-redup">rata-rata capaian terhadap sasaran setahun; target proporsional {{ Angka::persen(round(100 * $bulan / 12, 1)) }}</p>
            <p class="mt-2 flex flex-wrap gap-1">
                <span class="badge-tercapai">{{ $spm['hitung']['tercapai'] ?? 0 }} sesuai</span>
                <span class="badge-aksen">{{ $spm['hitung']['mendekati'] ?? 0 }} mendekati</span>
                <span class="badge-kurang">{{ $spm['hitung']['kurang'] ?? 0 }} tertinggal</span>
            </p>
        </section>
        <section class="kartu p-5">
            <p class="text-tabel font-semibold uppercase tracking-wide teks-redup">Indikator mutu {{ $namaBulan }}</p>
            <p class="mt-1 text-2xl font-bold">{{ $mutu['hitung']['tercapai'] ?? 0 }} <span class="text-base font-medium teks-redup">dari {{ $jumlahMutu }} tercapai</span></p>
            <p class="mt-2 flex flex-wrap gap-1">
                <span class="badge-aksen">{{ $mutu['hitung']['mendekati'] ?? 0 }} mendekati</span>
                <span class="badge-kurang">{{ $mutu['hitung']['kurang'] ?? 0 }} di bawah target</span>
                <span class="badge-netral">{{ $mutu['hitung']['belum'] ?? 0 }} belum ada angka</span>
            </p>
        </section>
        <section class="kartu p-5">
            <p class="text-tabel font-semibold uppercase tracking-wide teks-redup">Nilai PKP s.d. {{ $namaBulan }}</p>
            <p class="mt-1 text-2xl font-bold">{{ $pkp['nilai'] === null ? '-' : Angka::persen($pkp['nilai']) }}</p>
            <p class="mt-2">
                <span class="{{ $badgePkp[$pkp['kategori']] ?? 'badge-netral' }}">{{ RekapPkp::namaKategori($pkp['kategori']) }}</span>
                <span class="text-tabel teks-redup">rata-rata Klaster 2&ndash;5 dan UKM Pengembangan</span>
            </p>
        </section>
        <section class="kartu p-5">
            <p class="text-tabel font-semibold uppercase tracking-wide teks-redup">Belum diisi bulan {{ $namaBulan }}</p>
            <p class="mt-1 text-2xl font-bold {{ $belum['daftar']->isNotEmpty() && $belum['terlambat'] ? 'text-kurang' : '' }}">{{ $belum['daftar']->count() }} <span class="text-base font-medium teks-redup">indikator</span></p>
            <p class="text-tabel teks-redup">{{ $belum['batas'] }}{{ $belum['terlambat'] ? ' (sudah lewat)' : '' }}.</p>
        </section>
    </div>

    {{-- 1. Indikator di bawah target --}}
    <x-kartu :judul="'1. Indikator di bawah target ('.count($merah).')'"
             keterangan="Bahan utama pembahasan: analisa penyebab dan rencana tindak lanjut dari PJ." :padat="true" class="mb-4">
        @if ($merah === [])
            <div class="kartu-isi"><x-tanpa-data pesan="Tidak ada indikator SPM atau mutu yang berwarna merah bulan ini." /></div>
        @else
            <div class="bungkus-tabel">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th scope="col">Indikator</th>
                            <th scope="col" class="text-right">Capaian</th>
                            <th scope="col" class="text-right">Target</th>
                            <th scope="col">PJ</th>
                            <th scope="col" class="min-w-[14rem]">Analisa</th>
                            <th scope="col" class="min-w-[14rem]">Rencana tindak lanjut</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($merah as $b)
                            @php
                                $ind = $b['indikator'];
                                $spmBaris = array_key_exists('kumulatif', $b);
                            @endphp
                            <tr>
                                <td class="min-w-[16rem]">
                                    <p class="font-medium">{{ $ind->nama }}</p>
                                    <p class="text-tabel teks-redup">{{ $ind->kode }} &middot; {{ $spmBaris ? 'SPM, kumulatif s.d. '.$namaBulan : 'Mutu, bulan '.$namaBulan }}</p>
                                </td>
                                <td class="whitespace-nowrap text-right font-semibold text-kurang">
                                    {{ Angka::persen($spmBaris ? $b['persen'] : $b['nilai']) }}
                                </td>
                                <td class="whitespace-nowrap text-right">
                                    {{ $spmBaris ? Angka::persen($b['target_banding']) : $ind->teksTarget() }}
                                </td>
                                <td class="text-tabel">{{ $ind->pj->pluck('nama')->implode(', ') ?: '-' }}</td>
                                <td class="text-tabel">
                                    @if (filled($b['analisa']))
                                        {{ $b['analisa'] }}
                                    @else
                                        <span class="font-semibold text-kurang">Belum diisi</span>
                                    @endif
                                </td>
                                <td class="text-tabel">
                                    @if (filled($b['rtl']))
                                        {{ $b['rtl'] }}
                                    @else
                                        <span class="font-semibold text-kurang">Belum diisi</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-kartu>

    {{-- 2. SPM --}}
    <x-kartu :judul="'2. Standar Pelayanan Minimal s.d. '.$namaBulan"
             :keterangan="'Kumulatif Januari–'.$namaBulan.' terhadap sasaran setahun. Pembanding: target × '.$bulan.'/12.'" :padat="true" class="mb-4">
        @if ($spm['baris'] === [])
            <div class="kartu-isi"><x-tanpa-data pesan="Belum ada indikator SPM yang ditetapkan." /></div>
        @else
            <div class="bungkus-tabel">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th scope="col">Indikator</th>
                            <th scope="col" class="text-right">{{ Bulan::singkat($bulan) }}</th>
                            <th scope="col" class="text-right">Kumulatif</th>
                            <th scope="col" class="text-right">Sasaran</th>
                            <th scope="col" class="text-right">Capaian</th>
                            <th scope="col" class="text-right">Pembanding</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($spm['baris'] as $b)
                            <tr>
                                <td class="min-w-[16rem]">
                                    <p class="font-medium">{{ $b['indikator']->kode }} &middot; {{ $b['indikator']->nama }}</p>
                                </td>
                                <td class="whitespace-nowrap text-right">{{ Angka::format($b['bulan_ini']) }}</td>
                                <td class="whitespace-nowrap text-right">{{ Angka::format($b['kumulatif']) }}</td>
                                <td class="whitespace-nowrap text-right">{{ Angka::format($b['sasaran']) }}</td>
                                <td class="whitespace-nowrap text-right font-semibold">{{ Angka::persen($b['persen']) }}</td>
                                <td class="whitespace-nowrap text-right teks-redup">{{ Angka::persen($b['target_banding']) }}</td>
                                <td>
                                    @if ($b['status'] === null)
                                        <span class="badge-netral">Belum dinilai</span>
                                    @else
                                        <x-badge-capaian :status="$b['status']" teks-kurang="Tertinggal" />
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-kartu>

    {{-- 3. Mutu --}}
    <x-kartu :judul="'3. Indikator mutu bulan '.$namaBulan" :padat="true" class="mb-4">
        @if ($jumlahMutu === 0)
            <div class="kartu-isi"><x-tanpa-data pesan="Belum ada indikator mutu yang ditetapkan." /></div>
        @else
            <div class="bungkus-tabel">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th scope="col">Indikator</th>
                            <th scope="col" class="text-right">Pembilang / penyebut</th>
                            <th scope="col" class="text-right">Capaian</th>
                            <th scope="col" class="text-right">Target</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($mutu['per_kelompok'] as $kelompok => $isi)
                            <tr>
                                <th scope="rowgroup" colspan="5" class="bg-latar text-left font-semibold">{{ $kelompok }}</th>
                            </tr>
                            @foreach ($isi as $b)
                                <tr>
                                    <td class="min-w-[16rem]">
                                        <p class="font-medium">{{ $b['indikator']->nama }}</p>
                                        <p class="text-tabel teks-redup">{{ $b['indikator']->kode }}</p>
                                    </td>
                                    <td class="whitespace-nowrap text-right">
                                        @if ($b['capaian']?->penyebut !== null)
                                            {{ Angka::format($b['capaian']->pembilang) }} / {{ Angka::format($b['capaian']->penyebut) }}
                                        @else
                                            <span class="teks-redup">-</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap text-right font-semibold">{{ $b['nilai'] === null ? '-' : Angka::persen($b['nilai']) }}</td>
                                    <td class="whitespace-nowrap text-right">{{ $b['indikator']->teksTarget() }}</td>
                                    <td>
                                        @if ($b['nilai'] === null)
                                            <span class="badge-netral">Belum ada angka</span>
                                        @else
                                            <x-badge-capaian :status="$b['status']" teks-kurang="Di bawah target" />
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-kartu>

    {{-- 4. PKP --}}
    <x-kartu :judul="'4. Penilaian Kinerja Puskesmas s.d. '.$namaBulan" :padat="true" class="mb-4">
        @if ($pkp['klaster'] === [] && $manajemen['kelompok'] === [])
            <div class="kartu-isi"><x-tanpa-data pesan="Belum ada indikator PKP." /></div>
        @else
            <div class="bungkus-tabel">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th scope="col">Klaster / variabel</th>
                            <th scope="col" class="text-right">Indikator dinilai</th>
                            <th scope="col" class="text-right">Nilai</th>
                            <th scope="col">Kategori</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if ($manajemen['kelompok'] !== [])
                            <tr>
                                <td class="bg-latar font-semibold">Klaster 1 - Manajemen <span class="font-normal teks-redup">(skor 0&ndash;10)</span></td>
                                <td class="bg-latar text-right">{{ $manajemen['dinilai'] }} / {{ $manajemen['jumlah'] }}</td>
                                <td class="bg-latar text-right font-semibold">{{ $manajemen['nilai'] === null ? '-' : Angka::format($manajemen['nilai'], 2) }}</td>
                                <td class="bg-latar"><span class="{{ $badgePkp[$manajemen['kategori']] ?? 'badge-netral' }}">{{ RekapPkp::namaKategori($manajemen['kategori']) }}</span></td>
                            </tr>
                            @foreach ($manajemen['kelompok'] as $kel)
                                <tr>
                                    <td class="pl-8">{{ $kel['judul'] }}</td>
                                    <td class="text-right">{{ $kel['dinilai'] }} / {{ $kel['jumlah'] }}</td>
                                    <td class="text-right">{{ $kel['nilai'] === null ? '-' : Angka::format($kel['nilai'], 2) }}</td>
                                    <td><span class="{{ $badgePkp[$kel['kategori']] ?? 'badge-netral' }}">{{ RekapPkp::namaKategori($kel['kategori']) }}</span></td>
                                </tr>
                            @endforeach
                        @endif
                        @foreach ($pkp['klaster'] as $k)
                            <tr>
                                <td class="bg-latar font-semibold">{{ $k['judul'] }}</td>
                                <td class="bg-latar text-right">{{ $k['dinilai'] }} / {{ $k['jumlah'] }}</td>
                                <td class="bg-latar text-right font-semibold">{{ $k['nilai'] === null ? '-' : Angka::persen($k['nilai']) }}</td>
                                <td class="bg-latar"><span class="{{ $badgePkp[$k['kategori']] ?? 'badge-netral' }}">{{ RekapPkp::namaKategori($k['kategori']) }}</span></td>
                            </tr>
                            @foreach ($k['anak'] as $v)
                                <tr>
                                    <td class="pl-8">{{ $v['judul'] }}</td>
                                    <td class="text-right">{{ $v['dinilai'] }} / {{ $v['jumlah'] }}</td>
                                    <td class="text-right">{{ $v['nilai'] === null ? '-' : Angka::persen($v['nilai']) }}</td>
                                    <td><span class="{{ $badgePkp[$v['kategori']] ?? 'badge-netral' }}">{{ RekapPkp::namaKategori($v['kategori']) }}</span></td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="px-4 py-3 text-tabel teks-redup print:hidden">
                Rincian per indikator ada di menu <a href="{{ route('rekap.pkp', ['tahun' => $tahun]) }}" class="text-primer hover:underline">PKP</a>.
            </p>
        @endif
    </x-kartu>

    {{-- 5. Belum diisi --}}
    <x-kartu :judul="'5. Indikator yang belum diisi bulan '.$namaBulan.' ('.$belum['daftar']->count().')'"
             :keterangan="$belum['batas'].($belum['terlambat'] ? ' — sudah lewat.' : '.')" id="belum" class="mb-4 scroll-mt-20">
        @if ($belum['daftar']->isEmpty())
            <x-tanpa-data pesan="Semua indikator sudah diisi." />
        @else
            <div class="grid grid-cols-1 items-start gap-3 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($belum['per_pj'] as $pj => $daftar)
                    <div class="break-inside-avoid rounded-xl border border-garis p-3">
                        <p class="font-semibold {{ $pj === 'Belum ada PJ' ? 'text-mendekati' : '' }}">{{ $pj }} <span class="font-normal teks-redup">({{ $daftar->count() }})</span></p>
                        <ul class="mt-1 space-y-0.5 text-tabel">
                            @foreach ($daftar->take(12) as $ind)
                                <li><span class="font-medium">{{ $ind->kode }}</span> <span class="teks-redup">{{ \Illuminate\Support\Str::limit($ind->nama, 60) }}</span></li>
                            @endforeach
                            @if ($daftar->count() > 12)
                                <li class="teks-redup">dan {{ $daftar->count() - 12 }} lainnya</li>
                            @endif
                        </ul>
                    </div>
                @endforeach
            </div>
        @endif
    </x-kartu>

    {{-- 6. Catatan rapat --}}
    <x-kartu judul="6. Catatan rapat" id="catatan" class="mb-4 scroll-mt-20"
             :keterangan="$catatan->exists && $catatan->pengubah ? 'Terakhir diubah '.$catatan->pengubah->namaTampil().', '.$catatan->updated_at->setTimezone(config('ekinerja.zona_waktu'))->translatedFormat('j F Y H:i').'.' : null">
        @php
            $isian = [
                'agenda' => ['Agenda', 'Satu acara per baris: Pukul | Acara | Penanggung jawab'],
                'notulen' => ['Notulen / pembahasan', 'Ringkasan hasil diskusi tiap agenda'],
                'program_baru' => ['Pengenalan program baru', 'Program, kegiatan, atau aturan baru yang disampaikan'],
                'kesepakatan' => ['Kesepakatan dan tindak lanjut', 'Apa, siapa, kapan'],
            ];
        @endphp

        @if ($bisaUbahCatatan)
            <form method="POST" action="{{ route('minilokakarya.simpan') }}" class="space-y-4 print:hidden">
                @csrf
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <input type="hidden" name="bulan" value="{{ $bulan }}">
                <p class="bantuan">
                    Catatan ini untuk rapat yang membahas angka bulan {{ $namaBulan }}
                    (biasanya diadakan awal bulan berikutnya). Data rapat di bawah juga dipakai
                    untuk draf undangan dan daftar hadir.
                </p>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <x-label untuk="tanggal_rapat">Tanggal rapat</x-label>
                        <input id="tanggal_rapat" name="tanggal_rapat" type="date" class="isian"
                               value="{{ old('tanggal_rapat', $catatan->tanggal_rapat?->format('Y-m-d')) }}">
                        <x-salah untuk="tanggal_rapat" />
                    </div>
                    <div>
                        <x-label untuk="tempat">Tempat</x-label>
                        <input id="tempat" name="tempat" type="text" class="isian" maxlength="150"
                               value="{{ old('tempat', $catatan->tempat) }}" placeholder="Mis. Aula puskesmas">
                        <x-salah untuk="tempat" />
                    </div>
                    <div>
                        <x-label untuk="jam_mulai">Jam mulai</x-label>
                        <input id="jam_mulai" name="jam_mulai" type="text" class="isian" maxlength="20"
                               value="{{ old('jam_mulai', $catatan->jam_mulai) }}" placeholder="Mis. 13.00">
                        <x-salah untuk="jam_mulai" />
                    </div>
                    <div>
                        <x-label untuk="jam_selesai">Jam selesai</x-label>
                        <input id="jam_selesai" name="jam_selesai" type="text" class="isian" maxlength="20"
                               value="{{ old('jam_selesai', $catatan->jam_selesai) }}" placeholder="Kosong = selesai">
                        <x-salah untuk="jam_selesai" />
                    </div>
                    <div>
                        <x-label untuk="nomor_surat">Nomor surat undangan</x-label>
                        <input id="nomor_surat" name="nomor_surat" type="text" class="isian" maxlength="100"
                               value="{{ old('nomor_surat', $catatan->nomor_surat) }}" placeholder="Dari aplikasi persuratan">
                        <x-salah untuk="nomor_surat" />
                    </div>
                    <div>
                        <x-label untuk="tanggal_surat">Tanggal surat</x-label>
                        <input id="tanggal_surat" name="tanggal_surat" type="date" class="isian"
                               value="{{ old('tanggal_surat', $catatan->tanggal_surat?->format('Y-m-d')) }}">
                        <x-salah untuk="tanggal_surat" />
                    </div>
                </div>
                @foreach ($isian as $kolom => [$label, $contoh])
                    <div>
                        <x-label :untuk="$kolom">{{ $label }}</x-label>
                        @php
                            // Catatan baru: agenda langsung diisi templat lokmin bulanan.
                            $awal = $kolom === 'agenda' && ! $catatan->exists ? $templatAgenda : $catatan->{$kolom};
                        @endphp
                        <textarea id="{{ $kolom }}" name="{{ $kolom }}" rows="{{ in_array($kolom, ['notulen', 'agenda'], true) ? 7 : 3 }}" class="isian"
                                  placeholder="{{ $contoh }}">{{ old($kolom, $awal) }}</textarea>
                        @if ($kolom === 'agenda')
                            <p class="bantuan">Format: <code>Pukul | Acara | Penanggung jawab</code>. Baris ini menjadi lampiran agenda di draf undangan.</p>
                        @endif
                        <x-salah :untuk="$kolom" />
                    </div>
                @endforeach
                <button type="submit" class="tombol-primer">Simpan catatan</button>
            </form>
        @endif

        {{-- Tampilan baca (dan tampilan cetak). --}}
        <div class="{{ $bisaUbahCatatan ? 'hidden print:block' : '' }} space-y-3 text-isi">
            <p><span class="font-semibold">Waktu dan tempat:</span>
                {{ $catatan->tanggal_rapat?->translatedFormat('l, j F Y') ?? '.......................' }}{{ $catatan->jam_mulai ? ', pukul '.$catatan->jam_mulai.' s/d '.($catatan->jam_selesai ?: 'selesai') : '' }},
                {{ $catatan->tempat ?: '.......................' }}</p>
            @foreach ($isian as $kolom => [$label])
                <div>
                    <p class="font-semibold">{{ $label }}</p>
                    @if (filled($catatan->{$kolom}))
                        <p class="whitespace-pre-line">{{ $catatan->{$kolom} }}</p>
                    @else
                        <p class="teks-redup">Belum diisi.</p>
                    @endif
                </div>
            @endforeach
        </div>
    </x-kartu>

    {{-- Pengesahan, hanya di kertas. --}}
    <div class="hidden print:mt-10 print:grid print:grid-cols-2 print:gap-10 print:text-isi">
        <div class="text-center">
            <p>Mengetahui,</p>
            <p>Kepala {{ $namaPuskesmas }}</p>
            <p class="mt-20">(.................................................)</p>
        </div>
        <div class="text-center">
            <p>{{ $dicetak->translatedFormat('j F Y') }}</p>
            <p>Tim Mutu / Notulis</p>
            <p class="mt-20">(.................................................)</p>
        </div>
    </div>
</x-layouts.app>
