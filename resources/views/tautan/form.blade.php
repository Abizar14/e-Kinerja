@php
    use App\Models\Tautan;

    $baru = ! $tautan->exists;
    $aksi = $baru ? route('tautan.store') : route('tautan.update', $tautan);
@endphp

<x-layouts.app :judul="$baru ? 'Tambah tautan pelaporan' : 'Ubah tautan'"
               :keterangan="$baru ? 'Alamat web pelaporan yang perlu diisi puskesmas.' : $tautan->nama">
    <x-slot:aksi>
        <a href="{{ route('tautan.index') }}" class="tombol-netral">Kembali ke daftar</a>
    </x-slot:aksi>

    <div class="max-w-3xl space-y-4">
        <x-kartu judul="Data tautan">
            <form method="POST" action="{{ $aksi }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @csrf
                @unless ($baru)
                    @method('PUT')
                @endunless

                <div class="sm:col-span-2">
                    <x-label untuk="nama" :wajib="true">Nama aplikasi</x-label>
                    <input id="nama" name="nama" type="text" class="isian" required maxlength="150"
                           placeholder="mis. SITB, ASIK, e-Monev STBM"
                           value="{{ old('nama', $tautan->nama) }}">
                    <x-salah untuk="nama" />
                </div>

                <div class="sm:col-span-2">
                    <x-label untuk="url" :wajib="true">Alamat web</x-label>
                    <input id="url" name="url" type="url" class="isian" required maxlength="500"
                           placeholder="https://..." inputmode="url"
                           value="{{ old('url', $tautan->url) }}">
                    <p class="bantuan">Salin lengkap dari peramban, diawali https://.</p>
                    <x-salah untuk="url" />
                </div>

                <div>
                    <x-label untuk="kelompok_id">Klaster</x-label>
                    <select id="kelompok_id" name="kelompok_id" class="isian">
                        <option value="">Umum (tanpa klaster)</option>
                        @foreach ($daftarKelompok as $kelompok)
                            <option value="{{ $kelompok->id }}" @selected((int) old('kelompok_id', $tautan->kelompok_id) === $kelompok->id)>
                                {{ $kelompok->nama }}
                            </option>
                        @endforeach
                    </select>
                    <x-salah untuk="kelompok_id" />
                </div>

                <div>
                    <x-label untuk="bagian">Program atau bagian</x-label>
                    <input id="bagian" name="bagian" type="text" class="isian" maxlength="100" list="daftar-bagian"
                           placeholder="mis. TB, Kesehatan lingkungan"
                           value="{{ old('bagian', $tautan->bagian) }}">
                    <datalist id="daftar-bagian">
                        @foreach ($daftarBagian as $bagian)
                            <option value="{{ $bagian }}"></option>
                        @endforeach
                    </datalist>
                    <x-salah untuk="bagian" />
                </div>

                <div>
                    <x-label untuk="tingkat">Pengelola</x-label>
                    <select id="tingkat" name="tingkat" class="isian">
                        <option value="">Tidak disebut</option>
                        @foreach (Tautan::TINGKAT as $kode => $nama)
                            <option value="{{ $kode }}" @selected(old('tingkat', $tautan->tingkat) === $kode)>{{ $nama }}</option>
                        @endforeach
                    </select>
                    <x-salah untuk="tingkat" />
                </div>

                <div>
                    <x-label untuk="urutan">Urutan</x-label>
                    <input id="urutan" name="urutan" type="number" class="isian" min="0" max="999"
                           value="{{ old('urutan', $tautan->urutan ?? 0) }}">
                    <p class="bantuan">Angka kecil tampil lebih dulu di klasternya.</p>
                    <x-salah untuk="urutan" />
                </div>

                <div class="sm:col-span-2">
                    <x-label untuk="keterangan">Keterangan</x-label>
                    <input id="keterangan" name="keterangan" type="text" class="isian" maxlength="255"
                           placeholder="mis. Laporan bulanan, paling lambat tanggal 5"
                           value="{{ old('keterangan', $tautan->keterangan) }}">
                    <x-salah untuk="keterangan" />
                </div>

                <div class="sm:col-span-2">
                    <label class="flex items-center gap-2 text-isi">
                        <input type="hidden" name="aktif" value="0">
                        <input type="checkbox" name="aktif" value="1" class="kotak-centang"
                               @checked(old('aktif', $tautan->aktif))>
                        <span>Tampilkan di Beranda dan daftar tautan</span>
                    </label>
                </div>

                <div class="flex flex-wrap gap-2 sm:col-span-2">
                    <button type="submit" class="tombol-primer">{{ $baru ? 'Tambah tautan' : 'Simpan perubahan' }}</button>
                    <a href="{{ route('tautan.index') }}" class="tombol-netral">Batal</a>
                </div>
            </form>
        </x-kartu>

        @unless ($baru)
            <x-kartu judul="Hapus tautan">
                <details>
                    <summary class="cursor-pointer text-isi font-semibold text-kurang">Hapus tautan ini…</summary>
                    <form method="POST" action="{{ route('tautan.destroy', $tautan) }}" class="mt-3 space-y-3">
                        @csrf
                        @method('DELETE')
                        <p class="text-isi teks-redup">
                            Tautan "{{ $tautan->nama }}" akan hilang dari Beranda dan daftar. Bila hanya ingin
                            menyembunyikan sementara, hapus centang "Tampilkan" di atas.
                        </p>
                        <button type="submit" class="tombol-bahaya">
                            <x-ikon nama="sampah" kelas="h-4 w-4" />
                            Ya, hapus
                        </button>
                    </form>
                </details>
            </x-kartu>
        @endunless
    </div>
</x-layouts.app>
