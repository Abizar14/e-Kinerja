@props(['status'])

@php
    // Warna selalu disertai tulisan dan ikon, tidak hanya warna.
    // Yang disimpan di sini adalah NAMA ikon, bukan potongan HTML, karena
    // komponen Blade di dalam string PHP tidak akan pernah dirakit.
    $gaya = match ($status) {
        'ditetapkan' => ['badge-tercapai', 'Ditetapkan', 'centang'],
        'diusulkan' => ['badge-aksen', 'Diusulkan', 'keluar'],
        default => ['badge-netral', 'Draf', 'ubah'],
    };
@endphp

<span class="{{ $gaya[0] }}">
    <x-ikon :nama="$gaya[2]" kelas="h-3.5 w-3.5" />{{ $gaya[1] }}
</span>
