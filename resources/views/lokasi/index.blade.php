<x-layouts.app judul="Posyandu &amp; lokasi"
               keterangan="Daftar lokasi kegiatan beserta petugas pembinanya.">
    <x-slot:aksi>
        @can('kelola-lokasi')
            <a href="{{ route('lokasi.create') }}" class="tombol-primer">Tambah lokasi</a>
        @endcan
    </x-slot:aksi>

    @if ($jumlahTanpaKelurahan > 0)
        <div class="mb-4 kabar-peringatan">
            <x-ikon nama="peringatan" />
            <span>
                {{ $jumlahTanpaKelurahan }} lokasi belum punya kelurahan.
                <a href="{{ route('lokasi.index', ['tanpa_kelurahan' => 1]) }}" class="font-medium underline">
                    Lihat daftarnya
                </a>
            </span>
        </div>
    @endif

    <x-kartu class="mb-4">
        <form method="GET" action="{{ route('lokasi.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="sm:col-span-2">
                <x-label untuk="cari">Cari nama, kelurahan, atau jenis</x-label>
                <input id="cari" name="cari" type="search" class="isian" value="{{ request('cari') }}">
            </div>

            <div>
                <x-label untuk="status">Status</x-label>
                <select id="status" name="status" class="isian">
                    <option value="">Aktif dan nonaktif</option>
                    <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="tombol-primer">Terapkan</button>
                <a href="{{ route('lokasi.index') }}" class="tombol-netral">Bersihkan</a>
            </div>

            <div class="sm:col-span-2 lg:col-span-4">
                <label class="flex items-center gap-2 text-isi">
                    <input type="checkbox" name="tanpa_kelurahan" value="1" class="kotak-centang"
                           @checked(request()->boolean('tanpa_kelurahan'))>
                    <span>Hanya yang kelurahannya belum diisi</span>
                </label>
            </div>
        </form>
    </x-kartu>

    <x-kartu :judul="'Daftar lokasi ('.$daftar->total().')'" :padat="true">
        @if ($daftar->isEmpty())
            <div class="kartu-isi">
                <x-tanpa-data pesan="Tidak ada lokasi yang cocok dengan penyaring di atas." />
            </div>
        @else
            <div class="bungkus-tabel">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th scope="col">Nama lokasi</th>
                            <th scope="col">Jenis</th>
                            <th scope="col">Kelurahan</th>
                            <th scope="col">Petugas pembina</th>
                            <th scope="col">Status</th>
                            <th scope="col"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daftar as $lokasi)
                            <tr>
                                <td class="font-medium">{{ $lokasi->nama }}</td>
                                <td>{{ $lokasi->jenis }}</td>
                                <td>
                                    @if ($lokasi->kelurahan)
                                        {{ $lokasi->kelurahan }}
                                    @else
                                        <span class="badge-aksen">Belum diisi</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($lokasi->pembina->isEmpty())
                                        <span class="badge-netral">Belum ada</span>
                                    @else
                                        {{ $lokasi->pembina->pluck('nama')->implode(', ') }}
                                    @endif
                                </td>
                                <td>
                                    @if ($lokasi->aktif)
                                        <span class="badge-tercapai"><x-ikon nama="centang" />Aktif</span>
                                    @else
                                        <span class="badge-kurang"><x-ikon nama="silang" />Nonaktif</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('lokasi.edit', $lokasi) }}"
                                       class="font-medium text-primer hover:underline">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-garis px-4 py-3">
                {{ $daftar->links() }}
            </div>
        @endif
    </x-kartu>
</x-layouts.app>
