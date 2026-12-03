@php
    $baru = ! $pegawai->exists;
    $aksi = $baru ? route('pegawai.store') : route('pegawai.update', $pegawai);
@endphp

<x-layouts.app :judul="$baru ? 'Tambah pegawai' : $pegawai->nama"
               :keterangan="$baru ? 'Isi data pegawai baru.' : 'Data pegawai, alias nama, dan akun.'">
    <x-slot:aksi>
        <a href="{{ route('pegawai.index') }}" class="tombol-netral">Kembali ke daftar</a>
    </x-slot:aksi>

    @unless ($bisaUbah)
        <div class="mb-4 kabar-info">
            <x-ikon nama="info" />
            <span>Peran Anda hanya dapat melihat. Semua kolom pada halaman ini terkunci.</span>
        </div>
    @endunless

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        {{-- Kolom kiri: data pegawai --}}
        <div class="xl:col-span-2 space-y-4">
            <x-kartu judul="Data pegawai">
                <form method="POST" action="{{ $aksi }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @csrf
                    @unless ($baru)
                        @method('PUT')
                    @endunless

                    <div class="sm:col-span-2">
                        <x-label untuk="nama" :wajib="true">Nama lengkap</x-label>
                        <input id="nama" name="nama" type="text" class="isian" required
                               value="{{ old('nama', $pegawai->nama) }}" @disabled(! $bisaUbah)>
                        <x-salah untuk="nama" />
                    </div>

                    <div>
                        <x-label untuk="nip">NIP</x-label>
                        <input id="nip" name="nip" type="text" class="isian" inputmode="numeric"
                               value="{{ old('nip', $pegawai->nip) }}" @disabled(! $bisaUbah)>
                        <p class="bantuan">Hanya angka. Boleh dikosongkan.</p>
                        <x-salah untuk="nip" />
                    </div>

                    <div>
                        <x-label untuk="profesi">Profesi</x-label>
                        <input id="profesi" name="profesi" type="text" class="isian"
                               value="{{ old('profesi', $pegawai->profesi) }}" @disabled(! $bisaUbah)>
                        <x-salah untuk="profesi" />
                    </div>

                    <div>
                        <x-label untuk="jabatan">Jabatan</x-label>
                        <input id="jabatan" name="jabatan" type="text" class="isian"
                               value="{{ old('jabatan', $pegawai->jabatan) }}" @disabled(! $bisaUbah)>
                        <p class="bantuan">Tulis "Kepala Puskesmas" agar otomatis mendapat peran kapus.</p>
                        <x-salah untuk="jabatan" />
                    </div>

                    <div>
                        <x-label untuk="kelompok_id">Klaster / kelompok</x-label>
                        <select id="kelompok_id" name="kelompok_id" class="isian" @disabled(! $bisaUbah)>
                            <option value="">Belum ditentukan</option>
                            @foreach ($kelompok as $satu)
                                <option value="{{ $satu->id }}"
                                    @selected((string) old('kelompok_id', $pegawai->kelompok_id) === (string) $satu->id)>
                                    {{ $satu->kode }} &ndash; {{ $satu->nama }}
                                </option>
                            @endforeach
                        </select>
                        <x-salah untuk="kelompok_id" />
                    </div>

                    <div class="sm:col-span-2">
                        <x-label untuk="catatan">Catatan</x-label>
                        <textarea id="catatan" name="catatan" rows="2" class="isian"
                                  @disabled(! $bisaUbah)>{{ old('catatan', $pegawai->catatan) }}</textarea>
                        <x-salah untuk="catatan" />
                    </div>

                    <div class="sm:col-span-2">
                        <label class="flex items-center gap-2 text-isi">
                            <input type="hidden" name="aktif" value="0">
                            <input type="checkbox" name="aktif" value="1" class="kotak-centang"
                                   @checked(old('aktif', $pegawai->aktif)) @disabled(! $bisaUbah)>
                            <span>Pegawai masih aktif</span>
                        </label>
                        <p class="bantuan">
                            Bila dinonaktifkan, akun miliknya ikut dinonaktifkan.
                        </p>
                    </div>

                    @if ($bisaUbah)
                        <div class="sm:col-span-2">
                            <button type="submit" class="tombol-primer">
                                {{ $baru ? 'Simpan pegawai' : 'Simpan perubahan' }}
                            </button>
                        </div>
                    @endif
                </form>
            </x-kartu>

            @unless ($baru)
                @include('pegawai.bagian-alias')
            @endunless
        </div>

        {{-- Kolom kanan: akun, indikator, lokasi --}}
        <div class="space-y-4">
            @unless ($baru)
                @include('pegawai.bagian-akun')

                <x-kartu :judul="'Indikator yang dipegang ('.$tahun.')'">
                    @if (($indikatorDipegang ?? collect())->isEmpty())
                        <x-tanpa-data pesan="Belum menjadi PJ indikator mana pun." />
                    @else
                        <ul class="space-y-2">
                            @foreach ($indikatorDipegang as $indikator)
                                <li class="border-b border-garis pb-2 last:border-0 last:pb-0">
                                    <a href="{{ route('indikator.edit', $indikator) }}"
                                       class="font-medium text-primer hover:underline">{{ $indikator->kode }}</a>
                                    <p class="text-tabel teks-redup">{{ $indikator->nama }}</p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-kartu>

                <x-kartu judul="Lokasi binaan">
                    @if (($lokasiBinaan ?? collect())->isEmpty())
                        <x-tanpa-data pesan="Belum menjadi pembina lokasi mana pun." />
                    @else
                        <ul class="space-y-2">
                            @foreach ($lokasiBinaan as $lokasi)
                                <li class="border-b border-garis pb-2 last:border-0 last:pb-0">
                                    <a href="{{ route('lokasi.edit', $lokasi) }}"
                                       class="font-medium text-primer hover:underline">{{ $lokasi->nama }}</a>
                                    <p class="text-tabel teks-redup">
                                        {{ $lokasi->jenis }}{{ $lokasi->kelurahan ? ' · '.$lokasi->kelurahan : '' }}
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-kartu>
            @endunless
        </div>
    </div>
</x-layouts.app>
