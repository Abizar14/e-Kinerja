@php
    use App\Support\Angka;
    use App\Support\Bulan;
    use App\Support\Rekap;

    $namaBulan = Bulan::nama($bulan);
    $daftarUrl = route('capaian.index', ['tahun' => $tahun, 'bulan' => $bulan, 'status' => 'menunggu']);
@endphp

<x-layouts.app :judul="'Verifikasi semua angka '.$namaBulan.' '.$tahun"
               keterangan="Periksa daftar di bawah sebelum mengunci semuanya sekaligus.">
    <x-slot:aksi>
        <a href="{{ $daftarUrl }}" class="tombol-netral">Kembali ke daftar</a>
    </x-slot:aksi>

    @if ($tertahan->isNotEmpty())
        <x-kartu :judul="'Tidak ikut diverifikasi ('.$tertahan->count().')'" :padat="true" class="mb-4">
            <p class="kartu-isi text-tabel teks-redup">
                Di bawah target tetapi analisa atau RTL belum diisi. Buka <strong>Periksa</strong> lalu kembalikan ke PJ.
            </p>
            <div class="bungkus-tabel">
                <table class="tabel">
                    <thead>
                        <tr><th scope="col">Kode</th><th scope="col">Indikator</th><th scope="col">Hasil</th><th scope="col"><span class="sr-only">Aksi</span></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($tertahan as $satu)
                            <tr>
                                <td class="whitespace-nowrap font-medium">{{ $satu->indikator->kode }}</td>
                                <td>{{ $satu->indikator->nama }}</td>
                                <td class="whitespace-nowrap">{{ Angka::persen($satu->nilai) }}</td>
                                <td><a href="{{ route('capaian.periksa', $satu) }}" class="font-medium text-primer hover:underline">Periksa</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-kartu>
    @endif

    <x-kartu :judul="'Akan diverifikasi dan dikunci ('.$siap->count().')'" :padat="true">
        @if ($siap->isEmpty())
            <div class="kartu-isi">
                <x-tanpa-data :pesan="'Tidak ada angka bulan '.$namaBulan.' yang siap diverifikasi.'" />
            </div>
        @else
            <div class="bungkus-tabel">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th scope="col">Kode</th>
                            <th scope="col">Indikator</th>
                            <th scope="col">Target</th>
                            <th scope="col">Hasil</th>
                            <th scope="col">Analisa</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($siap as $satu)
                            @php
                                $ind = $satu->indikator;
                                $kumulatif = $ind->tipe_input === 'kumulatif_sasaran';
                            @endphp
                            <tr>
                                <td class="whitespace-nowrap font-medium">{{ $ind->kode }}</td>
                                <td>{{ $ind->nama }}</td>
                                <td class="whitespace-nowrap">{{ $ind->teksTarget() }}</td>
                                <td class="whitespace-nowrap">
                                    @if ($kumulatif)
                                        {{ Angka::format($satu->pembilang, 0) }} {{ $ind->satuan }}
                                    @elseif ($satu->nilai === null)
                                        <span class="teks-redup">Tidak ada sasaran</span>
                                    @else
                                        {{ $ind->tipe_input === 'rasio_bulanan' ? Angka::persen($satu->nilai) : Angka::format($satu->nilai) }}
                                        <x-badge-capaian :status="Rekap::status($ind, (float) $satu->nilai)" teks-kurang="Di bawah target" />
                                    @endif
                                </td>
                                <td class="text-tabel">{{ $satu->analisa ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <form method="POST" action="{{ route('capaian.verifikasi-bulan') }}"
                  class="kartu-isi flex flex-wrap items-center justify-between gap-3 border-t border-garis">
                @csrf
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <input type="hidden" name="bulan" value="{{ $bulan }}">
                <p class="text-tabel teks-redup">
                    Verifikasi berarti angkanya sudah benar, bukan berarti targetnya tercapai.
                    Angka yang terkunci hanya bisa diubah setelah dibuka dengan alasan.
                </p>
                <button type="submit" class="tombol-primer">
                    <x-ikon nama="centang" />Ya, verifikasi {{ $siap->count() }} angka
                </button>
            </form>
        @endif
    </x-kartu>
</x-layouts.app>
