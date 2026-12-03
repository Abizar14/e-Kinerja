<x-layouts.app judul="Rekap indikator mutu"
               :keterangan="'Indikator mutu tahun '.$tahun.', dikelompokkan per klaster.'">
    <x-slot:aksi>
        <form method="GET" action="{{ route('rekap.mutu') }}" class="flex items-end gap-2">
            <div>
                <x-label untuk="tahun">Tahun</x-label>
                <select id="tahun" name="tahun" class="isian-kecil">
                    @foreach (($daftarTahun === [] ? [$tahun] : $daftarTahun) as $satu)
                        <option value="{{ $satu }}" @selected((int) $satu === $tahun)>{{ $satu }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="tombol-netral tombol-kecil">Tampilkan</button>
        </form>
    </x-slot:aksi>

    @if ($kelompok === [])
        <x-kartu>
            <x-tanpa-data pesan="Belum ada indikator berlabel MUTU pada tahun ini." />
        </x-kartu>
    @else
        <div class="mb-4 kabar-info">
            <x-ikon nama="info" />
            <span>
                Total semester dan setahun dihitung dari jumlah pembilang dibagi jumlah penyebut.
                Indikator bersifat kumulatif (mis. imunisasi) memakai capaian bulan terakhir.
                Bulan hasil impor Excel hanya berisi persen, jadi periode yang memuatnya dihitung
                rata-rata persen seperti di Excel dan diberi keterangan "ada data impor Excel".
                Angka bulanan berwarna hijau, kuning, atau merah mengikuti target; tanda &ndash;
                berarti belum diisi, &ldquo;TS&rdquo; berarti tidak ada sasaran bulan itu, dan tanda *
                berarti angka sudah diisi PJ tetapi belum diverifikasi Tim Mutu (tetap ikut dihitung).
            </span>
        </div>

        @foreach ($kelompok as $judul => $daftar)
            <x-kartu :judul="$judul.' ('.count($daftar).' indikator)'" :padat="true" class="mb-4">
                <div class="bungkus-tabel">
                    <table class="tabel">
                        <thead>
                            <tr>
                                <th scope="col" class="sticky left-0 bg-kartu">Kode</th>
                                <th scope="col">Indikator</th>
                                <th scope="col">Target</th>
                                @foreach (\App\Support\Bulan::SINGKAT as $namaBulan)
                                    <th scope="col" class="text-right">{{ $namaBulan }}</th>
                                @endforeach
                                <th scope="col" class="text-right">Semester 1</th>
                                <th scope="col" class="text-right">Semester 2</th>
                                <th scope="col" class="text-right">Setahun</th>
                                <th scope="col">Analisa terakhir</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($daftar as $satu)
                                @include('rekap.baris-mutu', ['satu' => $satu])
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-kartu>
        @endforeach
    @endif
</x-layouts.app>
