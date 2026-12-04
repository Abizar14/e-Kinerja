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
        <a href="{{ route('ekspor.unduh', ['jenis' => 'mutu', 'tahun' => $tahun]) }}" class="tombol-netral tombol-kecil">
            <x-ikon nama="unduh" kelas="h-4 w-4" /> Unduh Excel
        </a>
    </x-slot:aksi>

    @if ($kelompok === [])
        <x-kartu>
            <x-tanpa-data pesan="Belum ada indikator berlabel MUTU pada tahun ini." />
        </x-kartu>
    @else
        @php
            // Ringkasan: status setahun tiap indikator dan persen tercapai per kelompok.
            $semua = collect($kelompok)->flatten(1);
            $statusOf = fn ($satu) => \App\Support\Rekap::status($satu['indikator'], $satu['total']) ?? 'belum';
            $hitung = $semua->countBy($statusOf);
            $perKelompok = collect($kelompok)->map(function ($daftar) use ($statusOf) {
                $st = collect($daftar)->map($statusOf);
                $dinilai = $st->reject(fn ($s) => $s === 'belum')->count();

                return [
                    'jumlah' => count($daftar),
                    'dinilai' => $dinilai,
                    'tercapai' => $st->filter(fn ($s) => $s === 'tercapai')->count(),
                    'persen' => $dinilai > 0 ? $st->filter(fn ($s) => $s === 'tercapai')->count() / $dinilai * 100 : null,
                ];
            });
        @endphp

        <div class="mb-4 grid grid-cols-1 gap-4 xl:grid-cols-[22rem_minmax(0,1fr)]">
            <x-kartu judul="Status setahun" class="anim-muncul">
                <x-grafik.donat
                    :tengah="$semua->count()"
                    keterangan="indikator"
                    :bagian="[
                        ['Tercapai', $hitung['tercapai'] ?? 0, '#1E8A4C'],
                        ['Mendekati', $hitung['mendekati'] ?? 0, '#E0A526'],
                        ['Di bawah target', $hitung['kurang'] ?? 0, '#E05252'],
                        ['Belum ada angka', $hitung['belum'] ?? 0, '#CBD5D3'],
                    ]" />
            </x-kartu>

            <x-kartu judul="Persentase indikator tercapai per kelompok" class="anim-muncul tunda-2">
                <ul class="space-y-3.5">
                    @foreach ($perKelompok as $judul => $r)
                        <li>
                            <div class="mb-1 flex items-baseline justify-between gap-3">
                                <p class="min-w-0 truncate text-isi font-medium">{{ $judul }}</p>
                                <p class="shrink-0 whitespace-nowrap text-isi">
                                    <span class="font-semibold">{{ $r['persen'] === null ? '-' : \App\Support\Angka::format(round($r['persen']), 0).'%' }}</span>
                                    <span class="teks-redup">({{ $r['tercapai'] }} dari {{ $r['dinilai'] }} dinilai)</span>
                                </p>
                            </div>
                            <x-grafik.progres :persen="$r['persen']" :tunda="$loop->iteration" />
                        </li>
                    @endforeach
                </ul>
            </x-kartu>
        </div>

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
