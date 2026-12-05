@php
    use Illuminate\Support\Facades\Gate;

    $baru = ! $indikator->exists;
    $aksi = $baru ? route('indikator.store') : route('indikator.update', $indikator);
    $peringatanTetap = ! $baru
        && $indikator->status === 'ditetapkan'
        && ! auth()->user()->adalahKapus();
@endphp

<x-layouts.app :judul="$baru ? 'Tambah indikator' : $indikator->kode.' - '.$indikator->nama"
               :keterangan="$baru ? 'Indikator baru selalu dibuat sebagai draf.' : 'Tahun '.$indikator->tahun">
    <x-slot:aksi>
        <a href="{{ route('indikator.index', ['tahun' => $indikator->tahun]) }}" class="tombol-netral">
            Kembali ke daftar
        </a>
    </x-slot:aksi>

    @unless ($bisaUbah)
        <div class="mb-4 kabar-info">
            <x-ikon nama="info" />
            <span>Peran Anda hanya dapat melihat. Semua kolom pada halaman ini terkunci.</span>
        </div>
    @endunless

    @if ($peringatanTetap)
        <div class="mb-4 kabar-peringatan">
            <x-ikon nama="peringatan" />
            <span>
                Indikator ini sudah <strong>ditetapkan</strong>. Bila Anda mengubah kode, nama,
                tipe input, target, atau operator, statusnya otomatis kembali menjadi
                <strong>diusulkan</strong> dan perlu ditetapkan ulang oleh Kepala Puskesmas.
            </span>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-2">
            <x-kartu judul="Data indikator">
                <form method="POST" action="{{ $aksi }}" x-data="formIndikator"
                      class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @csrf
                    @unless ($baru)
                        @method('PUT')
                    @endunless

                    <div>
                        <x-label untuk="tahun" :wajib="true">Tahun</x-label>
                        <input id="tahun" name="tahun" type="number" class="isian" required min="2000" max="2100"
                               value="{{ old('tahun', $indikator->tahun) }}" @disabled(! $bisaUbah)>
                        <x-salah untuk="tahun" />
                    </div>

                    <div>
                        <x-label untuk="kode" :wajib="true">Kode indikator</x-label>
                        <input id="kode" name="kode" type="text" class="isian" required
                               placeholder="Contoh: SPM-01 atau MUT-K1-03"
                               value="{{ old('kode', $indikator->kode) }}" @disabled(! $bisaUbah)>
                        <p class="bantuan">Kode tidak boleh sama dalam satu tahun.</p>
                        <x-salah untuk="kode" />
                    </div>

                    <div class="sm:col-span-2">
                        <x-label untuk="nama" :wajib="true">Nama indikator</x-label>
                        <input id="nama" name="nama" type="text" class="isian" required
                               value="{{ old('nama', $indikator->nama) }}" @disabled(! $bisaUbah)>
                        <x-salah untuk="nama" />
                    </div>

                    <div class="sm:col-span-2">
                        <x-label untuk="definisi">Definisi operasional</x-label>
                        <textarea id="definisi" name="definisi" rows="3" class="isian"
                                  @disabled(! $bisaUbah)>{{ old('definisi', $indikator->definisi) }}</textarea>
                        <x-salah untuk="definisi" />
                    </div>

                    <div>
                        <x-label untuk="kelompok_id">Klaster / kelompok</x-label>
                        <select id="kelompok_id" name="kelompok_id" class="isian" @disabled(! $bisaUbah)>
                            <option value="">Belum ditentukan</option>
                            @foreach ($kelompok as $satu)
                                <option value="{{ $satu->id }}"
                                    @selected((string) old('kelompok_id', $indikator->kelompok_id) === (string) $satu->id)>
                                    {{ $satu->kode }} &ndash; {{ $satu->nama }}
                                </option>
                            @endforeach
                        </select>
                        <x-salah untuk="kelompok_id" />
                    </div>

                    <div>
                        <x-label untuk="jenis_pelayanan">Jenis pelayanan</x-label>
                        <input id="jenis_pelayanan" name="jenis_pelayanan" type="text" class="isian"
                               value="{{ old('jenis_pelayanan', $indikator->jenis_pelayanan) }}"
                               @disabled(! $bisaUbah)>
                        <x-salah untuk="jenis_pelayanan" />
                    </div>

                    <div>
                        <x-label untuk="tipe_input" :wajib="true">Tipe input</x-label>
                        <select id="tipe_input" name="tipe_input" class="isian" required
                                data-peran="tipe" x-model="tipe" @disabled(! $bisaUbah)>
                            @foreach (App\Models\Indikator::TIPE as $tipe)
                                <option value="{{ $tipe }}"
                                    @selected(old('tipe_input', $indikator->tipe_input) === $tipe)>
                                    @switch($tipe)
                                        @case('rasio_bulanan') Rasio bulanan (pembilang dibagi penyebut) @break
                                        @case('kumulatif_sasaran') Kumulatif terhadap sasaran tahunan @break
                                        @default Skor 0 / 4 / 7 / 10
                                    @endswitch
                                </option>
                            @endforeach
                        </select>
                        <x-salah untuk="tipe_input" />
                    </div>

                    <div>
                        <x-label untuk="satuan">Satuan</x-label>
                        <input id="satuan" name="satuan" type="text" class="isian"
                               placeholder="Contoh: % atau orang"
                               value="{{ old('satuan', $indikator->satuan) }}" @disabled(! $bisaUbah)>
                        <x-salah untuk="satuan" />
                    </div>

                    {{-- Pembilang, penyebut, dan target: hanya untuk rasio dan kumulatif --}}
                    <div class="grid grid-cols-1 gap-4 sm:col-span-2 sm:grid-cols-2" x-bind:class="kelasPembilang">
                        <div>
                            <x-label untuk="pembilang_ket">Keterangan pembilang</x-label>
                            <input id="pembilang_ket" name="pembilang_ket" type="text" class="isian"
                                   value="{{ old('pembilang_ket', $indikator->pembilang_ket) }}"
                                   @disabled(! $bisaUbah)>
                            <x-salah untuk="pembilang_ket" />
                        </div>

                        <div>
                            <x-label untuk="penyebut_ket">Keterangan penyebut</x-label>
                            <input id="penyebut_ket" name="penyebut_ket" type="text" class="isian"
                                   value="{{ old('penyebut_ket', $indikator->penyebut_ket) }}"
                                   @disabled(! $bisaUbah)>
                            <x-salah untuk="penyebut_ket" />
                        </div>

                        <div class="sm:col-span-2">
                            <label class="flex items-start gap-2 text-isi">
                                <input type="hidden" name="ya_tidak" value="0">
                                <input type="checkbox" name="ya_tidak" value="1" class="kotak-centang mt-0.5"
                                       @checked(old('ya_tidak', $indikator->ya_tidak)) @disabled(! $bisaUbah)>
                                <span>
                                    <span class="font-medium">Jawaban Ya/Tidak</span>
                                    <span class="bantuan block">
                                        Untuk indikator "terlaksana atau tidak" (mis. penginputan website, rapat rutin).
                                        PJ cukup memilih Ya atau Tidak; disimpan sebagai 1/1 (100%) atau 0/1 (0%).
                                        Capaian setahun = persentase bulan yang terlaksana.
                                    </span>
                                </span>
                            </label>
                        </div>

                        <div class="sm:col-span-2">
                            <x-label untuk="penyebut_tetap">Penyebut tetap</x-label>
                            <input id="penyebut_tetap" name="penyebut_tetap" type="text" class="isian sm:w-1/2" inputmode="decimal"
                                   placeholder="Kosongkan bila penyebut diisi PJ tiap bulan"
                                   value="{{ old('penyebut_tetap', $indikator->penyebut_tetap !== null ? \App\Support\Angka::format($indikator->penyebut_tetap) : '') }}"
                                   @disabled(! $bisaUbah)>
                            <p class="bantuan">
                                Khusus indikator rasio. Bila diisi (mis. jumlah pegawai 45), penyebut di halaman input
                                terisi otomatis dan terkunci; PJ cukup mengisi pembilang.
                            </p>
                            <x-salah untuk="penyebut_tetap" />
                        </div>

                        <div>
                            <x-label untuk="target">Target</x-label>
                            <input id="target" name="target" type="text" class="isian" inputmode="decimal"
                                   placeholder="Contoh: 85,5"
                                   value="{{ old('target', $indikator->target !== null ? \App\Support\Angka::format($indikator->target) : '') }}"
                                   @disabled(! $bisaUbah)>
                            <p class="bantuan">Boleh gaya Indonesia, mis. 85,5 atau 1.234,5.</p>
                            <x-salah untuk="target" />
                        </div>

                        <div>
                            <x-label untuk="operator">Arah target</x-label>
                            <select id="operator" name="operator" class="isian" @disabled(! $bisaUbah)>
                                <option value=">=" @selected(old('operator', $indikator->operator) === '>=')>
                                    Semakin besar semakin baik
                                </option>
                                <option value="<=" @selected(old('operator', $indikator->operator) === '<=')>
                                    Semakin kecil semakin baik (target = batas maksimal, mis. rujukan &lt; 2%)
                                </option>
                            </select>
                            <x-salah untuk="operator" />
                        </div>

                        <div class="sm:col-span-2">
                            <x-label untuk="sifat">Sifat data</x-label>
                            <select id="sifat" name="sifat" class="isian" @disabled(! $bisaUbah)>
                                <option value="bulanan" @selected(old('sifat', $indikator->sifat ?? 'bulanan') === 'bulanan')>
                                    Bulanan: total periode = jumlah pembilang ÷ jumlah penyebut
                                </option>
                                <option value="kumulatif" @selected(old('sifat', $indikator->sifat) === 'kumulatif')>
                                    Kumulatif: total periode = capaian bulan terakhir (mis. imunisasi)
                                </option>
                            </select>
                            <p class="bantuan">
                                Pilih kumulatif bila angka tiap bulan sudah berupa capaian sejak awal tahun
                                dan terus bertambah. Hanya berlaku untuk tipe rasio.
                            </p>
                            <x-salah untuk="sifat" />
                        </div>
                    </div>

                    {{-- Sasaran: hanya untuk tipe kumulatif --}}
                    <div class="grid grid-cols-1 gap-4 sm:col-span-2 sm:grid-cols-2" x-bind:class="kelasSasaran">
                        <div>
                            <x-label untuk="sasaran_riil">Sasaran riil</x-label>
                            <input id="sasaran_riil" name="sasaran_riil" type="text" class="isian" inputmode="numeric"
                                   placeholder="Contoh: 19.800"
                                   value="{{ old('sasaran_riil', $indikator->sasaran_riil !== null ? \App\Support\Angka::format($indikator->sasaran_riil) : '') }}"
                                   @disabled(! $bisaUbah)>
                            <x-salah untuk="sasaran_riil" />
                        </div>

                        <div>
                            <x-label untuk="sasaran_dkk">Sasaran DKK</x-label>
                            <input id="sasaran_dkk" name="sasaran_dkk" type="text" class="isian" inputmode="numeric"
                                   placeholder="Contoh: 20.195"
                                   value="{{ old('sasaran_dkk', $indikator->sasaran_dkk !== null ? \App\Support\Angka::format($indikator->sasaran_dkk) : '') }}"
                                   @disabled(! $bisaUbah)>
                            <x-salah untuk="sasaran_dkk" />
                        </div>
                    </div>

                    {{-- Penilaian PKP: dipakai rekap PKP saja. --}}
                    @php
                        $adaPkp = in_array('PKP', old('label', $labelTerpilih), true) || $indikator->pkp_jalur;
                        $jalurTeks = old('pkp_jalur_teks', implode(' > ', (array) $indikator->pkp_jalur));
                        $angkaLama = fn ($kolom) => old($kolom, $indikator->{$kolom} !== null ? \App\Support\Angka::format($indikator->{$kolom}) : '');
                    @endphp
                    <details class="rounded-lg border border-garis p-3 sm:col-span-2" @if ($adaPkp) open @endif>
                        <summary class="cursor-pointer font-semibold">Penilaian PKP</summary>
                        <p class="bantuan mt-1">
                            Hanya dipakai di rekap PKP. Kosongkan bila sama dengan sasaran dan target indikator di atas.
                        </p>

                        <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <x-label untuk="pkp_jalur_teks">Letak di PKP</x-label>
                                <input id="pkp_jalur_teks" name="pkp_jalur_teks" type="text" class="isian"
                                       placeholder="Contoh: K2 > Pelayanan Kesehatan Ibu dan Anak > Pelayanan Kesehatan Ibu Hamil"
                                       value="{{ $jalurTeks }}" @disabled(! $bisaUbah)>
                                <p class="bantuan">Kode klaster (K1-K5 atau UKMP), lalu variabel dan sub-variabel, dipisah tanda &gt;.</p>
                                <x-salah untuk="pkp_jalur_teks" />
                            </div>

                            <div>
                                <x-label untuk="pkp_sasaran">Sasaran PKP</x-label>
                                <input id="pkp_sasaran" name="pkp_sasaran" type="text" class="isian" inputmode="numeric"
                                       placeholder="Kosong = pakai sasaran riil/DKK" value="{{ $angkaLama('pkp_sasaran') }}" @disabled(! $bisaUbah)>
                                <x-salah untuk="pkp_sasaran" />
                            </div>

                            <div>
                                <x-label untuk="pkp_target">Target PKP (%)</x-label>
                                <input id="pkp_target" name="pkp_target" type="text" class="isian" inputmode="decimal"
                                       placeholder="Kosong = pakai target di atas" value="{{ $angkaLama('pkp_target') }}" @disabled(! $bisaUbah)>
                                <x-salah untuk="pkp_target" />
                            </div>

                            <div>
                                <x-label untuk="pkp_target_abs">Target sasaran (T)</x-label>
                                <input id="pkp_target_abs" name="pkp_target_abs" type="text" class="isian" inputmode="decimal"
                                       placeholder="Kosong = sasaran × target %" value="{{ $angkaLama('pkp_target_abs') }}" @disabled(! $bisaUbah)>
                                <p class="bantuan">Isi hanya bila Excel PKP menulis angka T sendiri.</p>
                                <x-salah untuk="pkp_target_abs" />
                            </div>

                            <div>
                                <x-label untuk="pkp_hitung">Capaian setahun (H)</x-label>
                                <select id="pkp_hitung" name="pkp_hitung" class="isian" @disabled(! $bisaUbah)>
                                    <option value="">Otomatis (jumlah bulan; indikator persen: rata-rata persen)</option>
                                    @foreach (\App\Models\Indikator::PKP_HITUNG as $cara)
                                        <option value="{{ $cara }}" @selected(old('pkp_hitung', $indikator->pkp_hitung) === $cara)>{{ ucfirst(\App\Support\RekapPkp::namaHitung($cara)) }}</option>
                                    @endforeach
                                </select>
                                <x-salah untuk="pkp_hitung" />
                            </div>
                        </div>
                    </details>

                    <div class="sm:col-span-2" x-bind:class="kelasCatatanSkor">
                        <div class="kabar-info">
                            <x-ikon nama="info" />
                            <span>
                                Tipe skor dipakai PKP Klaster 1 (manajemen). Nilainya 0, 4, 7, atau 10
                                dan diisi pada Fase 2, jadi kolom target tidak diperlukan.
                            </span>
                        </div>
                    </div>

                    {{-- Label dan kolom mutu --}}
                    <fieldset class="sm:col-span-2">
                        <legend class="label-isian">Label laporan (pilih minimal satu)</legend>
                        <div class="flex flex-wrap gap-4">
                            @foreach (App\Models\Indikator::LABEL as $label)
                                <label class="flex items-center gap-2 text-isi">
                                    <input type="checkbox" name="label[]" value="{{ $label }}" class="kotak-centang"
                                           @checked(in_array($label, old('label', $labelTerpilih), true))
                                           @disabled(! $bisaUbah)>
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        <x-salah untuk="label" />
                    </fieldset>

                    <div>
                        <x-label untuk="tingkat_mutu">Tingkat mutu</x-label>
                        <select id="tingkat_mutu" name="tingkat_mutu" class="isian" @disabled(! $bisaUbah)>
                            <option value="">Bukan indikator mutu</option>
                            <option value="program" @selected(old('tingkat_mutu', $indikator->tingkat_mutu) === 'program')>
                                Tingkat program
                            </option>
                            <option value="puskesmas" @selected(old('tingkat_mutu', $indikator->tingkat_mutu) === 'puskesmas')>
                                Tingkat puskesmas
                            </option>
                        </select>
                        <x-salah untuk="tingkat_mutu" />
                    </div>

                    <div>
                        <x-label untuk="urutan">Urutan tampil</x-label>
                        <input id="urutan" name="urutan" type="number" class="isian" min="0" max="99999"
                               value="{{ old('urutan', $indikator->urutan ?? 0) }}" @disabled(! $bisaUbah)>
                        <x-salah untuk="urutan" />
                    </div>

                    <div class="flex flex-wrap gap-6 sm:col-span-2">
                        <label class="flex items-center gap-2 text-isi">
                            <input type="hidden" name="profil" value="0">
                            <input type="checkbox" name="profil" value="1" class="kotak-centang"
                                   @checked(old('profil', $indikator->profil)) @disabled(! $bisaUbah)>
                            <span>Indikator profil</span>
                        </label>

                        <label class="flex items-center gap-2 text-isi">
                            <input type="hidden" name="boleh_lebih_100" value="0">
                            <input type="checkbox" name="boleh_lebih_100" value="1" class="kotak-centang"
                                   @checked(old('boleh_lebih_100', $indikator->boleh_lebih_100)) @disabled(! $bisaUbah)>
                            <span>Capaian boleh di atas 100% (pembilang boleh melebihi penyebut)</span>
                        </label>

                        <label class="flex items-center gap-2 text-isi">
                            <input type="hidden" name="aktif" value="0">
                            <input type="checkbox" name="aktif" value="1" class="kotak-centang"
                                   @checked(old('aktif', $baru ? true : $indikator->aktif)) @disabled(! $bisaUbah)>
                            <span>Indikator aktif</span>
                        </label>
                    </div>

                    {{-- Penanggung jawab --}}
                    <fieldset class="sm:col-span-2" x-data="saringDaftar">
                        <legend class="label-isian">Penanggung jawab (boleh lebih dari satu)</legend>

                        <input type="search" class="isian-kecil mb-2" placeholder="Cari nama pegawai"
                               x-model="kata" x-on:input="saring" aria-label="Cari nama pegawai">

                        <div class="max-h-64 space-y-1 overflow-y-auto rounded-lg border border-garis p-2">
                            @forelse ($pegawaiAktif as $pegawai)
                                <label class="flex items-center gap-2 text-isi"
                                       data-cari="{{ mb_strtolower($pegawai->nama) }}">
                                    <input type="checkbox" name="pj[]" value="{{ $pegawai->id }}" class="kotak-centang"
                                           @checked(in_array($pegawai->id, old('pj', $pjTerpilih)))
                                           @disabled(! $bisaUbah)>
                                    <span>{{ $pegawai->nama }}</span>
                                    @if ($pegawai->profesi)
                                        <span class="text-tabel teks-redup">{{ $pegawai->profesi }}</span>
                                    @endif
                                </label>
                            @empty
                                <x-tanpa-data pesan="Belum ada pegawai aktif. Isi data pegawai terlebih dahulu." />
                            @endforelse
                        </div>
                        <x-salah untuk="pj" />
                    </fieldset>

                    @if ($bisaUbah)
                        <div class="sm:col-span-2">
                            <button type="submit" class="tombol-primer">
                                {{ $baru ? 'Simpan sebagai draf' : 'Simpan perubahan' }}
                            </button>
                        </div>
                    @endif
                </form>
            </x-kartu>
        </div>

        {{-- Kolom kanan: penetapan dan riwayat --}}
        <div class="space-y-4">
            @unless ($baru)
                @include('indikator.bagian-penetapan')
                @include('indikator.bagian-riwayat')
            @endunless
        </div>
    </div>
</x-layouts.app>
