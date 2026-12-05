@php
    // Harus di baris paling atas: isi di dalam <x-slot> dikompilasi menjadi
    // closure, dan pernyataan "use" tidak sah di dalam closure.
    use App\Support\Angka;
    use App\Support\Bulan;
    use App\Support\Rekap;
@endphp

<x-layouts.app judul="Rekap SPM"
               :keterangan="'Standar Pelayanan Minimal tahun '.$tahun.'.'">
    <x-slot:aksi>
        <form method="GET" action="{{ route('rekap.spm') }}" class="flex items-end gap-2">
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
        <a href="{{ route('ekspor.unduh', ['jenis' => 'spm', 'tahun' => $tahun]) }}" class="tombol-netral tombol-kecil">
            <x-ikon nama="unduh" kelas="h-4 w-4" /> Unduh Excel
        </a>
    </x-slot:aksi>


    @if ($baris === [])
        <x-kartu>
            <x-tanpa-data pesan="Belum ada indikator berlabel SPM pada tahun ini." />
        </x-kartu>
    @else
        @php
            // Ringkasan visual: persen capaian tiap indikator terhadap target.
            $ringkas = collect($baris)->map(function ($satu) {
                $indikator = $satu['indikator'];
                $rasio = $indikator->tipe_input === 'rasio_bulanan';
                $angka = $rasio ? $satu['total'] : ($satu['persen_riil'] ?? $satu['persen_dkk']);

                return [
                    'indikator' => $indikator,
                    'angka' => $angka,
                    'status' => Rekap::status($indikator, $angka),
                ];
            });
            $hitung = $ringkas->countBy(fn ($r) => $r['status'] ?? 'belum');
        @endphp

        <div class="mb-4 grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,1fr)_20rem]">
            <x-kartu judul="Capaian terhadap target" class="anim-muncul">
                <ul class="space-y-3.5">
                    @foreach ($ringkas as $i => $r)
                        <li>
                            <div class="mb-1 flex items-baseline justify-between gap-3">
                                <p class="min-w-0 truncate text-isi">
                                    <span class="font-semibold">{{ $r['indikator']->kode }}</span>
                                    <span class="teks-redup">&middot; {{ $r['indikator']->nama }}</span>
                                </p>
                                <p class="shrink-0 whitespace-nowrap text-isi font-semibold
                                    {{ match ($r['status']) { 'tercapai' => 'text-tercapai', 'mendekati' => 'text-mendekati', 'kurang' => 'text-kurang', default => 'teks-redup' } }}">
                                    {{ $r['angka'] === null ? 'belum ada' : Angka::persen($r['angka']) }}
                                    <span class="font-normal teks-redup">/ {{ $r['indikator']->teksTarget() }}</span>
                                </p>
                            </div>
                            <x-grafik.progres :persen="$r['angka']" :status="$r['status']"
                                              :target="$r['indikator']->target" :tunda="$i + 1" />
                        </li>
                    @endforeach
                </ul>
                <p class="mt-4 text-tabel teks-redup">Garis tegak menandai target. Panjang batang dibatasi 100%.</p>
            </x-kartu>

            <x-kartu judul="Status indikator SPM" class="anim-muncul tunda-2">
                <x-grafik.donat
                    :tengah="count($baris)"
                    keterangan="indikator"
                    :bagian="[
                        ['Tercapai', $hitung['tercapai'] ?? 0, '#1E8A4C'],
                        ['Mendekati', $hitung['mendekati'] ?? 0, '#E0A526'],
                        ['Di bawah target', $hitung['kurang'] ?? 0, '#E05252'],
                        ['Belum ada angka', $hitung['belum'] ?? 0, '#CBD5D3'],
                    ]" />
            </x-kartu>
        </div>

        <x-kartu :judul="'Rekap bulanan ('.count($baris).' indikator)'" :padat="true">
            <div class="bungkus-tabel">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th scope="col">Kode</th>
                            <th scope="col">Indikator</th>
                            @foreach (Bulan::SINGKAT as $nomor => $nama)
                                <th scope="col" class="text-right">{{ $nama }}</th>
                            @endforeach
                            <th scope="col" class="text-right">Total</th>
                            <th scope="col" class="text-right">% riil</th>
                            <th scope="col" class="text-right">% DKK</th>
                            <th scope="col" class="text-right">{{ $tahun - 1 }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($baris as $satu)
                            @php
                                $indikator = $satu['indikator'];
                                $rasio = $indikator->tipe_input === 'rasio_bulanan';
                                // Sasaran riil sering kosong; Excel SPM memakai "Capaian (%) DKK".
                                $pembanding = $rasio ? $satu['total'] : ($satu['persen_riil'] ?? $satu['persen_dkk']);
                                $status = Rekap::status($indikator, $pembanding);
                            @endphp
                            <tr>
                                <td class="whitespace-nowrap font-medium">{{ $indikator->kode }}</td>
                                <td class="min-w-[14rem]">
                                    <p class="font-medium">{{ $indikator->nama }}</p>
                                    <p class="text-tabel teks-redup">
                                        Target {{ $indikator->teksTarget() }}
                                        @if ($status === 'tercapai')
                                            &middot; <span class="text-tercapai">&#10003; tercapai</span>
                                        @elseif ($status === 'mendekati')
                                            &middot; <span class="text-mendekati">! mendekati target</span>
                                        @elseif ($status === 'kurang')
                                            &middot; <span class="text-kurang">&#10005; di bawah target</span>
                                        @endif
                                    </p>
                                    <x-cara-hitung :indikator="$indikator" />
                                </td>

                                @foreach (range(1, 12) as $bulan)
                                    <td class="whitespace-nowrap text-right">
                                        @if ($satu['bulanan'][$bulan]['ada'])
                                            {{ Angka::format($satu['bulanan'][$bulan]['nilai']) }}
                                            @if ($satu['bulanan'][$bulan]['belum_verifikasi'])
                                                <span class="teks-redup" title="Belum diverifikasi Tim Mutu">*</span>
                                            @endif
                                        @else
                                            <span class="teks-redup">&ndash;</span>
                                        @endif
                                    </td>
                                @endforeach

                                <td class="whitespace-nowrap text-right font-semibold">
                                    {{ $rasio ? Angka::persen($satu['total']) : Angka::format($satu['total']) }}
                                </td>
                                <td class="whitespace-nowrap text-right">{{ Angka::persen($satu['persen_riil']) }}</td>
                                <td class="whitespace-nowrap text-right">{{ Angka::persen($satu['persen_dkk']) }}</td>
                                <td class="whitespace-nowrap text-right teks-redup">
                                    @php $lalu = $tahunLalu[$indikator->kode] ?? null; @endphp
                                    {{ $lalu === null ? '-' : ($rasio ? Angka::persen($lalu) : Angka::format($lalu)) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="kartu-isi border-t border-garis text-tabel teks-redup">
                Tanda &ndash; berarti bulan itu belum ada angkanya. Tanda * berarti angka sudah diisi PJ
                tetapi belum diverifikasi Tim Mutu (tetap ikut dihitung). Total indikator rasio dihitung
                dari jumlah pembilang dibagi jumlah penyebut, bukan rata-rata persen bulanan.
            </div>
        </x-kartu>

        <x-kartu judul="Jumlah per triwulan" :padat="true" class="mt-4">
            <div class="bungkus-tabel">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th scope="col">Kode</th>
                            <th scope="col">Indikator</th>
                            @foreach ([1, 2, 3, 4] as $tw)
                                <th scope="col" class="text-right">Triwulan {{ $tw }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($baris as $satu)
                            <tr>
                                <td class="whitespace-nowrap font-medium">{{ $satu['indikator']->kode }}</td>
                                <td>{{ $satu['indikator']->nama }}</td>
                                @foreach ([1, 2, 3, 4] as $tw)
                                    <td class="whitespace-nowrap text-right">
                                        @if (! $satu['triwulan'][$tw]['ada'])
                                            <span class="teks-redup">&ndash;</span>
                                        @elseif ($satu['triwulan'][$tw]['persen'] !== null)
                                            {{ Angka::persen($satu['triwulan'][$tw]['persen']) }}
                                        @else
                                            {{ Angka::format($satu['triwulan'][$tw]['jumlah']) }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-kartu>

        {{-- Grafik kumulatif untuk indikator kumulatif, dengan garis sasaran. --}}
        @php
            $grafik = collect($baris)->filter(
                fn ($s) => $s['indikator']->tipe_input === 'kumulatif_sasaran' && $s['bulan_terisi'] > 0
            );
        @endphp

        @if ($grafik->isNotEmpty())
            <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
                @foreach ($grafik as $satu)
                    <x-kartu :judul="$satu['indikator']->kode.' - capaian kumulatif'">
                        <x-grafik-kumulatif
                            :titik="$satu['kumulatif']"
                            :target="$satu['indikator']->sasaran_riil ?? $satu['indikator']->sasaran_dkk"
                            :label-target="$satu['indikator']->sasaran_riil !== null ? 'Sasaran riil (100%)' : 'Sasaran DKK (100%)'"
                            :judul="'Kumulatif '.$satu['indikator']->nama.' terhadap '.($satu['indikator']->sasaran_riil !== null ? 'sasaran riil' : 'sasaran DKK')" />
                    </x-kartu>
                @endforeach
            </div>
        @endif
    @endif
</x-layouts.app>
