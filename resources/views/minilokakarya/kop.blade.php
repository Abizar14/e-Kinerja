{{-- Kop surat dari Pengaturan, dipakai undangan dan daftar hadir. --}}
<header class="border-b-4 border-double border-current pb-2 text-center">
    @foreach ($kop['instansi'] as $i => $baris)
        <p class="{{ $i === 0 ? 'text-lg font-bold' : 'text-lg' }} uppercase leading-tight">{{ $baris }}</p>
    @endforeach
    <p class="text-xl uppercase leading-tight">{{ $kop['puskesmas'] }}</p>
    @foreach ($kop['alamat'] as $baris)
        <p class="text-sm leading-snug">{{ $baris }}</p>
    @endforeach
</header>
