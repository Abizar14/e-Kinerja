@php
    use App\Support\Angka;
    use App\Support\Bulan;
    use App\Support\Rekap;

    $rasio = $indikator->tipe_input === 'rasio_bulanan';
    $kumulatif = $indikator->tipe_input === 'kumulatif_sasaran';
    $nilai = $capaian->nilai === null ? null : (float) $capaian->nilai;
    $status = $kumulatif ? null : Rekap::status($indikator, $nilai);
    $tanpaSasaran = $rasio && $capaian->penyebut !== null && (float) $capaian->penyebut == 0.0;
    $wajibAnalisa = $capaian->wajibAnalisa($indikator);
    $belumLengkap = $capaian->analisaBelumLengkap($indikator);
    $sasaran = (float) ($indikator->sasaran_riil ?? $indikator->sasaran_dkk);
    $sampaiBulanIni = $kumulatif ? $kumulatifLalu + (float) $capaian->pembilang : null;

    // Perubahan besar dari bulan sebelumnya patut dicek ulang.
    $sebelum = $bulanLalu->first(fn ($c) => $c->nilai !== null);
    $lonjakan = $rasio && $nilai !== null && $sebelum
        && abs($nilai - (float) $sebelum->nilai) >= 30;
    $turunKumulatif = $rasio && $indikator->sifat === 'kumulatif' && $nilai !== null && $sebelum
        && $nilai < (float) $sebelum->nilai;

    $daftarUrl = route('capaian.index', ['tahun' => $indikator->tahun, 'bulan' => $capaian->bulan, 'status' => 'menunggu']);
@endphp

<x-layouts.app :judul="'Periksa '.$indikator->kode"
               :keterangan="$indikator->nama.' · bulan '.Bulan::nama((int) $capaian->bulan).' '.$indikator->tahun">
    <x-slot:aksi>
        <a href="{{ $daftarUrl }}" class="tombol-netral">Kembali ke daftar</a>
    </x-slot:aksi>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <div class="xl:col-span-2">
            <x-kartu judul="Angka yang dikirim PJ">
                <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <dt class="text-tabel teks-redup">Target</dt>
                        <dd class="text-isi font-medium">{{ $indikator->teksTarget() }}</dd>
                    </div>
                    <div>
                        <dt class="text-tabel teks-redup">Angka bulan ini</dt>
                        <dd class="text-isi font-medium">
                            @if ($rasio)
                                {{ Angka::format($capaian->pembilang) }} / {{ Angka::format($capaian->penyebut) }}
                            @elseif ($kumulatif)
                                {{ Angka::format($capaian->pembilang, 0) }} {{ $indikator->satuan }}
                            @else
                                {{ Angka::format($capaian->nilai) }}
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-tabel teks-redup">Hasil</dt>
                        <dd class="flex flex-wrap items-center gap-2 text-isi font-medium">
                            @if ($tanpaSasaran)
                                Tidak ada sasaran bulan ini
                            @elseif ($kumulatif)
                                Sampai bulan ini {{ Angka::format($sampaiBulanIni, 0) }}
                                @if ($sasaran > 0)
                                    dari sasaran {{ Angka::format($sasaran, 0) }}
                                    ({{ Angka::persen(round($sampaiBulanIni / $sasaran * 100, 2)) }})
                                @endif
                            @elseif ($rasio)
                                {{ Angka::persen($nilai) }}
                            @else
                                {{ Angka::format($nilai) }}
                            @endif
                            <x-badge-capaian :status="$status" teks-kurang="Di bawah target" />
                        </dd>
                    </div>
                    <div>
                        <dt class="text-tabel teks-redup">Dikirim oleh</dt>
                        <dd class="text-isi">
                            {{ $capaian->pengisi?->namaTampil() ?? '-' }}
                            @if ($capaian->diisi_pada)
                                <span class="teks-redup">· {{ $capaian->diisi_pada->format('d-m-Y H:i') }}</span>
                            @endif
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-tabel teks-redup">Analisa penyebab</dt>
                        <dd class="text-isi">{{ $capaian->analisa ?: '-' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-tabel teks-redup">Rencana tindak lanjut</dt>
                        <dd class="text-isi">{{ $capaian->rtl ?: '-' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-tabel teks-redup">Berkas bukti</dt>
                        <dd class="text-isi">
                            @forelse ($bukti as $b)
                                <a href="{{ route('bukti.unduh', $b) }}" class="mr-3 inline-flex items-center gap-1 font-medium text-primer-tua underline">
                                    <x-ikon nama="unduh" kelas="h-3.5 w-3.5" />{{ $b->nama_asli }}
                                </a>
                            @empty
                                -
                            @endforelse
                        </dd>
                    </div>
                </dl>

                @if ($bulanLalu->isNotEmpty())
                    <p class="mt-4 text-tabel teks-redup">
                        Bulan sebelumnya:
                        @foreach ($bulanLalu as $lalu)
                            {{ Bulan::nama((int) $lalu->bulan) }}
                            {{ $rasio ? Angka::persen($lalu->nilai) : Angka::format($lalu->kumulatif ?? $lalu->pembilang ?? $lalu->nilai) }}@if (! $loop->last), @endif
                        @endforeach
                    </p>
                @endif
            </x-kartu>
        </div>

        <x-kartu judul="Hasil pemeriksaan">
            <ul class="space-y-2 text-isi">
                <li class="flex items-start gap-2">
                    @if ($wajibAnalisa)
                        <x-ikon nama="peringatan" kelas="h-4 w-4 shrink-0" />
                        <span>Capaian di bawah target. Analisa dan rencana tindak lanjut wajib diisi PJ.</span>
                    @else
                        <x-ikon nama="centang" kelas="h-4 w-4 shrink-0" />
                        <span>{{ $kumulatif ? 'SPM tidak dinilai per bulan.' : ($tanpaSasaran ? 'Tidak ada sasaran, tidak dinilai.' : 'Memenuhi target.') }}</span>
                    @endif
                </li>
                @if ($wajibAnalisa)
                    <li class="flex items-start gap-2 {{ $belumLengkap ? 'text-kurang' : '' }}">
                        <x-ikon :nama="$belumLengkap ? 'silang' : 'centang'" kelas="h-4 w-4 shrink-0" />
                        <span>{{ $belumLengkap ? 'Analisa atau RTL belum diisi. Angka ini belum bisa diverifikasi.' : 'Analisa dan RTL sudah diisi.' }}</span>
                    </li>
                @endif
                @if ($turunKumulatif)
                    <li class="flex items-start gap-2 text-kurang">
                        <x-ikon nama="silang" kelas="h-4 w-4 shrink-0" />
                        <span>
                            Indikator ini kumulatif, tetapi angkanya turun dari {{ Bulan::nama((int) $sebelum->bulan) }}
                            ({{ Angka::persen($sebelum->nilai) }} → {{ Angka::persen($nilai) }}). Kemungkinan PJ mengisi angka
                            satu bulan saja, bukan sejak Januari.
                        </span>
                    </li>
                @elseif ($lonjakan)
                    <li class="flex items-start gap-2">
                        <x-ikon nama="peringatan" kelas="h-4 w-4 shrink-0" />
                        <span>
                            Berbeda jauh dari {{ Bulan::nama((int) $sebelum->bulan) }}
                            ({{ Angka::persen($sebelum->nilai) }} → {{ Angka::persen($nilai) }}). Pastikan angkanya tidak salah ketik.
                        </span>
                    </li>
                @endif
            </ul>
        </x-kartu>
    </div>

    {{-- Keputusan Tim Mutu --}}
    @if ($capaian->status === 'terkirim')
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <x-kartu judul="Angka ini benar">
                @if ($belumLengkap)
                    <div class="kabar-peringatan">
                        <x-ikon nama="peringatan" />
                        <span>Belum bisa diverifikasi karena analisa atau RTL masih kosong. Kembalikan ke PJ supaya dilengkapi.</span>
                    </div>
                @else
                    <p class="mb-3 text-tabel teks-redup">
                        Setelah diverifikasi, angka ini terkunci dan PJ tidak bisa mengubahnya lagi
                        kecuali kuncinya dibuka dengan alasan.
                    </p>
                    <form method="POST" action="{{ route('capaian.verifikasi', $capaian) }}">
                        @csrf
                        <x-label untuk="catatan-verifikasi">Catatan untuk PJ (boleh kosong)</x-label>
                        <input id="catatan-verifikasi" name="catatan" type="text" maxlength="255" class="isian mt-1 w-full">
                        <button type="submit" class="tombol-primer mt-3">
                            <x-ikon nama="centang" />Ya, verifikasi dan kunci
                        </button>
                    </form>
                @endif
            </x-kartu>

            <x-kartu judul="Ada yang perlu diperbaiki">
                <p class="mb-3 text-tabel teks-redup">
                    Angka dikembalikan ke PJ dan tidak masuk rekap sebagai terverifikasi sampai PJ memperbaikinya.
                    Alasannya tampil di halaman PJ dan tercatat di Log aktivitas.
                </p>
                <form method="POST" action="{{ route('capaian.kembalikan', $capaian) }}">
                    @csrf
                    <x-label untuk="catatan-kembali">Alasan dikembalikan (wajib)</x-label>
                    <textarea id="catatan-kembali" name="catatan" rows="2" maxlength="255" required
                              class="isian mt-1 w-full"
                              placeholder="mis. Analisa belum menjelaskan penyebab, penyebut tidak sama dengan register">{{ old('catatan') }}</textarea>
                    <x-salah untuk="catatan" />
                    <button type="submit" class="tombol-bahaya mt-3">Kembalikan ke PJ</button>
                </form>
            </x-kartu>
        </div>
    @elseif ($capaian->status === 'terverifikasi')
        <x-kartu judul="Sudah terverifikasi" class="mt-4">
            <p class="text-isi">
                Diverifikasi oleh {{ $capaian->pemeriksa?->namaTampil() ?? '-' }}
                @if ($capaian->diverifikasi_pada) pada {{ $capaian->diverifikasi_pada->format('d-m-Y H:i') }} @endif.
            </p>
            <form method="POST" action="{{ route('capaian.buka-kunci', $capaian) }}" class="mt-3">
                @csrf
                <x-label untuk="catatan-buka">Alasan membuka kunci (wajib)</x-label>
                <input id="catatan-buka" name="catatan" type="text" maxlength="255" required class="isian mt-1 w-full">
                <button type="submit" class="tombol-netral mt-3">Buka kunci</button>
            </form>
        </x-kartu>
    @else
        <div class="mt-4 kabar-info">
            <x-ikon nama="info" />
            <span>
                Angka ini sudah dikembalikan ke PJ dengan alasan: <strong>{{ $capaian->catatan_verifikasi }}</strong>.
                Menunggu PJ memperbaiki dan menyimpan ulang.
            </span>
        </div>
    @endif
</x-layouts.app>
