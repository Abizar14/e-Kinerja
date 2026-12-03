<x-layouts.app judul="Tautan pelaporan"
               keterangan="Web pelaporan pusat, provinsi, dan kota yang perlu diisi puskesmas, dikelompokkan per klaster.">
    <x-slot:aksi>
        <form method="GET" action="{{ route('tautan.index') }}" class="flex items-end gap-2" role="search">
            <div class="relative">
                <label for="cari" class="sr-only">Cari tautan</label>
                <x-ikon nama="cari" kelas="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-redup" />
                <input id="cari" name="cari" type="search" value="{{ $cari }}" placeholder="Cari, mis. TB, limbah"
                       class="isian-kecil w-56 pl-9">
            </div>
            <button type="submit" class="tombol-netral tombol-kecil">Cari</button>
        </form>
        @if ($bisaKelola)
            <a href="{{ route('tautan.create') }}" class="tombol-primer tombol-kecil">
                <x-ikon nama="tambah" kelas="h-4 w-4" />
                Tambah tautan
            </a>
        @endif
    </x-slot:aksi>

    @if ($cari)
        <p class="mb-4 text-isi teks-redup">
            Hasil pencarian "<span class="font-semibold text-teks">{{ $cari }}</span>":
            {{ collect($kelompok)->flatten()->count() }} tautan.
            <a href="{{ route('tautan.index') }}" class="font-semibold text-primer hover:underline">Tampilkan semua</a>
        </p>
    @endif

    @if ($kelompok === [])
        <x-kartu>
            <x-tanpa-data :pesan="$cari ? 'Tidak ada tautan yang cocok.' : 'Belum ada tautan pelaporan.'" />
            @if ($bisaKelola && ! $cari && $jumlah === 0)
                <p class="mt-2 text-center text-tabel teks-redup">
                    Tambahkan satu per satu, atau impor sekaligus dengan
                    <code>php artisan ekinerja:impor-tautan</code>.
                </p>
            @endif
        </x-kartu>
    @else
        <div class="space-y-4">
            @foreach ($kelompok as $judul => $daftar)
                <x-kartu :judul="$judul" :keterangan="$daftar->count().' tautan'"
                         class="tunda-{{ min($loop->iteration, 12) }}">
                    <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2 2xl:grid-cols-3">
                        @foreach ($daftar as $tautan)
                            @include('tautan.kartu', ['tautan' => $tautan, 'kelola' => $bisaKelola])
                        @endforeach
                    </ul>
                </x-kartu>
            @endforeach
        </div>
    @endif

    <p class="mt-4 flex items-start gap-2 text-tabel teks-redup">
        <x-ikon nama="perisai" kelas="mt-0.5 h-4 w-4 shrink-0" />
        Tautan dibuka di tab baru. Akun dan kata sandi tiap aplikasi tetap dipegang masing-masing PJ, tidak disimpan di e-Kinerja.
    </p>
</x-layouts.app>
