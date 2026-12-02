@props(['daftar'])

{{-- Kata sandi sementara hanya ditampilkan satu kali. Setelah halaman ini
     ditutup atau dimuat ulang, sandi tidak bisa dilihat lagi. --}}
@php
    $teksSalin = collect($daftar)
        ->map(fn ($b) => $b['nama'].' | '.$b['username'].' | '.$b['sandi'])
        ->implode("\n");
@endphp

<x-kartu judul="Kata sandi sementara" keterangan="Catat atau cetak sekarang. Daftar ini tidak dapat dibuka lagi.">
    <x-slot:aksi>
        <button type="button" class="tombol-netral tombol-kecil"
                x-data="salinTeks" x-on:click="salin"
                data-salin="{{ $teksSalin }}" data-sasaran="tabel-sandi-sekali">
            <span x-text="labelTombol">Salin</span>
        </button>
    </x-slot:aksi>

    <div class="mb-3 kabar-peringatan">
        <x-ikon nama="peringatan" />
        <span>
            Serahkan kata sandi ini langsung kepada pemiliknya. Saat login pertama,
            aplikasi akan memaksa penggantian kata sandi.
        </span>
    </div>

    <div class="bungkus-tabel">
        <table class="tabel" id="tabel-sandi-sekali">
            <thead>
                <tr>
                    <th scope="col">Nama</th>
                    <th scope="col">Username</th>
                    <th scope="col">Kata sandi sementara</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($daftar as $baris)
                    <tr>
                        <td>{{ $baris['nama'] }}</td>
                        <td class="font-medium">{{ $baris['username'] }}</td>
                        <td class="font-semibold tracking-wide">{{ $baris['sandi'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-kartu>
