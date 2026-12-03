@props(['bagian' => [], 'tengah' => null, 'keterangan' => null])

{{--
    Donat beranimasi. $bagian: daftar [label, jumlah, warna hex].
    Tiap potong adalah lingkaran dengan stroke-dasharray dan
    stroke-dashoffset lewat atribut (pathLength 100), jadi aman untuk CSP.
--}}
@php
    $total = array_sum(array_column($bagian, 1));
    $mulai = 0;
@endphp
<div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-5']) }}>
    <div class="relative h-36 w-36 shrink-0">
        <svg viewBox="0 0 44 44" class="h-full w-full -rotate-90" role="img"
             aria-label="{{ collect($bagian)->map(fn ($b) => $b[0].' '.$b[1])->implode(', ') }}">
            <circle cx="22" cy="22" r="16" fill="none" stroke="#EEF3F2" stroke-width="7"/>
            @if ($total > 0)
                @foreach ($bagian as $i => [$label, $jumlah, $warna])
                    @php $panjang = $jumlah / $total * 100; @endphp
                    @if ($jumlah > 0)
                        <circle cx="22" cy="22" r="16" fill="none" stroke="{{ $warna }}" stroke-width="7"
                                pathLength="100"
                                stroke-dasharray="{{ round(max($panjang - 0.6, 0.1), 2) }} 100"
                                stroke-dashoffset="{{ round(-$mulai, 2) }}"
                                class="anim-cincin tunda-{{ min($i * 2 + 1, 12) }}"/>
                    @endif
                    @php $mulai += $panjang; @endphp
                @endforeach
            @endif
        </svg>
        <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
            <span class="text-[24px] font-bold leading-7 text-teks">{{ $tengah ?? $total }}</span>
            @if ($keterangan)
                <span class="text-[11px] leading-3 teks-redup">{{ $keterangan }}</span>
            @endif
        </div>
    </div>

    <ul class="min-w-[10rem] flex-1 space-y-2">
        @foreach ($bagian as [$label, $jumlah, $warna])
            <li class="flex items-center gap-2 text-isi">
                <svg viewBox="0 0 10 10" class="h-2.5 w-2.5 shrink-0" aria-hidden="true"><circle cx="5" cy="5" r="5" fill="{{ $warna }}"/></svg>
                <span class="flex-1">{{ $label }}</span>
                <span class="font-semibold">{{ $jumlah }}</span>
                <span class="w-12 text-right text-tabel teks-redup">
                    {{ $total > 0 ? \App\Support\Angka::format(round($jumlah / $total * 100), 0).'%' : '-' }}
                </span>
            </li>
        @endforeach
    </ul>
</div>
