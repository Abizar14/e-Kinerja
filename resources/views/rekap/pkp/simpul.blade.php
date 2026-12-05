{{--
    Satu simpul pohon PKP: baris judul variabel, indikator langsungnya,
    lalu anak-anaknya. Dipanggil berulang untuk setiap tingkat.
--}}
@php
    use App\Support\Angka;
    use App\Support\RekapPkp;

    $badge = ['baik' => 'badge-tercapai', 'cukup' => 'badge-aksen', 'kurang' => 'badge-kurang'];
    $status = ['baik' => 'tercapai', 'cukup' => 'mendekati', 'kurang' => 'kurang'];
    $jarak = ['pl-4', 'pl-4', 'pl-8', 'pl-12', 'pl-16'];
    $jarakIndikator = $jarak[min($tingkat + ($akar ? 0 : 1), 4)];
@endphp

@unless ($akar)
    <tr>
        <th scope="row" colspan="5" class="{{ $jarak[min($tingkat, 4)] }} bg-latar text-left font-semibold">
            {{ $simpul['judul'] }}
        </th>
        <td class="whitespace-nowrap bg-latar">
            <span class="font-semibold">{{ $simpul['nilai'] === null ? '-' : Angka::persen($simpul['nilai']) }}</span>
            @if ($simpul['kategori'])
                <span class="{{ $badge[$simpul['kategori']] }} ml-1">{{ RekapPkp::namaKategori($simpul['kategori']) }}</span>
            @endif
        </td>
    </tr>
@endunless

@foreach ($simpul['indikator'] as $i => $b)
    @php $ind = $b['indikator']; @endphp
    <tr>
        <td class="{{ $jarakIndikator }} min-w-[16rem]">
            <p class="font-medium">{{ $ind->nama }}</p>
            <p class="text-tabel teks-redup">
                {{ $ind->kode }}
                @if ($b['spm'])
                    <span class="badge-primer ml-1">angka dari SPM</span>
                @endif
                @if (! $b['persen'] && $b['hitung'] !== 'jumlah')
                    &middot; {{ RekapPkp::namaHitung($b['hitung']) }}
                @endif
                &middot; {{ $b['bulan_terisi'] }} bulan terisi
            </p>
            <x-cara-hitung :indikator="$ind" />
        </td>
        <td class="whitespace-nowrap text-right">{{ $b['persen'] ? '-' : Angka::format($b['sasaran']) }}</td>
        <td class="whitespace-nowrap text-right">
            @if ($b['target'] === null)
                <span class="teks-redup">-</span>
            @else
                {{ $ind->operator === '<=' ? 'maks. ' : '' }}{{ Angka::persen($b['target']) }}
            @endif
        </td>
        <td class="whitespace-nowrap text-right">{{ $b['persen'] ? '-' : Angka::format($b['target_abs']) }}</td>
        <td class="whitespace-nowrap text-right font-medium">
            {{ $b['persen'] ? Angka::persen($b['hasil']) : Angka::format($b['hasil']) }}
        </td>
        <td class="min-w-[10rem]">
            @if ($b['cakupan'] === null)
                <span class="text-tabel teks-redup">{{ $b['alasan'] ?? 'Belum bisa dihitung.' }}</span>
                @if (in_array($b['alasan'], ['Sasaran belum diisi.', 'Target belum diisi.'], true))
                    @can('kelola-indikator')
                        <a href="{{ route('indikator.edit', $ind) }}" class="text-tabel font-semibold text-primer-tua underline print:hidden">Lengkapi</a>
                    @endcan
                @endif
            @else
                <div class="mb-1 flex items-baseline justify-between gap-2">
                    <span class="font-semibold">{{ Angka::persen($b['cakupan']) }}</span>
                    <span class="{{ $badge[$b['kategori']] }}">{{ RekapPkp::namaKategori($b['kategori']) }}</span>
                </div>
                <x-grafik.progres :persen="$b['cakupan']" :status="$status[$b['kategori']]" :tunda="min($i + 1, 12)" />
            @endif
        </td>
    </tr>
@endforeach

@foreach ($simpul['anak'] as $anak)
    @include('rekap.pkp.simpul', ['simpul' => $anak, 'tingkat' => $tingkat + 1, 'akar' => false])
@endforeach
