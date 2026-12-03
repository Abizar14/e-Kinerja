{{-- Satu tautan pelaporan; dibuka di tab baru. $kelola: tampilkan tombol ubah. --}}
<li class="group relative flex items-start gap-3 rounded-xl border border-garis/80 bg-white p-3 transition
           hover:-translate-y-0.5 hover:border-primer/40 hover:shadow-angkat {{ $tautan->aktif ? '' : 'opacity-60' }}">
    <span class="chip-ikon h-9 w-9 bg-primer-muda text-primer">
        <x-ikon nama="dunia" kelas="h-[18px] w-[18px]" />
    </span>

    <div class="min-w-0 flex-1">
        <a href="{{ $tautan->url }}" target="_blank" rel="noopener noreferrer"
           class="flex items-center gap-1.5 font-semibold text-teks after:absolute after:inset-0 after:content-[''] group-hover:text-primer-tua">
            <span class="truncate">{{ $tautan->nama }}</span>
            <x-ikon nama="keluar" kelas="h-3.5 w-3.5 shrink-0 text-redup group-hover:text-primer" />
            <span class="sr-only">(buka di tab baru)</span>
        </a>
        <p class="truncate text-tabel teks-redup">{{ $tautan->domain() }}</p>

        @if ($tautan->bagian || $tautan->namaTingkat() || ! $tautan->aktif)
            <div class="mt-1.5 flex flex-wrap gap-1">
                @if ($tautan->bagian)
                    <span class="badge border-primer/20 bg-primer-muda text-primer-tua">{{ $tautan->bagian }}</span>
                @endif
                @if ($tautan->namaTingkat())
                    <span class="badge-netral">{{ $tautan->namaTingkat() }}</span>
                @endif
                @if (! $tautan->aktif)
                    <span class="badge-netral">Disembunyikan</span>
                @endif
            </div>
        @endif

        @if ($tautan->keterangan)
            <p class="mt-1.5 text-tabel teks-redup">{{ $tautan->keterangan }}</p>
        @endif
    </div>

    @if ($kelola ?? false)
        {{-- relative z-10 agar bisa diklik di atas tautan yang menutupi kartu. --}}
        <a href="{{ route('tautan.edit', $tautan) }}"
           class="relative z-10 rounded-lg p-1.5 text-redup hover:bg-primer-muda hover:text-primer-tua"
           aria-label="Ubah {{ $tautan->nama }}">
            <x-ikon nama="ubah" kelas="h-4 w-4" />
        </a>
    @endif
</li>
