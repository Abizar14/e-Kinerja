@php
    use App\Support\Angka;
    use App\Support\Bulan;
    use App\Support\Rekap;

    $indikator = $satu['indikator'];
    $rasio = $indikator->tipe_input === 'rasio_bulanan';
    $status = Rekap::status($indikator, $satu['total']);
@endphp

<tr>
    <td class="whitespace-nowrap font-medium">{{ $indikator->kode }}</td>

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
    </td>

    <td class="whitespace-nowrap">{{ $indikator->operator }} {{ Angka::format($indikator->target) }}</td>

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
