<x-layouts.app judul="Beranda" :keterangan="'Ringkasan data master tahun '.$tahun.'.'">

    {{-- Tugas sesuai peran akun yang sedang masuk. --}}
    <x-kartu :judul="'Tugas Anda sebagai '.auth()->user()->peranTampil()" class="mb-4">
        <ul class="space-y-3">
            @foreach ($tugas as $satu)
                <li class="flex flex-wrap items-center justify-between gap-2 border-b border-garis pb-3 last:border-0 last:pb-0">
                    <p class="min-w-0 text-isi">
                        @if ($satu['jumlah'] !== null)
                            <span class="font-semibold {{ $satu['penting'] ? 'text-kurang' : '' }}">{{ \App\Support\Angka::format($satu['jumlah'], 0) }}</span>
                        @endif
                        {{ $satu['teks'] }}
                    </p>
                    <a href="{{ $satu['tautan'] }}"
                       class="{{ $satu['penting'] ? 'tombol-primer' : 'tombol-netral' }} tombol-kecil shrink-0">{{ $satu['tombol'] }}</a>
                </li>
            @endforeach
        </ul>

        <div class="mt-3 border-t border-garis pt-3 text-tabel teks-redup">
            @foreach ($hak as $nama => $keterangan)
                <p><span class="font-medium">{{ $nama }}:</span> {{ $keterangan }}</p>
            @endforeach
        </div>
    </x-kartu>

    {{-- Kartu ringkas --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-kartu>
            <p class="text-tabel teks-redup">Indikator SPM</p>
            <p class="mt-1 text-[28px] font-semibold leading-9">{{ \App\Support\Angka::format($jumlahSpm, 0) }}</p>
            <p class="mt-1 text-tabel teks-redup">
                {{ \App\Support\Angka::format($jumlahSpmPkp, 0) }} di antaranya juga dihitung sebagai PKP
            </p>
        </x-kartu>

        <x-kartu>
            <p class="text-tabel teks-redup">Indikator mutu</p>
            <p class="mt-1 text-[28px] font-semibold leading-9">{{ \App\Support\Angka::format($jumlahMutu, 0) }}</p>
            <p class="mt-1 text-tabel teks-redup">Kelompok K1&ndash;K5, PPI, KP, dan K3L</p>
        </x-kartu>

        <x-kartu>
            <p class="text-tabel teks-redup">Status penetapan</p>
            <div class="mt-2 space-y-1">
                <p class="flex items-center justify-between gap-2">
                    <span class="badge-tercapai"><x-ikon nama="centang" />Ditetapkan</span>
                    <span class="text-isi font-semibold">{{ \App\Support\Angka::format($statusIndikator['ditetapkan'], 0) }}</span>
                </p>
                <p class="flex items-center justify-between gap-2">
                    <span class="badge-aksen"><x-ikon nama="keluar" />Diusulkan</span>
                    <span class="text-isi font-semibold">{{ \App\Support\Angka::format($statusIndikator['diusulkan'], 0) }}</span>
                </p>
                <p class="flex items-center justify-between gap-2">
                    <span class="badge-netral"><x-ikon nama="ubah" />Draf</span>
                    <span class="text-isi font-semibold">{{ \App\Support\Angka::format($statusIndikator['draf'], 0) }}</span>
                </p>
            </div>
        </x-kartu>

        <x-kartu>
            <p class="text-tabel teks-redup">Pegawai aktif</p>
            <p class="mt-1 text-[28px] font-semibold leading-9">{{ \App\Support\Angka::format($pegawaiAktif, 0) }}</p>
            <p class="mt-1 text-tabel teks-redup">
                {{ \App\Support\Angka::format($pegawaiBerakun, 0) }} sudah punya akun,
                {{ \App\Support\Angka::format($pegawaiAktif - $pegawaiBerakun, 0) }} belum
            </p>
        </x-kartu>
    </div>

    {{-- Kesiapan data master --}}
    <div class="mt-4 grid gap-4 xl:grid-cols-3">
        <div class="xl:col-span-2">
            <x-kartu judul="Kesiapan data master"
                     keterangan="Daftar hal yang perlu dilengkapi sebelum Fase 1 dimulai." :padat="true">
                <div class="bungkus-tabel">
                    <table class="tabel">
                        <thead>
                            <tr>
                                <th scope="col">Hal yang diperiksa</th>
                                <th scope="col">Jumlah</th>
                                <th scope="col">Status</th>
                                <th scope="col"><span class="sr-only">Tautan</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($kesiapan as $baris)
                                <tr>
                                    <td>
                                        <p class="font-medium">{{ $baris['judul'] }}</p>
                                        <p class="teks-redup">{{ $baris['penjelasan'] }}</p>
                                    </td>
                                    <td class="font-semibold">{{ \App\Support\Angka::format($baris['jumlah'], 0) }}</td>
                                    <td>
                                        @if ($baris['beres'])
                                            <span class="badge-tercapai"><x-ikon nama="centang" />Beres</span>
                                        @else
                                            <span class="badge-aksen"><x-ikon nama="peringatan" />Perlu dilengkapi</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{-- Tautan hanya muncul bila peran pengguna memang boleh membukanya. --}}
                                        @if ($baris['bisaBuka'])
                                            <a href="{{ $baris['tautan'] }}" class="font-medium text-primer hover:underline">Lihat</a>
                                        @else
                                            <span class="text-redup">Diurus Admin</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-kartu>
        </div>

        {{-- Aktivitas terakhir --}}
        <x-kartu judul="8 aktivitas terakhir">
            @if ($aktivitas->isEmpty())
                <x-tanpa-data pesan="Belum ada aktivitas tercatat." />
            @else
                <ol class="space-y-3">
                    @foreach ($aktivitas as $log)
                        <li class="border-b border-garis pb-3 last:border-0 last:pb-0">
                            <p class="text-isi">
                                <span class="font-medium">{{ $log->aksi }}</span>
                                <span class="teks-redup">pada {{ $log->objek }}</span>
                            </p>
                            <p class="text-tabel teks-redup">
                                {{ $log->user?->username ?? 'sistem' }} &middot;
                                {{ $log->created_at?->format('d-m-Y H:i') }}
                            </p>
                        </li>
                    @endforeach
                </ol>

                @can('lihat-log')
                    <a href="{{ route('log.index') }}" class="mt-3 inline-block font-medium text-primer hover:underline">
                        Lihat semua log
                    </a>
                @endcan
            @endif
        </x-kartu>
    </div>
</x-layouts.app>
