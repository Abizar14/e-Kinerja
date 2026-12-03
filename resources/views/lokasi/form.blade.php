@php
    $baru = ! $lokasi->exists;
    $aksi = $baru ? route('lokasi.store') : route('lokasi.update', $lokasi);
@endphp

<x-layouts.app :judul="$baru ? 'Tambah lokasi' : $lokasi->nama"
               :keterangan="$baru ? 'Isi data lokasi baru.' : 'Data lokasi dan petugas pembina.'">
    <x-slot:aksi>
        <a href="{{ route('lokasi.index') }}" class="tombol-netral">Kembali ke daftar</a>
    </x-slot:aksi>

    @unless ($bisaUbah)
        <div class="mb-4 kabar-info">
            <x-ikon nama="info" />
            <span>Peran Anda hanya dapat melihat. Semua kolom pada halaman ini terkunci.</span>
        </div>
    @endunless

    <div class="max-w-3xl">
        <x-kartu judul="Data lokasi">
            <form method="POST" action="{{ $aksi }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @csrf
                @unless ($baru)
                    @method('PUT')
                @endunless

                <div class="sm:col-span-2">
                    <x-label untuk="nama" :wajib="true">Nama lokasi</x-label>
                    <input id="nama" name="nama" type="text" class="isian" required
                           value="{{ old('nama', $lokasi->nama) }}" @disabled(! $bisaUbah)>
                    <x-salah untuk="nama" />
                </div>

                <div>
                    <x-label untuk="jenis" :wajib="true">Jenis</x-label>
                    <input id="jenis" name="jenis" type="text" class="isian" required list="daftar-jenis"
                           value="{{ old('jenis', $lokasi->jenis) }}" @disabled(! $bisaUbah)>
                    <datalist id="daftar-jenis">
                        <option value="Posyandu"></option>
                        <option value="Posbindu"></option>
                        <option value="Sekolah"></option>
                        <option value="Kantor"></option>
                        <option value="Lainnya"></option>
                    </datalist>
                    <x-salah untuk="jenis" />
                </div>

                <div>
                    <x-label untuk="kelurahan">Kelurahan</x-label>
                    <input id="kelurahan" name="kelurahan" type="text" class="isian"
                           value="{{ old('kelurahan', $lokasi->kelurahan) }}" @disabled(! $bisaUbah)>
                    <x-salah untuk="kelurahan" />
                </div>

                <div class="sm:col-span-2">
                    <x-label untuk="catatan">Catatan</x-label>
                    <textarea id="catatan" name="catatan" rows="2" class="isian"
                              @disabled(! $bisaUbah)>{{ old('catatan', $lokasi->catatan) }}</textarea>
                    <x-salah untuk="catatan" />
                </div>

                <div class="sm:col-span-2">
                    <label class="flex items-center gap-2 text-isi">
                        <input type="hidden" name="aktif" value="0">
                        <input type="checkbox" name="aktif" value="1" class="kotak-centang"
                               @checked(old('aktif', $lokasi->aktif)) @disabled(! $bisaUbah)>
                        <span>Lokasi masih aktif</span>
                    </label>
                </div>

                <fieldset class="sm:col-span-2" x-data="saringDaftar">
                    <legend class="label-isian">Petugas pembina</legend>

                    <input type="search" class="isian-kecil mb-2" placeholder="Cari nama pegawai"
                           x-model="kata" x-on:input="saring" aria-label="Cari nama pegawai">

                    <div class="max-h-64 space-y-1 overflow-y-auto rounded-lg border border-garis p-2">
                        @forelse ($pegawaiAktif as $pegawai)
                            <label class="flex items-center gap-2 text-isi"
                                   data-cari="{{ mb_strtolower($pegawai->nama) }}">
                                <input type="checkbox" name="pembina[]" value="{{ $pegawai->id }}"
                                       class="kotak-centang"
                                       @checked(in_array($pegawai->id, old('pembina', $pembinaTerpilih)))
                                       @disabled(! $bisaUbah)>
                                <span>{{ $pegawai->nama }}</span>
                            </label>
                        @empty
                            <x-tanpa-data pesan="Belum ada pegawai aktif." />
                        @endforelse
                    </div>
                    <x-salah untuk="pembina" />
                </fieldset>

                @if ($bisaUbah)
                    <div class="sm:col-span-2">
                        <button type="submit" class="tombol-primer">
                            {{ $baru ? 'Simpan lokasi' : 'Simpan perubahan' }}
                        </button>
                    </div>
                @endif
            </form>
        </x-kartu>
    </div>
</x-layouts.app>
