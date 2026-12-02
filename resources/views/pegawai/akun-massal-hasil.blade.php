<x-layouts.app judul="Hasil pembuatan akun"
               keterangan="Cetak atau catat daftar ini sekarang. Kata sandi tidak dapat dilihat lagi.">
    <x-slot:aksi>
        <a href="{{ route('pegawai.index') }}" class="tombol-netral">Selesai</a>
    </x-slot:aksi>

    @if ($hasil === [])
        <x-kartu>
            <x-tanpa-data pesan="Daftar kata sandi sudah tidak tersedia. Gunakan tombol reset sandi pada tiap pegawai." />
        </x-kartu>
    @else
        <x-kartu judul="Daftar akun baru" :padat="true">
            <div class="bungkus-tabel">
                <table class="tabel" id="tabel-hasil-akun">
                    <thead>
                        <tr>
                            <th scope="col">Nama</th>
                            <th scope="col">Username</th>
                            <th scope="col">Kata sandi sementara</th>
                            <th scope="col">Peran</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($hasil as $baris)
                            <tr>
                                <td>{{ $baris['nama'] }}</td>
                                <td class="font-medium">{{ $baris['username'] }}</td>
                                <td class="font-semibold tracking-wide">{{ $baris['sandi'] }}</td>
                                <td>
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($baris['peran'] ?? [] as $kode)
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
