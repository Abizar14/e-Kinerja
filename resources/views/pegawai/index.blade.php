<x-layouts.app judul="Pegawai &amp; akun"
               keterangan="Cari berdasarkan nama, NIP, atau alias nama dari data lama.">
    <x-slot:aksi>
        @can('kelola-pegawai')
            <a href="{{ route('pegawai.create') }}" class="tombol-primer">Tambah pegawai</a>
        @endcan
        @can('kelola-akun')
            @if ($jumlahTanpaAkun > 0)
                <a href="{{ route('pegawai.akun-massal') }}" class="tombol-netral">
                    Buat akun untuk {{ $jumlahTanpaAkun }} pegawai
                </a>
            @endif
        @endcan
    </x-slot:aksi>

    {{-- Penyaring --}}
    <x-kartu class="mb-4">
        <form method="GET" action="{{ route('pegawai.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div class="sm:col-span-2">
                <x-label untuk="cari">Cari nama, NIP, atau alias</x-label>
                <input id="cari" name="cari" type="search" class="isian"
                       placeholder="Contoh: Kutilang" value="{{ request('cari') }}">
            </div>

            <div>
                <x-label untuk="profesi">Profesi</x-label>
                <select id="profesi" name="profesi" class="isian">
                    <option value="">Semua profesi</option>
                    @foreach ($profesi as $satu)
                        <option value="{{ $satu }}" @selected(request('profesi') === $satu)>{{ $satu }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <x-label untuk="kelompok">Klaster</x-label>
                <select id="kelompok" name="kelompok" class="isian">
                    <option value="">Semua klaster</option>
                    @foreach ($kelompok as $satu)
                        <option value="{{ $satu->id }}" @selected((string) request('kelompok') === (string) $satu->id)>
                            {{ $satu->kode }} &ndash; {{ $satu->nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <x-label untuk="akun">Akun</x-label>
                <select id="akun" name="akun" class="isian">
                    <option value="">Punya atau belum</option>
                    <option value="punya" @selected(request('akun') === 'punya')>Sudah punya akun</option>
                    <option value="belum" @selected(request('akun') === 'belum')>Belum punya akun</option>
                </select>
            </div>

            <div>
                <x-label untuk="status">Status</x-label>
                <select id="status" name="status" class="isian">
                    <option value="">Aktif dan nonaktif</option>
                    <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                </select>
            </div>

            <div class="flex items-end gap-2 lg:col-span-2">
                <button type="submit" class="tombol-primer">Terapkan</button>
                <a href="{{ route('pegawai.index') }}" class="tombol-netral">Bersihkan</a>
            </div>
        </form>
    </x-kartu>

    {{-- Daftar --}}
    <x-kartu :judul="'Daftar pegawai ('.$daftar->total().')'" :padat="true">
        @if ($daftar->isEmpty())
            <div class="kartu-isi">
                <x-tanpa-data pesan="Tidak ada pegawai yang cocok dengan penyaring di atas." />
            </div>
        @else
            <div class="bungkus-tabel">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th scope="col">Nama</th>
                            <th scope="col">NIP</th>
                            <th scope="col">Profesi</th>
                            <th scope="col">Klaster</th>
                            <th scope="col">Akun</th>
                            <th scope="col">Status</th>
                            <th scope="col"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daftar as $pegawai)
                            <tr>
                                <td>
                                    <p class="font-medium">{{ $pegawai->nama }}</p>
                                    @if ($pegawai->jabatan)
                                        <p class="teks-redup">{{ $pegawai->jabatan }}</p>
                                    @endif
                                </td>
                                <td>{{ $pegawai->nip ?: '-' }}</td>
                                <td>{{ $pegawai->profesi ?: '-' }}</td>
                                <td>{{ $pegawai->kelompok?->kode ?: '-' }}</td>
                                <td>
                                    @if ($pegawai->user)
                                        <span class="badge-primer">{{ $pegawai->user->username }}</span>
                                    @else
                                        <span class="badge-netral">Belum ada</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($pegawai->aktif)
                                        <span class="badge-tercapai"><x-ikon nama="centang" />Aktif</span>
                                    @else
                                        <span class="badge-kurang"><x-ikon nama="silang" />Nonaktif</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('pegawai.show', $pegawai) }}"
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
