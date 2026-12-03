<x-layouts.app judul="Data perlu dicek"
               keterangan="Nama yang belum dikenali serta indikator yang belum lengkap.">

    <div class="space-y-4">
        {{-- Nama belum cocok --}}
        <x-kartu :judul="'Nama belum dicocokkan ('.$belumCocok->count().')'"
                 keterangan="Nama ini muncul di data lama tetapi belum dikenali sebagai pegawai mana pun.">
            @if ($belumCocok->isEmpty())
                <x-tanpa-data pesan="Semua nama sudah dicocokkan." />
            @else
                <div class="space-y-3">
                    @foreach ($belumCocok as $nama)
                        <div class="rounded-lg border border-garis p-3">
                            <p class="text-isi font-medium">{{ $nama->alias }}</p>
                            @if ($nama->keterangan)
                                <p class="text-tabel teks-redup">{{ $nama->keterangan }}</p>
                            @endif
                            @if ($nama->sumber)
                                <p class="text-tabel teks-redup">Sumber: {{ $nama->sumber }}</p>
                            @endif

                            @if ($bisaUbah)
                                <div class="mt-2 flex flex-wrap items-end gap-2">
                                    <form method="POST" action="{{ route('cekdata.cocokkan', $nama) }}"
                                          class="flex flex-wrap items-end gap-2">
                                        @csrf
                                        <div class="min-w-[220px]">
                                            <label class="sr-only" for="pegawai-{{ $nama->id }}">
                                                Pegawai untuk {{ $nama->alias }}
                                            </label>
                                            <select id="pegawai-{{ $nama->id }}" name="pegawai_id"
                                                    class="isian-kecil" required>
                                                <option value="">Pilih pegawai</option>
                                                @foreach ($pegawaiAktif as $pegawai)
                                                    <option value="{{ $pegawai->id }}">{{ $pegawai->nama }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <button type="submit" class="tombol-primer tombol-kecil">Cocokkan</button>
                                    </form>

                                    <form method="POST" action="{{ route('cekdata.bukan-pegawai', $nama) }}">
                                        @csrf
                                        <button type="submit" class="tombol-netral tombol-kecil">Bukan pegawai</button>
                                    </form>
                                </div>
                                <p class="bantuan">
                                    Mencocokkan akan menambahkan nama ini sebagai alias pegawai tersebut.
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </x-kartu>

        {{-- Indikator tanpa PJ --}}
        <x-kartu :judul="'Indikator tanpa PJ tahun '.$tahun.' ('.$indikatorTanpaPj->count().')'" :padat="true">
            @if ($indikatorTanpaPj->isEmpty())
                <div class="kartu-isi">
                    <x-tanpa-data pesan="Semua indikator sudah punya penanggung jawab." />
                </div>
            @else
                <div class="bungkus-tabel">
                    <table class="tabel">
                        <thead>
                            <tr>
                                <th scope="col">Kode</th>
                                <th scope="col">Nama indikator</th>
                                <th scope="col">Kelompok</th>
                                <th scope="col"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($indikatorTanpaPj as $indikator)
                                <tr>
                                    <td class="whitespace-nowrap font-medium">{{ $indikator->kode }}</td>
                                    <td>{{ $indikator->nama }}</td>
                                    <td>{{ $indikator->kelompok?->kode ?: '-' }}</td>
                                    <td>
                                        <a href="{{ route('indikator.edit', $indikator) }}"
                                           class="font-medium text-primer hover:underline">Isi PJ</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-kartu>

        {{-- Indikator tanpa target --}}
        <x-kartu :judul="'Indikator tanpa target tahun '.$tahun.' ('.$indikatorTanpaTarget->count().')'" :padat="true">
            @if ($indikatorTanpaTarget->isEmpty())
                <div class="kartu-isi">
                    <x-tanpa-data pesan="Semua indikator sudah punya target." />
                </div>
            @else
                <div class="bungkus-tabel">
                    <table class="tabel">
                        <thead>
                            <tr>
                                <th scope="col">Kode</th>
                                <th scope="col">Nama indikator</th>
                                <th scope="col">Tipe input</th>
                                <th scope="col"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($indikatorTanpaTarget as $indikator)
                                <tr>
                                    <td class="whitespace-nowrap font-medium">{{ $indikator->kode }}</td>
                                    <td>{{ $indikator->nama }}</td>
                                    <td>{{ $indikator->tipeNama() }}</td>
                                    <td>
                                        <a href="{{ route('indikator.edit', $indikator) }}"
                                           class="font-medium text-primer hover:underline">Isi target</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-kartu>

        {{-- Capaian persen di luar 0-100% --}}
        <x-kartu :judul="'Capaian di atas 100% tahun '.$tahun.' ('.$capaianJanggal->count().')'" :padat="true">
            @if ($capaianJanggal->isEmpty())
                <div class="kartu-isi">
                    <x-tanpa-data pesan="Tidak ada capaian persen yang melebihi 100%." />
                </div>
            @else
                <div class="kartu-isi border-b border-garis text-tabel teks-redup">
                    Biasanya salah ketik di Excel (mis. 1,5 yang maksudnya 15%). Minta PJ memeriksa
                    lalu mengisi ulang pembilang dan penyebutnya di halaman input capaian.
                </div>
                <div class="bungkus-tabel">
                    <table class="tabel">
                        <thead>
                            <tr>
                                <th scope="col">Kode</th>
                                <th scope="col">Nama indikator</th>
                                <th scope="col">Bulan</th>
                                <th scope="col" class="text-right">Capaian</th>
                                <th scope="col"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($capaianJanggal as $baris)
                                <tr>
                                    <td class="whitespace-nowrap font-medium">{{ $baris->indikator->kode }}</td>
                                    <td>{{ $baris->indikator->nama }}</td>
                                    <td class="whitespace-nowrap">{{ $baris->namaBulan() }}</td>
                                    <td class="whitespace-nowrap text-right"><span class="text-kurang">{{ \App\Support\Angka::persen($baris->nilai) }}</span></td>
                                    <td>
                                        <a href="{{ route('capaian.index', ['tahun' => $tahun, 'bulan' => $baris->bulan]) }}"
                                           class="font-medium text-primer hover:underline">Periksa</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-kartu>

        {{-- Riwayat --}}
        <x-kartu judul="Riwayat yang sudah diselesaikan" :padat="true">
            @if ($sudahSelesai->isEmpty())
                <div class="kartu-isi">
                    <x-tanpa-data pesan="Belum ada nama yang diselesaikan." />
                </div>
            @else
                <div class="bungkus-tabel">
                    <table class="tabel">
                        <thead>
                            <tr>
                                <th scope="col">Nama di data lama</th>
                                <th scope="col">Hasil</th>
                                <th scope="col">Diselesaikan oleh</th>
                                <th scope="col">Tanggal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sudahSelesai as $nama)
                                <tr>
                                    <td class="font-medium">{{ $nama->alias }}</td>
                                    <td>
                                        @if ($nama->pegawai)
                                            {{ $nama->pegawai->nama }}
                                        @else
                                            <span class="badge-netral">Bukan pegawai</span>
                                        @endif
                                    </td>
                                    <td>{{ $nama->penyelesai?->username ?? '-' }}</td>
                                    <td>{{ $nama->diselesaikan_pada?->format('d-m-Y H:i') ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-kartu>
    </div>
</x-layouts.app>
