{{-- Keterangan di layar (tidak ikut tercetak) untuk draf surat minilokakarya. --}}
<div class="mb-4 space-y-2 print:hidden">
    <div class="banner">
        <p>
            Ini <span class="font-semibold">draf</span>. Surat resmi tetap dibuat di aplikasi persuratan:
            nomor surat dari sana, lalu ditandatangani elektronik (TTE). Teks di bawah bisa disalin, atau
            dicetak/disimpan sebagai PDF lewat tombol <span class="font-semibold">Cetak</span>.
        </p>
        <p class="mt-1">
            Tanggal, jam, tempat, nomor surat, dan agenda diisi di
            <a href="{{ route('minilokakarya.index', ['tahun' => $tahun, 'bulan' => $bulan]) }}#catatan" class="font-semibold underline">Catatan rapat</a>.
            @if ($kop['instansi'] === [] || $kop['kepala_nama'] === '')
                Kop surat dan nama Kepala Puskesmas belum lengkap; @can('kelola-pengaturan')
                    isi di <a href="{{ route('pengaturan.edit') }}" class="font-semibold underline">Pengaturan</a>.
                @else
                    minta Admin mengisinya di Pengaturan.
                @endcan
            @endif
        </p>
    </div>
</div>
