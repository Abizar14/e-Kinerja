{{--
    Kop surat dari Pengaturan, dipakai undangan dan daftar hadir.
    Bentuknya mengikuti kop dinas: logo di kiri, judul di tengah, alamat
    di bawahnya, lalu garis tebal dan tipis.
--}}
<header>
    <div class="flex items-center gap-3">
        @if ($kop['logo'])
            <img src="{{ route('kop.logo') }}" alt="Logo" class="h-24 w-auto max-w-[7.5rem] shrink-0 object-contain">
        @endif
        <div class="min-w-0 flex-1 text-center">
            @foreach ($kop['judul'] as $i => $baris)
                <p class="{{ $i === 0 ? 'text-lg font-bold' : 'text-[22px]' }} uppercase leading-tight">{{ $baris }}</p>
            @endforeach
            @foreach ($kop['alamat'] as $baris)
                {{-- Baris berisi situs web atau surel dicetak lebih kecil, seperti kop dinas. --}}
                <p class="{{ preg_match('~https?://|@~u', $baris) ? 'text-[12.5px]' : 'text-[15px]' }} leading-snug">
                    @foreach (preg_split('~(https?://\S+)~u', $baris, -1, PREG_SPLIT_DELIM_CAPTURE) as $j => $potong)
                        @if ($j % 2 === 1)
                            <span class="text-[#1d4ed8] underline">{{ $potong }}</span>
                        @else
                            {{ $potong }}
                        @endif
                    @endforeach
                </p>
            @endforeach
        </div>
    </div>
    <div class="mt-2 h-[3px] bg-current"></div>
    <div class="mt-[2px] h-px bg-current"></div>
</header>
