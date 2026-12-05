@php
    use App\Support\Angka;
    use App\Support\Bulan;
    use App\Support\Rekap;

    $indikator = $satu['indikator'];
    $rasio = $indikator->tipe_input === 'rasio_bulanan';
    $status = Rekap::status($indikator, $satu['total']);
@endphp

<tr>
    <td class="sticky left-0 whitespace-nowrap bg-kartu font-medium">{{ $indikator->kode }}</td>

    <td class="min-w-[14rem]">
        <p class="font-medium">{{ $indikator->nama }}</p>
        <p class="text-tabel teks-redup">
            PJ:
            @forelse ($indikator->pj as $pj)
                {{ $pj->nama }}@if (! $loop->last), @endif
            @empty
                belum ada
            @endforelse
        </p>
        <x-cara-hitung :indikator="$indikator" />
    </td>

    <td class="whitespace-nowrap">{{ $indikator->teksTarget() }}</td>

    {{-- Angka tiap bulan, seperti kolom JAN-DEC di Excel (PRD F1.3). --}}
    @foreach ($satu['bulanan'] as $isi)
        @php
            $tanpaSasaran = $rasio && $isi['ada'] && $isi['penyebut'] !== null && (float) $isi['penyebut'] == 0.0;
            $statusBulan = $isi['ada'] && ! $tanpaSasaran && $rasio
                ? Rekap::status($indikator, $isi['nilai'] === null ? null : (float) $isi['nilai'])
                : null;
            $warna = match ($statusBulan) {
                'tercapai' => 'text-tercapai',
                'mendekati' => 'text-mendekati',
                'kurang' => 'text-kurang',
                default => '',
            };
        @endphp
        {{-- Warna dipasang pada span: gaya .tabel tbody td menimpa warna pada td. --}}
        <td class="whitespace-nowrap text-right">
            @if (! $isi['ada'])
                <span class="teks-redup">&ndash;</span>
            @elseif ($tanpaSasaran)
                <span class="teks-redup" title="Tidak ada sasaran bulan ini">TS</span>
            @elseif ($rasio)
                <span class="{{ $warna }}">{{ Angka::persen($isi['nilai']) }}</span>
            @else
                <span class="{{ $warna }}">{{ Angka::format($isi['nilai']) }}</span>
            @endif
            @if ($isi['belum_verifikasi'])
                <span class="teks-redup" title="Belum diverifikasi Tim Mutu">*</span>
            @endif
        </td>
    @endforeach

    @foreach ([1, 2] as $nomor)
        <td class="whitespace-nowrap text-right">
            @if (! $satu['semester'][$nomor]['ada'])
                <span class="teks-redup">&ndash;</span>
            @elseif ($satu['semester'][$nomor]['persen'] !== null)
                {{ Angka::persen($satu['semester'][$nomor]['persen']) }}
            @else
                {{ Angka::format($satu['semester'][$nomor]['jumlah']) }}
            @endif
        </td>
    @endforeach

    <td class="whitespace-nowrap text-right">
        <span class="font-semibold">
            {{ $rasio ? Angka::persen($satu['total']) : Angka::format($satu['total']) }}
        </span>
        <x-badge-capaian :status="$status" class="mt-1" />
        @if ($satu['rata_rata_persen'])
            <p class="mt-1 text-tabel teks-redup" title="Bulan hasil impor Excel hanya berisi persen, jadi dihitung rata-rata seperti di Excel.">
                ada data impor Excel
            </p>
        @endif
    </td>

    <td class="min-w-[16rem]">
        @if ($satu['analisa_terakhir'])
            <p class="text-tabel">
                <strong>{{ Bulan::nama($satu['analisa_terakhir']['bulan']) }}:</strong>
                {{ $satu['analisa_terakhir']['analisa'] }}
            </p>
            @if ($satu['analisa_terakhir']['rtl'])
                <p class="mt-1 text-tabel teks-redup">
                    Tindak lanjut: {{ $satu['analisa_terakhir']['rtl'] }}
                </p>
            @endif
        @else
            <span class="teks-redup">Belum ada analisa</span>
        @endif
    </td>
</tr>
