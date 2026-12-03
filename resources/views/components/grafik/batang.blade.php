@props(['nilai' => [], 'label' => [], 'target' => null, 'akhiran' => '%', 'judul' => 'Grafik batang'])

{{--
    Grafik batang vertikal beranimasi (batang tumbuh dari bawah bergantian).
    $nilai: [kunci => angka 0-100 atau null]. Warna batang mengikuti apakah
    angkanya mencapai $target.
--}}
@php
    $lebar = 640;
    $tinggi = 200;
    $kiri = 34;
    $bawah = 24;
    $atas = 18;
    $jumlah = max(count($nilai), 1);
    $slot = ($lebar - $kiri - 6) / $jumlah;
    $tebal = min(30, $slot * 0.58);
    $y = fn (float $n) => $atas + (1 - $n / 100) * ($tinggi - $atas - $bawah);
    $id = 'batang-'.substr(md5(uniqid('', true)), 0, 8);
@endphp

{{-- Di layar sempit grafik digeser mendatar supaya tulisan tetap terbaca. --}}
<div class="overflow-x-auto">
<svg viewBox="0 0 {{ $lebar }} {{ $tinggi }}" class="h-52 w-full min-w-[34rem]" role="img" aria-label="{{ $judul }}">
    <defs>
        <linearGradient id="{{ $id }}-ya" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#2DD4BF"/><stop offset="1" stop-color="#0E8F7E"/>
        </linearGradient>
        <linearGradient id="{{ $id }}-tidak" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#F6C661"/><stop offset="1" stop-color="#E0A526"/>
        </linearGradient>
    </defs>

    @foreach ([0, 25, 50, 75, 100] as $garis)
        <line x1="{{ $kiri }}" x2="{{ $lebar - 6 }}" y1="{{ round($y($garis), 1) }}" y2="{{ round($y($garis), 1) }}"
              stroke="#EDF2F1" stroke-width="1"/>
        <text x="{{ $kiri - 6 }}" y="{{ round($y($garis) + 3.5, 1) }}" text-anchor="end" font-size="10" fill="#8A9A96">{{ $garis }}</text>
    @endforeach

    @foreach (array_values($nilai) as $i => $n)
        @php
            $tengah = $kiri + $slot * $i + $slot / 2;
            $teks = array_values($label)[$i] ?? '';
        @endphp
        @if ($n !== null)
            @php $atasBatang = $y(max(0, min(100, (float) $n))); @endphp
            <rect x="{{ round($tengah - $tebal / 2, 1) }}" y="{{ round($atasBatang, 1) }}"
                  width="{{ round($tebal, 1) }}" height="{{ round(max($tinggi - $bawah - $atasBatang, 1.5), 1) }}" rx="5"
                  fill="url(#{{ $id }}-{{ $target === null || $n >= $target ? 'ya' : 'tidak' }})"
                  class="anim-batang tunda-{{ min($i + 1, 12) }}">
                <title>{{ $teks }}: {{ \App\Support\Angka::format($n) }}{{ $akhiran }}</title>
            </rect>
            <text x="{{ round($tengah, 1) }}" y="{{ round($atasBatang - 5, 1) }}" text-anchor="middle"
                  font-size="10" font-weight="600" fill="#14302C" class="anim-pudar">{{ \App\Support\Angka::format(round($n), 0) }}</text>
        @else
            <rect x="{{ round($tengah - $tebal / 2, 1) }}" y="{{ $tinggi - $bawah - 3 }}" width="{{ round($tebal, 1) }}"
                  height="3" rx="1.5" fill="#E2EBE9"/>
        @endif
        <text x="{{ round($tengah, 1) }}" y="{{ $tinggi - 7 }}" text-anchor="middle" font-size="10.5" fill="#5A6E6A">{{ $teks }}</text>
    @endforeach

    @if ($target !== null)
        <line x1="{{ $kiri }}" x2="{{ $lebar - 6 }}" y1="{{ round($y((float) $target), 1) }}" y2="{{ round($y((float) $target), 1) }}"
              stroke="#E0A526" stroke-width="1.5" stroke-dasharray="5 4"/>
    @endif
</svg>
</div>
