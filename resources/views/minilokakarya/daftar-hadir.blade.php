@php
    $titik = '.......................';
    $tambahan = 5; // baris kosong untuk tamu atau pegawai yang belum terdaftar
@endphp

<x-layouts.app judul="Daftar hadir minilokakarya" :polos="true"
               :keterangan="'Lokmin bulan '.$namaBulanRapat.' '.$tahunRapat.', '.$pegawai->count().' pegawai aktif.'">
    <x-slot:aksi>
        <a href="{{ route('minilokakarya.index', ['tahun' => $tahun, 'bulan' => $bulan]) }}" class="tombol-netral tombol-kecil">Kembali</a>
        <div x-data="cetak">
            <button type="button" class="tombol-primer tombol-kecil" x-on:click="cetak">
                <x-ikon nama="cetak" kelas="h-4 w-4" /> Cetak / simpan PDF
            </button>
        </div>
    </x-slot:aksi>

    @include('minilokakarya.catatan-surat')

    <article class="kertas-surat halaman-surat">
        @include('minilokakarya.kop')

        <h2 class="mt-5 text-center text-base font-bold uppercase">Daftar Hadir</h2>
        <p class="text-center text-base font-bold uppercase">Lokakarya Mini Bulan {{ $namaBulanRapat }} Tahun {{ $tahunRapat }}</p>

        <table class="mt-4 text-[15px]">
            <tbody>
                @foreach (['Hari/Tanggal' => $catatan->tanggal_rapat?->translatedFormat('l, d F Y') ?? $titik, 'Tempat' => $catatan->tempat ?: $titik] as $label => $isi)
                    <tr>
                        <td class="w-32 py-0.5">{{ $label }}</td>
                        <td class="w-4 py-0.5">:</td>
                        <td class="py-0.5">{{ $isi }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="mt-3 w-full border-collapse text-sm">
            <thead>
                <tr>
                    <th class="w-10 border border-current px-2 py-1.5 text-left">No.</th>
                    <th class="border border-current px-2 py-1.5 text-left">Nama</th>
                    <th class="w-40 border border-current px-2 py-1.5 text-left">Jabatan / Klaster</th>
                    <th class="w-44 border border-current px-2 py-1.5 text-left">Tanda tangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pegawai as $i => $p)
                    <tr class="break-inside-avoid">
                        <td class="border border-current px-2 py-2.5 align-top">{{ $i + 1 }}</td>
                        <td class="border border-current px-2 py-2.5 align-top">
                            {{ $p->nama }}
                            @if ($p->nip)
                                <span class="block text-xs">NIP. {{ $p->nip }}</span>
                            @endif
                        </td>
                        <td class="border border-current px-2 py-2.5 align-top">{{ $p->jabatan ?: ($p->kelompok?->nama ?? '') }}</td>
                        <td class="border border-current px-2 py-2.5 align-top {{ $i % 2 === 1 ? 'pl-20' : '' }}">{{ $i + 1 }}.</td>
                    </tr>
                @endforeach
                @for ($j = 0; $j < $tambahan; $j++)
                    @php $n = $pegawai->count() + $j + 1; @endphp
                    <tr class="break-inside-avoid">
                        <td class="border border-current px-2 py-2.5">{{ $n }}</td>
                        <td class="border border-current px-2 py-2.5"></td>
                        <td class="border border-current px-2 py-2.5"></td>
                        <td class="border border-current px-2 py-2.5 {{ ($n - 1) % 2 === 1 ? 'pl-20' : '' }}">{{ $n }}.</td>
                    </tr>
                @endfor
            </tbody>
        </table>
    </article>
</x-layouts.app>
