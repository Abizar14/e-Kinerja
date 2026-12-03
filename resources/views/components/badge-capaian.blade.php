@props(['status' => null, 'teksKurang' => 'Kurang'])

{{-- Status warna PRD R4, selalu disertai ikon dan tulisan (tetap terbaca saat dicetak hitam-putih). --}}
@if ($status === 'tercapai')
    <span {{ $attributes->merge(['class' => 'badge-tercapai']) }}><x-ikon nama="centang" kelas="h-3.5 w-3.5" />Tercapai</span>
@elseif ($status === 'mendekati')
    <span {{ $attributes->merge(['class' => 'badge-aksen']) }}><x-ikon nama="peringatan" kelas="h-3.5 w-3.5" />Mendekati</span>
@elseif ($status === 'kurang')
    <span {{ $attributes->merge(['class' => 'badge-kurang']) }}><x-ikon nama="silang" kelas="h-3.5 w-3.5" />{{ $teksKurang }}</span>
@endif
