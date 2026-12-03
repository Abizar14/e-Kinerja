@props(['persen' => 0, 'warna' => '#0E8F7E', 'ukuran' => 'h-16 w-16', 'label' => null])

{{--
    Cincin progres beranimasi. Panjang busur dipasang lewat atribut
    stroke-dasharray (pathLength 100), animasinya dari CSS .anim-cincin.
--}}
@php
    $p = max(0, min(100, (float) $persen));
@endphp
<div {{ $attributes->merge(['class' => 'relative inline-flex shrink-0 items-center justify-center '.$ukuran]) }}>
    <svg viewBox="0 0 44 44" class="h-full w-full -rotate-90" aria-hidden="true" focusable="false">
        <circle cx="22" cy="22" r="18" fill="none" stroke="#E2EBE9" stroke-width="5"/>
        <circle cx="22" cy="22" r="18" fill="none" stroke="{{ $warna }}" stroke-width="5"
                stroke-linecap="round" pathLength="100" stroke-dasharray="{{ round($p, 1) }} 100"
                class="anim-cincin"/>
    </svg>
    <span class="absolute text-[12px] font-bold text-teks">{{ $label ?? \App\Support\Angka::format(round($p), 0).'%' }}</span>
</div>
