@props(['kelas' => 'h-9 w-9'])

{{--
    Logo e-Kinerja: hati dengan garis detak jantung di dalam kotak teal,
    lambang layanan kesehatan yang kinerjanya dipantau tiap bulan.

    Digambar sebaris (tanpa gaya sebaris) supaya aman untuk CSP yang ketat.
    Id gradien dibuat unik agar logo bisa tampil lebih dari sekali di halaman.
--}}
@php $id = 'logo-'.substr(md5(uniqid('', true)), 0, 8); @endphp
<svg {{ $attributes->merge(['class' => $kelas.' shrink-0']) }}
     viewBox="0 0 40 40" fill="none" aria-hidden="true" focusable="false">
    <defs>
        <linearGradient id="{{ $id }}" x1="0" y1="0" x2="40" y2="40" gradientUnits="userSpaceOnUse">
            <stop offset="0" stop-color="#2DD4BF"/>
            <stop offset="1" stop-color="#0A6B5F"/>
        </linearGradient>
    </defs>
    <rect width="40" height="40" rx="11" fill="url(#{{ $id }})"/>
    <path d="M28.6 21.3 20 29.6l-8.6-8.3a5.6 5.6 0 0 1 8.6-7.1 5.6 5.6 0 0 1 8.6 7.1Z"
          fill="#fff" opacity=".95"/>
    <path d="M9 20.5h6l1.8-3.6 2.6 7 2.2-4.6h1.4H31" stroke="#0E8F7E" stroke-width="2.2"
          stroke-linecap="round" stroke-linejoin="round"/>
</svg>
