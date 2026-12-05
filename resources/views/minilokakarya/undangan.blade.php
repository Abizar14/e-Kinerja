@php
    $zona = ['Asia/Jakarta' => 'WIB', 'Asia/Pontianak' => 'WIB', 'Asia/Makassar' => 'WITA', 'Asia/Jayapura' => 'WIT'][config('ekinerja.zona_waktu')] ?? '';
    $titik = '.......................';
    $hariTanggal = $catatan->tanggal_rapat?->translatedFormat('l, d F Y') ?? $titik;
    $pukul = $catatan->jam_mulai
        ? trim($catatan->jam_mulai.' '.$zona).' s/d '.($catatan->jam_selesai ? trim($catatan->jam_selesai.' '.$zona) : 'selesai')
        : $titik;
    $hal = 'Lokakarya Mini Bulan '.$namaBulanRapat;
@endphp

<x-layouts.app judul="Draf undangan minilokakarya" :polos="true"
               :keterangan="'Nota dinas dan lampiran agenda lokmin bulan '.$namaBulanRapat.' '.$tahunRapat.'.'">
    <x-slot:aksi>
        <a href="{{ route('minilokakarya.index', ['tahun' => $tahun, 'bulan' => $bulan]) }}" class="tombol-netral tombol-kecil">Kembali</a>
        <div x-data="cetak">
            <button type="button" class="tombol-primer tombol-kecil" x-on:click="cetak">
                <x-ikon nama="cetak" kelas="h-4 w-4" /> Cetak / simpan PDF
            </button>
        </div>
    </x-slot:aksi>

    @include('minilokakarya.catatan-surat')

    {{-- Lembar 1: nota dinas --}}
    <article class="kertas-surat halaman-surat">
        @include('minilokakarya.kop')

        <h2 class="mt-5 text-center text-base font-bold">NOTA DINAS</h2>
        <table class="mt-2 w-full text-[15px]">
            <tbody>
                @foreach ([
                    'Yth' => 'Staf '.$kop['puskesmas'],
                    'Dari' => 'Kepala '.$kop['puskesmas'],
                    'Tanggal' => $tanggalSurat->translatedFormat('d F Y'),
                    'Nomor' => $catatan->nomor_surat ?: $titik,
                    'Sifat' => 'Biasa',
                    'Hal' => $hal,
                ] as $label => $isi)
                    <tr>
                        <td class="w-28 py-0.5 align-top">{{ $label }}</td>
                        <td class="w-4 py-0.5 align-top">:</td>
                        <td class="py-0.5 align-top">{{ $isi }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <hr class="mt-3 border-t-4 border-double border-current">

        <div class="mt-6 space-y-4 text-justify text-[15px] leading-relaxed">
            <p class="indent-12">
                Sehubungan dengan dilaksanakannya kegiatan Lokakarya Mini bulan {{ $namaBulanRapat }}
                {{ $kop['puskesmas'] }}, kami bermaksud mengundang Bapak/Ibu dalam pertemuan yang akan
                dilaksanakan pada:
            </p>

            <table class="ml-12">
                <tbody>
                    @foreach (['Hari/Tanggal' => $hariTanggal, 'Pukul' => $pukul, 'Tempat' => $catatan->tempat ?: $titik] as $label => $isi)
                        <tr>
                            <td class="w-32 py-0.5 align-top">{{ $label }}</td>
                            <td class="w-4 py-0.5 align-top">:</td>
                            <td class="py-0.5 align-top">{{ $isi }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <p class="indent-12">
                Mengingat pentingnya kegiatan tersebut, kiranya Bapak/Ibu dapat hadir tepat waktu.
                Demikian undangan ini disampaikan, atas kerja samanya diucapkan terima kasih.
            </p>
        </div>

        <div class="ml-auto mt-10 w-80 text-[15px]">
            <p>Kepala {{ $kop['puskesmas'] }},</p>
            <div class="h-24"></div>
            <p class="font-semibold underline">{{ $kop['kepala_nama'] ?: '(................................................)' }}</p>
            @if ($kop['kepala_pangkat'] !== '')
                <p>{{ $kop['kepala_pangkat'] }}</p>
            @endif
            <p>NIP. {{ $kop['kepala_nip'] ?: '..............................' }}</p>
        </div>
    </article>

    {{-- Lembar 2: lampiran agenda --}}
    <article class="kertas-surat halaman-surat mt-6 break-before-page">
        @include('minilokakarya.kop')

        <p class="mt-5 text-[15px]">Lampiran</p>
        <h2 class="mt-3 text-center text-base font-bold uppercase">Agenda Lokmin Bulan {{ $namaBulanRapat }} Tahun {{ $tahunRapat }}</h2>
        <p class="mt-2 text-[15px] font-semibold">Hari/Tanggal: {{ $hariTanggal }}</p>

        @if ($agenda === [])
            <p class="mt-4 text-[15px] teks-redup">Agenda belum diisi di Catatan rapat.</p>
        @else
            <table class="mt-2 w-full border-collapse text-[15px]">
                <thead>
                    <tr>
                        <th class="w-10 border border-current px-2 py-1.5 text-left">No.</th>
                        <th class="w-44 border border-current px-2 py-1.5 text-left">Pukul</th>
                        <th class="border border-current px-2 py-1.5 text-left">Agenda</th>
                        <th class="w-36 border border-current px-2 py-1.5 text-left">PIC</th>
                    </tr>
                </thead>
                <tbody>
                    @php $nomor = 0; @endphp
                    @foreach ($agenda as $baris)
                        <tr>
                            <td class="border border-current px-2 py-1.5 align-top">{{ $baris['pukul'] !== '' ? ++$nomor : '' }}</td>
                            <td class="border border-current px-2 py-1.5 align-top">{{ $baris['pukul'] !== '' ? trim($baris['pukul'].' '.$zona) : '' }}</td>
                            <td class="border border-current px-2 py-1.5 align-top">{{ $baris['acara'] }}</td>
                            <td class="border border-current px-2 py-1.5 align-top">{{ $baris['pj'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </article>
</x-layouts.app>
