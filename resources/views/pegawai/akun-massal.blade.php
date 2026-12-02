<x-layouts.app judul="Buat akun massal"
               keterangan="Akun dibuat untuk semua pegawai aktif yang belum punya akun.">
    <x-slot:aksi>
        <a href="{{ route('pegawai.index') }}" class="tombol-netral">Kembali</a>
    </x-slot:aksi>

    @if ($calon === [])
        <x-kartu>
            <x-tanpa-data pesan="Semua pegawai aktif sudah punya akun. Tidak ada yang perlu dibuat." />
        </x-kartu>
    @else
        <div class="mb-4 kabar-info">
            <x-ikon nama="info" />
            <div>
                <p class="font-medium">Aturan yang dipakai</p>
                <ul class="mt-1 list-inside list-disc">
                    <li>Username diambil dari dua kata pertama nama tanpa gelar, mis. anisha.sagita.</li>
                    <li>Semua mendapat peran Petugas.</li>
                    <li>PJ indikator tahun aktif mendapat tambahan peran PJ Program.</li>
                    <li>Pegawai berjabatan Kepala Puskesmas mendapat tambahan peran Kepala Puskesmas.</li>
                    <li>Kata sandi sementara hanya ditampilkan satu kali setelah tombol ditekan.</li>
                </ul>
            </div>
        </div>

        <x-kartu :judul="'Akan dibuat '.count($calon).' akun'" :padat="true">
            <x-slot:aksi>
                <form method="POST" action="{{ route('pegawai.akun-massal.buat') }}">
                    @csrf
                    <button type="submit" class="tombol-primer">
                        Buat akun untuk {{ count($calon) }} pegawai
                    </button>
                </form>
            </x-slot:aksi>

            <div class="bungkus-tabel">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th scope="col">Nama</th>
                            <th scope="col">Profesi</th>
                            <th scope="col">Username</th>
                            <th scope="col">Peran awal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($calon as $baris)
                            <tr>
                                <td class="font-medium">{{ $baris['pegawai']->nama }}</td>
                                <td>{{ $baris['pegawai']->profesi ?: '-' }}</td>
                                <td class="font-medium">{{ $baris['username'] }}</td>
                                <td>
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($baris['peran'] as $kode)
                                            <span class="badge-netral">{{ \App\Enums\Peran::namaDari($kode) }}</span>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-kartu>
    @endif
</x-layouts.app>
