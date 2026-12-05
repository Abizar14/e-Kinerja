{{--
    Berkas bukti satu indikator pada satu bulan. Unggah dan hapus ikut
    tombol Simpan halaman capaian (form utama memakai multipart).
--}}
@php use App\Models\BuktiCapaian; @endphp

<div class="mt-2 space-y-1">
    @foreach ($bukti as $b)
        <div class="flex flex-wrap items-center gap-x-2 text-tabel">
            <a href="{{ route('bukti.unduh', $b) }}" class="inline-flex items-center gap-1 font-medium text-primer-tua underline">
                <x-ikon nama="unduh" kelas="h-3.5 w-3.5" />{{ \Illuminate\Support\Str::limit($b->nama_asli, 40) }}
            </a>
            <span class="teks-redup">{{ $b->ukuranTeks() }}</span>
            @if ($bolehIsi)
                <label class="inline-flex items-center gap-1 teks-redup">
                    <input type="checkbox" name="{{ $nama }}[hapus_bukti][]" value="{{ $b->id }}" class="kotak-centang h-4 w-4">
                    hapus
                </label>
            @endif
        </div>
    @endforeach

    @if ($bolehIsi && $bukti->count() < BuktiCapaian::MAKS_PER_BULAN)
        <label for="{{ $id }}-bukti" class="block text-tabel font-medium">Bukti {{ $bukti->isEmpty() ? '' : 'tambahan ' }}<span class="sr-only">{{ $kode }}</span></label>
        <input id="{{ $id }}-bukti" name="{{ $nama }}[bukti][]" type="file" multiple
               accept="{{ collect(BuktiCapaian::JENIS)->map(fn ($j) => '.'.$j)->implode(',') }}"
               class="block w-full text-tabel file:mr-2 file:rounded-md file:border-0 file:bg-primer-muda file:px-2 file:py-1 file:text-tabel file:font-semibold file:text-primer-tua">
        <p class="text-tabel teks-redup">PDF, foto, atau dokumen; maks. {{ intdiv(BuktiCapaian::maksKb(), 1024) }} MB per berkas. Tersimpan saat menekan Simpan.</p>
    @endif

    @foreach (collect($errors->get('capaian.'.$indikatorId.'.bukti*'))->flatten()->unique() as $pesan)
        <p class="pesan-salah" role="alert">{{ $pesan }}</p>
    @endforeach
</div>
