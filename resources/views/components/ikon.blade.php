@props(['nama', 'kelas' => 'h-4 w-4'])

{{--
    Ikon berbentuk SVG sebaris.

    Dulu ikon memakai karakter seperti &#9776; dan &#10003;. Masalahnya, huruf
    Inter yang kita bundel hanya berisi subset "latin" sehingga lambang-lambang
    itu tidak punya bentuk dan tampil kosong di sebagian peramban.

    SVG sebaris aman untuk CSP yang ketat: ini penanda biasa, bukan gaya atau
    skrip sebaris. Warnanya mengikuti warna tulisan di sekitarnya (currentColor).
--}}
@php
    // Setiap ikon hanya berisi isi di dalam <svg>, supaya atribut luarnya seragam.
    $bentuk = [
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 8h.01"/>',
        'peringatan' => '<path d="M10.3 4.3 2.5 18a2 2 0 0 0 1.7 3h15.6a2 2 0 0 0 1.7-3L13.7 4.3a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
        'centang' => '<path d="m4 12.5 5.5 5.5L20 7"/>',
        'silang' => '<path d="M6 6l12 12"/><path d="M18 6 6 18"/>',
        'ubah' => '<path d="M4 20h4L19.5 8.5a2.1 2.1 0 0 0-3-3L5 17v3"/><path d="m14.5 6.5 3 3"/>',
        'keluar' => '<path d="M14 4h6v6"/><path d="M20 4 10 14"/><path d="M18 14v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4"/>',
        'menu' => '<path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/>',
        'panah-bawah' => '<path d="m6 9 6 6 6-6"/>',
        'kunci' => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'salin' => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M15 5a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2"/>',
        'cari' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4.3-4.3"/>',
    ];
@endphp

<svg {{ $attributes->merge(['class' => $kelas.' shrink-0']) }}
     viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
     stroke-linecap="round" stroke-linejoin="round"
     aria-hidden="true" focusable="false">
    {!! $bentuk[$nama] ?? $bentuk['info'] !!}
</svg>
