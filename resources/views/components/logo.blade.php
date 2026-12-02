@props(['kelas' => 'h-9 w-9'])

{{--
    Logo e-Kinerja: palang kesehatan di dalam kotak, dengan tiga batang naik
    sebagai lambang capaian yang diukur tiap bulan.

    Digambar sebaris supaya tidak menambah permintaan berkas dan tetap tajam
    di layar beresolusi tinggi.
--}}
<svg {{ $attributes->merge(['class' => $kelas.' shrink-0']) }}
     viewBox="0 0 40 40" fill="none" aria-hidden="true" focusable="false">
    <rect width="40" height="40" rx="10" fill="#0F766E"/>
    <path d="M17.2 9h5.6v5.6H28v5.6h-5.2V26h-5.6v-5.8H12v-5.6h5.2V9Z" fill="#fff" opacity=".92"/>
    <rect x="12" y="29" width="4" height="3" rx="1.2" fill="#E0A526"/>
    <rect x="18" y="26.5" width="4" height="5.5" rx="1.2" fill="#E0A526"/>
    <rect x="24" y="23.5" width="4" height="8.5" rx="1.2" fill="#E0A526"/>
</svg>
