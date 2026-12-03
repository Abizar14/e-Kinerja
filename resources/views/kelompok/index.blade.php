<x-layouts.app judul="Klaster &amp; kelompok"
               keterangan="Klaster 1-5 dan kelompok lintas klaster seperti PPI, KP, dan K3L.">

    {{-- Form disiapkan di luar tabel, lalu dihubungkan ke isian memakai
         atribut form="...". Dengan begitu susunan HTML tabel tetap sah. --}}
    @if ($bisaUbah)
        <div class="hidden">
            @foreach ($daftar as $kelompok)
                <form method="POST" action="{{ route('kelompok.update', $kelompok) }}"
                      id="form-kelompok-{{ $kelompok->id }}">
                    @csrf
                    @method('PUT')
                </form>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <div class="xl:col-span-2">
            <x-kartu :judul="'Daftar kelompok ('.$daftar->count().')'" :padat="true">
                <div class="bungkus-tabel">
                    <table class="tabel">
                        <thead>
                            <tr>
                                <th scope="col">Kode</th>
                                <th scope="col">Nama</th>
                                <th scope="col">Jenis</th>
                                <th scope="col">Urutan</th>
                                <th scope="col">Indikator</th>
                                <th scope="col">Pegawai</th>
                                @if ($bisaUbah)
                                    <th scope="col"><span class="sr-only">Aksi</span></th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($daftar as $kelompok)
                                @php $f = 'form-kelompok-'.$kelompok->id; @endphp
                                <tr>
                                    <td>
                                        @if ($bisaUbah)
                                            <label class="sr-only" for="kode-{{ $kelompok->id }}">Kode</label>
                                            <input id="kode-{{ $kelompok->id }}" name="kode" type="text"
                                                   class="isian-kecil w-20" value="{{ $kelompok->kode }}"
                                                   form="{{ $f }}" required>
                                        @else
                                            <span class="font-medium">{{ $kelompok->kode }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($bisaUbah)
                                            <label class="sr-only" for="nama-{{ $kelompok->id }}">Nama</label>
                                            <input id="nama-{{ $kelompok->id }}" name="nama" type="text"
                                                   class="isian-kecil w-full min-w-[200px]"
                                                   value="{{ $kelompok->nama }}" form="{{ $f }}" required>
                                        @else
                                            {{ $kelompok->nama }}
                                        @endif
                                    </td>
                                    <td>
                                        @if ($bisaUbah)
                                            <label class="sr-only" for="jenis-{{ $kelompok->id }}">Jenis</label>
                                            <select id="jenis-{{ $kelompok->id }}" name="jenis"
                                                    class="isian-kecil" form="{{ $f }}">
                                                <option value="klaster" @selected($kelompok->jenis === 'klaster')>Klaster</option>
                                                <option value="lintas" @selected($kelompok->jenis === 'lintas')>Lintas klaster</option>
                                            </select>
                                        @else
                                            {{ $kelompok->jenis === 'klaster' ? 'Klaster' : 'Lintas klaster' }}
                                        @endif
                                    </td>
                                    <td>
                                        @if ($bisaUbah)
                                            <label class="sr-only" for="urutan-{{ $kelompok->id }}">Urutan</label>
                                            <input id="urutan-{{ $kelompok->id }}" name="urutan" type="number"
                                                   class="isian-kecil w-16" value="{{ $kelompok->urutan }}"
                                                   form="{{ $f }}" min="0" max="999">
                                        @else
                                            {{ $kelompok->urutan }}
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('indikator.index', ['kelompok' => $kelompok->id]) }}"
                                           class="font-medium text-primer hover:underline">{{ $kelompok->indikator_count }}</a>
                                    </td>
                                    <td>
                                        <a href="{{ route('pegawai.index', ['kelompok' => $kelompok->id]) }}"
                                           class="font-medium text-primer hover:underline">{{ $kelompok->pegawai_count }}</a>
                                    </td>
                                    @if ($bisaUbah)
                                        <td>
                                            <button type="submit" class="tombol-netral tombol-kecil"
                                                    form="{{ $f }}">Simpan</button>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-kartu>
        </div>

        @if ($bisaUbah)
            <x-kartu judul="Tambah kelompok baru">
                <form method="POST" action="{{ route('kelompok.store') }}" class="space-y-3">
                    @csrf

                    <div>
                        <x-label untuk="kode-baru" :wajib="true">Kode</x-label>
                        <input id="kode-baru" name="kode" type="text" class="isian" required maxlength="10"
                               placeholder="Contoh: K6" value="{{ old('kode') }}">
                        <x-salah untuk="kode" />
                    </div>

                    <div>
                        <x-label untuk="nama-baru" :wajib="true">Nama</x-label>
                        <input id="nama-baru" name="nama" type="text" class="isian" required value="{{ old('nama') }}">
                        <x-salah untuk="nama" />
                    </div>

                    <div>
                        <x-label untuk="jenis-baru" :wajib="true">Jenis</x-label>
                        <select id="jenis-baru" name="jenis" class="isian">
                            <option value="klaster" @selected(old('jenis') === 'klaster')>Klaster</option>
                            <option value="lintas" @selected(old('jenis') === 'lintas')>Lintas klaster</option>
                        </select>
                        <x-salah untuk="jenis" />
                    </div>

                    <div>
                        <x-label untuk="urutan-baru">Urutan</x-label>
                        <input id="urutan-baru" name="urutan" type="number" class="isian" min="0" max="999"
                               value="{{ old('urutan', $daftar->count() + 1) }}">
                        <x-salah untuk="urutan" />
                    </div>

                    <button type="submit" class="tombol-primer w-full">Tambah kelompok</button>
                </form>
            </x-kartu>
        @endif
    </div>
</x-layouts.app>
