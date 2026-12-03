@props(['judul' => null, 'keterangan' => null, 'padat' => false])

{{-- Kartu putih membulat dengan bayangan lembut; muncul pelan saat halaman dibuka. --}}
<section {{ $attributes->merge(['class' => 'kartu']) }}>
    @if ($judul)
        <header class="kartu-kepala">
            <div>
                <h2 class="judul-kartu">{{ $judul }}</h2>
                @if ($keterangan)
                    <p class="text-tabel teks-redup">{{ $keterangan }}</p>
                @endif
            </div>
            @isset($aksi)
                <div class="flex flex-wrap items-center gap-2">{{ $aksi }}</div>
            @endisset
        </header>
    @endif

    <div class="{{ $padat ? '' : 'kartu-isi' }}">
        {{ $slot }}
    </div>
</section>
