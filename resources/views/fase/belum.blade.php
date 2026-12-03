<x-layouts.app :judul="$modul['judul']" :keterangan="$modul['ringkas']">
    <div class="max-w-2xl space-y-4">
        <x-kartu>
            <div class="flex items-start gap-3">
                <span class="badge-aksen">Fase {{ $modul['fase'] }}</span>
                <div>
                    <h2 class="judul-kartu">Dibangun di Fase {{ $modul['fase'] }}</h2>
                    <p class="mt-1 text-isi teks-redup">
                        Halaman ini belum aktif. Fase 0 dan Fase 1 (indikator mutu dan SPM) sudah selesai; modul ini menyusul.
                    </p>
                </div>
            </div>

            <div class="mt-4 border-t border-garis pt-4">
                <p class="text-isi font-medium">Yang akan ada di halaman ini:</p>
                <ul class="mt-2 list-inside list-disc space-y-1 text-isi teks-redup">
                    @foreach ($modul['rincian'] as $butir)
                        <li>{{ $butir }}</li>
                    @endforeach
                </ul>
            </div>
        </x-kartu>

        <a href="{{ route('beranda') }}" class="tombol-netral">Kembali ke Beranda</a>
    </div>
</x-layouts.app>
