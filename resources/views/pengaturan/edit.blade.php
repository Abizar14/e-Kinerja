<x-layouts.app judul="Pengaturan" keterangan="Pengaturan dasar aplikasi. Hanya Admin yang dapat mengubahnya.">

    <div class="max-w-xl">
        <x-kartu judul="Identitas dan tahun kerja">
            <form method="POST" action="{{ route('pengaturan.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <x-label untuk="nama_puskesmas" :wajib="true">Nama puskesmas</x-label>
                    <input id="nama_puskesmas" name="nama_puskesmas" type="text" class="isian" required
                           value="{{ old('nama_puskesmas', $nilai['nama_puskesmas']) }}">
                    <x-salah untuk="nama_puskesmas" />
                </div>

                <div>
                    <x-label untuk="nama_kabupaten" :wajib="true">Nama kabupaten/kota</x-label>
                    <input id="nama_kabupaten" name="nama_kabupaten" type="text" class="isian" required
                           value="{{ old('nama_kabupaten', $nilai['nama_kabupaten']) }}">
                    <x-salah untuk="nama_kabupaten" />
                </div>

                <div>
                    <x-label untuk="tahun_aktif" :wajib="true">Tahun aktif</x-label>
                    <input id="tahun_aktif" name="tahun_aktif" type="number" class="isian" required
                           min="2000" max="2100" value="{{ old('tahun_aktif', $nilai['tahun_aktif']) }}">
                    <p class="bantuan">
                        Tahun yang dipakai sebagai bawaan pada semua halaman dan badge di kanan atas.
                    </p>
                    <x-salah untuk="tahun_aktif" />
                </div>

                <div>
                    <x-label untuk="batas_input_tanggal" :wajib="true">Batas tanggal input capaian</x-label>
                    <input id="batas_input_tanggal" name="batas_input_tanggal" type="number" class="isian" required
                           min="1" max="28" value="{{ old('batas_input_tanggal', $nilai['batas_input_tanggal']) }}">
                    <p class="bantuan">
                        Angka 1 sampai 28. Dipakai pada Fase 1 sebagai batas pengisian capaian bulan sebelumnya.
                    </p>
                    <x-salah untuk="batas_input_tanggal" />
                </div>

                <button type="submit" class="tombol-primer">Simpan pengaturan</button>
            </form>
        </x-kartu>
    </div>
</x-layouts.app>
