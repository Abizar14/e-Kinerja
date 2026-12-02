@props(['label'])

@php
    // Warna titik mengikuti modul: SPM biru, PKP ungu, MUTU hijau, INM oranye.
    $warna = [
        'SPM' => 'bg-spm',
        'PKP' => 'bg-pkp',
        'MUTU' => 'bg-mutu',
        'INM' => 'bg-bok',
    ][$label] ?? 'bg-redup';
@endphp

<span class="badge-netral">
    <span class="titik {{ $warna }}" aria-hidden="true"></span>{{ $label }}
</span>
