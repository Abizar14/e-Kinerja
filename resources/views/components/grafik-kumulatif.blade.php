@props(['titik', 'target' => null, 'labelTarget' => null, 'judul' => 'Grafik kumulatif'])

@php
    use App\Support\Angka;
    use App\Support\Bulan;

    // Ukuran gambar dalam satuan viewBox, bukan piksel, supaya ikut melebar.
    $lebar = 720;
    $tinggi = 220;
    $kiri = 46;
    $bawah = 28;
    $atas = 12;

    $nilai = array_filter($titik, fn ($n) => $n !== null);
    $puncak = max(array_merge(array_values($nilai), [(float) ($target ?? 0), 1]));

    // Dibulatkan ke atas agar garis skala tidak menempel di tepi.
    $puncak = $puncak * 1.1;

    $x = fn (int $bulan) => $kiri + ($bulan - 1) * (($lebar - $kiri - 10) / 11);
    $y = fn (float $n) => $atas + (1 - ($n / $puncak)) * ($tinggi - $atas - $bawah);

    // Rangkaian titik untuk garis capaian.
    $garis = [];
    foreach ($titik as $bulan => $n) {
        if ($n !== null) {
            $garis[] = round($x($bulan), 1).','.round($y((float) $n), 1);
        }
    }
@endphp

<figure>
    <figcaption class="mb-2 text-tabel teks-redup">{{ $judul }}</figcaption>

    {{-- Semua ukuran dipasang sebagai atribut SVG, bukan gaya sebaris,
         supaya tetap jalan di bawah CSP yang ketat. --}}
    <svg viewBox="0 0 {{ $lebar }} {{ $tinggi }}" class="h-56 w-full" role="img"
         aria-label="{{ $judul }}">

        {{-- Garis skala mendatar beserta angkanya. --}}
        @foreach ([0, 0.25, 0.5, 0.75, 1] as $bagian)
            @php $n = $puncak * $bagian; @endphp
            <line x1="{{ $kiri }}" y1="{{ round($y($n), 1) }}"
                  x2="{{ $lebar - 10 }}" y2="{{ round($y($n), 1) }}"
                  stroke="#E2E8E7" stroke-width="1"/>
            <text x="{{ $kiri - 8 }}" y="{{ round($y($n) + 4, 1) }}"
                  text-anchor="end" font-size="11" fill="#6B7280">{{ Angka::format($n, 0) }}</text>
        @endforeach

        {{-- Garis target, dibedakan dengan garis putus-putus dan diberi tulisan. --}}
        @if ($target !== null)
            <line x1="{{ $kiri }}" y1="{{ round($y((float) $target), 1) }}"
                  x2="{{ $lebar - 10 }}" y2="{{ round($y((float) $target), 1) }}"
                  stroke="#E0A526" stroke-width="2" stroke-dasharray="6 4"/>
            <text x="{{ $lebar - 12 }}" y="{{ round($y((float) $target) - 6, 1) }}"
                  text-anchor="end" font-size="11" fill="#B07D14">{{ $labelTarget ? $labelTarget.': ' : 'Target ' }}{{ Angka::format($target) }}</text>
        @endif

        {{-- Garis capaian kumulatif. --}}
        @if (count($garis) > 1)
            <polyline points="{{ implode(' ', $garis) }}" fill="none"
                      stroke="#0F766E" stroke-width="2.5"
                      stroke-linecap="round" stroke-linejoin="round"/>
        @endif

        {{-- Titik tiap bulan yang sudah terisi. --}}
        @foreach ($titik as $bulan => $n)
            @if ($n !== null)
                <circle cx="{{ round($x($bulan), 1) }}" cy="{{ round($y((float) $n), 1) }}"
                        r="3.5" fill="#0F766E"/>
            @endif
            <text x="{{ round($x($bulan), 1) }}" y="{{ $tinggi - 8 }}"
                  text-anchor="middle" font-size="11" fill="#6B7280">{{ Bulan::singkat($bulan) }}</text>
        @endforeach
    </svg>

    @if (count($garis) < 2)
        <p class="text-tabel teks-redup">Grafik muncul setelah ada angka minimal dua bulan.</p>
    @endif
</figure>
