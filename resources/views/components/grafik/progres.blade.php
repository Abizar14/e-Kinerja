@props(['persen' => null, 'status' => null, 'target' => null, 'tunda' => 1])

{{--
    Batang progres mendatar beranimasi. Lebar diisi lewat atribut SVG
    (bukan gaya sebaris) supaya aman untuk CSP. Ujung membulat berasal dari
    pembungkus rounded-full, karena SVG-nya direntang (preserveAspectRatio
    none). $target, bila ada, digambar sebagai garis tegak penanda target
    (dalam persen 0-100) di lapisan terpisah supaya tidak terpotong.
--}}
@php
    $p = $persen === null ? 0 : max(0, min(100, (float) $persen));
    $warna = match ($status) {
        'tercapai' => '#1E8A4C',
        'mendekati' => '#E0A526',
        'kurang' => '#E05252',
        default => '#0E8F7E',
    };
    $t = $target === null ? null : max(0, min(100, (float) $target));
@endphp
<div {{ $attributes->merge(['class' => 'relative']) }}>
    <div class="h-2.5 overflow-hidden rounded-full bg-[#E8EFEE]">
        @if ($p > 0)
            <svg viewBox="0 0 100 10" preserveAspectRatio="none" class="block h-full w-full"
                 aria-hidden="true" focusable="false">
                <rect x="0" y="0" width="{{ round($p, 2) }}" height="10" fill="{{ $warna }}"
                      class="anim-melebar tunda-{{ max(1, min((int) $tunda, 12)) }}"/>
            </svg>
        @endif
    </div>
    @if ($t !== null)
        <svg viewBox="0 0 100 10" preserveAspectRatio="none"
             class="pointer-events-none absolute inset-x-0 -top-1 h-[18px] w-full overflow-visible"
             aria-hidden="true" focusable="false">
            <line x1="{{ $t }}" y1="0" x2="{{ $t }}" y2="10" stroke="#14302C" stroke-opacity=".45"
                  stroke-width="2" vector-effect="non-scaling-stroke"/>
        </svg>
    @endif
</div>
