<x-layouts.app :judul="$bisaIsi ? 'Input capaian bulanan' : 'Capaian bulanan'"
               :keterangan="'Angka capaian bulan '.\App\Support\Bulan::nama($bulan).' '.$tahun.'.'">
    <x-slot:aksi>
        <form method="GET" action="{{ route('capaian.index') }}" class="flex flex-wrap items-end gap-2">
            <div>
                <x-label untuk="tahun">Tahun</x-label>
                <select id="tahun" name="tahun" class="isian-kecil">
                    @foreach (($daftarTahun === [] ? [$tahun] : $daftarTahun) as $satu)
                        <option value="{{ $satu }}" @selected((int) $satu === $tahun)>{{ $satu }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-label untuk="bulan">Bulan</x-label>
                <select id="bulan" name="bulan" class="isian-kecil">
                    @foreach (\App\Support\Bulan::NAMA as $nomor => $nama)
                        <option value="{{ $nomor }}" @selected($nomor === $bulan)>{{ $nama }}</option>
                    @endforeach
                </select>
            </div>
            @if ($pembantu)
                <div>
                    <x-label untuk="status">Status</x-label>
                    <select id="status" name="status" class="isian-kecil">
                        <option value="">Semua</option>
                        <option value="menunggu" @selected($saringStatus === 'menunggu')>Menunggu verifikasi</option>
                        <option value="belum" @selected($saringStatus === 'belum')>Belum diisi</option>
                        <option value="terverifikasi" @selected($saringStatus === 'terverifikasi')>Terverifikasi</option>
                    </select>
                </div>
            @endif
            <div>
                <x-label untuk="label">Jenis</x-label>
                <select id="label" name="label" class="isian-kecil">
                    <option value="">Semua</option>
                    @foreach (\App\Models\Indikator::LABEL as $kode => $nama)
                        <option value="{{ $kode }}" @selected($label === $kode)>{{ $nama }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="tombol-netral tombol-kecil">Tampilkan</button>
        </form>
    </x-slot:aksi>

    @unless ($bisaIsi)
        <div class="mb-4 kabar-info">
            <x-ikon nama="info" />
            <span>
                Akun Anda hanya untuk melihat. Angka diisi oleh PJ masing-masing indikator
                dan diverifikasi Tim Mutu.
            </span>
        </div>
    @endunless

    {{-- Keterangan batas waktu: jelas, bukan sekadar warna. --}}
    @if ($bisaIsi && $belumBerjalan)
        <div class="mb-4 kabar-peringatan">
            <x-ikon nama="peringatan" />
            <span>
                Bulan {{ \App\Support\Bulan::nama($bulan) }} {{ $tahun }} belum berjalan, jadi angkanya belum bisa diisi.
                Pilih bulan lain di kanan atas lalu tekan <strong>Tampilkan</strong>.
            </span>
        </div>
    @elseif ($bisaIsi && $bulanBerjalan)
        <div class="mb-4 kabar-peringatan">
            <x-ikon nama="peringatan" />
            <span>
                Ini bulan {{ \App\Support\Bulan::nama($bulan) }} yang <strong>masih berjalan</strong>. Angka bulan ini
                biasanya baru diisi setelah bulannya selesai. Untuk mengisi bulan
                {{ \App\Support\Bulan::nama(\App\Policies\CapaianPolicy::bulanLapor($tahun)) }}, pilih bulannya di kanan atas lalu tekan <strong>Tampilkan</strong>.
                {{ $keteranganBatas }}.
            </span>
        </div>
    @elseif ($bisaIsi && $masihDalamBatas)
        <div class="mb-4 kabar-info">
            <x-ikon nama="info" />
            <span>{{ $keteranganBatas }}. Angka masih dapat diubah sampai tanggal tersebut.</span>
        </div>
    @elseif ($bisaIsi)
        <div class="mb-4 kabar-peringatan">
            <x-ikon nama="peringatan" />
            <span>
                {{ $keteranganBatas }} &mdash; batas pengisian sudah lewat.
                @if ($pembantu)
                    Anda dapat tetap mengisi karena berperan sebagai Admin atau Tim Mutu.
                @else
                    Hubungi Admin atau Tim Mutu bila masih ada angka yang perlu diperbaiki.
                @endif
            </span>
        </div>
    @endif

    <x-kartu :judul="($bisaIsi ? 'Isian bulan ' : 'Capaian bulan ').\App\Support\Bulan::nama($bulan).' '.$tahun.' ('.$daftar->count().' indikator)'" :padat="true">
        @if ($daftar->isEmpty())
            <div class="kartu-isi">
                @if ($saringStatus)
                    <x-tanpa-data pesan="Tidak ada indikator dengan status ini pada bulan yang dipilih." />
                @else
                    <x-tanpa-data pesan="Tidak ada indikator yang menjadi tanggung jawab Anda pada tahun ini. Indikator baru muncul setelah ditetapkan Kepala Puskesmas dan PJ-nya diisi." />
                @endif
            </div>
        @else
            <form method="POST" action="{{ route('capaian.simpan') }}">
                @csrf
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <input type="hidden" name="bulan" value="{{ $bulan }}">

                <div class="bungkus-tabel">
                    <table class="tabel">
                        <thead>
                            <tr>
                                <th scope="col">Kode</th>
                                <th scope="col">Indikator</th>
                                <th scope="col">Target</th>
                                <th scope="col">Angka bulan ini</th>
                                <th scope="col">Hasil</th>
                                <th scope="col">Analisa dan rencana tindak lanjut</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($daftar as $indikator)
                                @php
                                    $baris = $capaian->get($indikator->id);
                                    $terkunci = $baris && ! $baris->bolehDiubahPj();
                                    $bolehIsi = $bisaIsi && ! $terkunci && ! $belumBerjalan && ($masihDalamBatas || $pembantu);
                                    $kumulatifLalu = (float) ($sebelumnya[$indikator->id] ?? 0);
                                @endphp
                                @include('capaian.baris', [
                                    'indikator' => $indikator,
                                    'baris' => $baris,
                                    'bolehIsi' => $bolehIsi,
                                    'terkunci' => $terkunci,
                                    'kumulatifLalu' => $kumulatifLalu,
                                ])
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($bisaIsi && ! $belumBerjalan)
                    <div class="kartu-isi flex flex-wrap items-center justify-between gap-3 border-t border-garis">
                        <p class="text-tabel teks-redup">
                            Semua baris disimpan sekaligus. Angka boleh ditulis gaya Indonesia, mis. <strong>1.250</strong>.
                            Salah isi bulan? Kosongkan kolom angkanya lalu simpan, angka itu akan dihapus.
                        </p>
                        <button type="submit" class="tombol-primer">Simpan capaian {{ \App\Support\Bulan::nama($bulan) }}</button>
                    </div>
                @endif
            </form>
        @endif
    </x-kartu>

    @if ($bisaVerifikasi)
        {{-- Form verifikasi dan buka kunci per baris; tombolnya ada di tabel. --}}
        @foreach ($capaian as $satu)
            <form id="verifikasi-{{ $satu->id }}" method="POST" action="{{ route('capaian.verifikasi', $satu) }}" class="hidden">@csrf</form>
            <form id="buka-{{ $satu->id }}" method="POST" action="{{ route('capaian.buka-kunci', $satu) }}" class="hidden">@csrf</form>
        @endforeach

        <x-kartu judul="Verifikasi Tim Mutu" class="mt-4">
            <p class="mb-3 text-tabel teks-redup">
                Periksa angka dan analisa tiap indikator, lalu tekan <strong>Verifikasi</strong> di kolom Status.
                Angka yang sudah diverifikasi terkunci dan tidak bisa diubah PJ. Untuk membukanya lagi,
                klik <strong>Buka kunci</strong> dan tulis alasannya; alasan itu tercatat di Log aktivitas.
            </p>
            @if ($jumlahMenunggu > 0)
                <form method="POST" action="{{ route('capaian.verifikasi-bulan') }}">
                    @csrf
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                    <input type="hidden" name="bulan" value="{{ $bulan }}">
                    <button type="submit" class="tombol-netral">
                        Verifikasi semua yang menunggu ({{ $jumlahMenunggu }}) bulan {{ \App\Support\Bulan::nama($bulan) }}
                    </button>
                </form>
            @else
                <p class="text-isi">Tidak ada angka bulan {{ \App\Support\Bulan::nama($bulan) }} yang menunggu verifikasi.</p>
            @endif
        </x-kartu>
    @endif
</x-layouts.app>
