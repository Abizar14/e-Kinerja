<x-layouts.app judul="Pengaturan" keterangan="Pengaturan dasar aplikasi. Hanya Admin yang dapat mengubahnya.">

    <div class="max-w-xl">
        <x-kartu judul="Identitas dan tahun kerja">
            <form method="POST" action="{{ route('pengaturan.update') }}" enctype="multipart/form-data" class="space-y-4">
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

                <fieldset class="space-y-4 border-t border-garis pt-4">
                    <legend class="pt-4 font-semibold">Kop surat dan penandatangan</legend>
                    <p class="bantuan">Dipakai pada draf undangan dan daftar hadir minilokakarya. Boleh dikosongkan.</p>

                    <div>
                        <x-label untuk="kop_instansi">Judul kop</x-label>
                        <textarea id="kop_instansi" name="kop_instansi" rows="3" class="isian"
                                  placeholder="PEMERINTAH KOTA ...&#10;DINAS KESEHATAN&#10;UPTD PUSKESMAS ...">{{ old('kop_instansi', $nilai['kop_instansi']) }}</textarea>
                        <p class="bantuan">Satu baris per tingkat, persis seperti kop resmi. Baris pertama dicetak tebal. Nama puskesmas ditambahkan otomatis bila belum tertulis.</p>
                        <x-salah untuk="kop_instansi" />
                    </div>

                    <div>
                        <x-label untuk="logo_kop">Logo kop</x-label>
                        @if ($nilai['kop_logo'])
                            <div class="mb-2 flex items-center gap-3">
                                <img src="{{ route('kop.logo') }}" alt="Logo kop saat ini" class="h-14 w-auto rounded border border-garis bg-white p-1">
                                <label class="flex items-center gap-2 text-isi">
                                    <input type="checkbox" name="hapus_logo_kop" value="1" class="kotak-centang"> hapus logo
                                </label>
                            </div>
                        @endif
                        <input id="logo_kop" name="logo_kop" type="file" accept=".png,.jpg,.jpeg,.webp"
                               class="block w-full text-isi file:mr-3 file:rounded-lg file:border-0 file:bg-primer-muda file:px-3 file:py-2 file:font-semibold file:text-primer-tua">
                        <p class="bantuan">PNG, JPG, atau WEBP, paling besar 1 MB. Tampil di kiri kop.</p>
                        <x-salah untuk="logo_kop" />
                    </div>

                    <div>
                        <x-label untuk="kop_alamat">Alamat dan kontak</x-label>
                        <textarea id="kop_alamat" name="kop_alamat" rows="3" class="isian"
                                  placeholder="Alamat, kode pos, situs web, surel">{{ old('kop_alamat', $nilai['kop_alamat']) }}</textarea>
                        <x-salah untuk="kop_alamat" />
                    </div>

                    <div>
                        <x-label untuk="kepala_nama">Nama Kepala Puskesmas</x-label>
                        <input id="kepala_nama" name="kepala_nama" type="text" class="isian" maxlength="150"
                               value="{{ old('kepala_nama', $nilai['kepala_nama']) }}" placeholder="Lengkap dengan gelar">
                        <x-salah untuk="kepala_nama" />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <x-label untuk="kepala_pangkat">Pangkat/golongan</x-label>
                            <input id="kepala_pangkat" name="kepala_pangkat" type="text" class="isian" maxlength="100"
                                   value="{{ old('kepala_pangkat', $nilai['kepala_pangkat']) }}">
                            <x-salah untuk="kepala_pangkat" />
                        </div>
                        <div>
                            <x-label untuk="kepala_nip">NIP</x-label>
                            <input id="kepala_nip" name="kepala_nip" type="text" class="isian" maxlength="30" inputmode="numeric"
                                   value="{{ old('kepala_nip', $nilai['kepala_nip']) }}">
                            <x-salah untuk="kepala_nip" />
                        </div>
                    </div>
                </fieldset>

                <button type="submit" class="tombol-primer">Simpan pengaturan</button>
            </form>
        </x-kartu>
    </div>
</x-layouts.app>
