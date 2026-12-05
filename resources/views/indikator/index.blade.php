<x-layouts.app judul="Indikator & target"
               :keterangan="'Daftar indikator tahun '.$tahun.' beserta status penetapannya.'">
    <x-slot:aksi>
        @can('tambah', App\Models\Indikator::class)
            <a href="{{ route('indikator.create', ['tahun' => $tahun]) }}" class="tombol-primer">Tambah indikator</a>
        @endcan
        @can('salin-tahun')
            <a href="{{ route('indikator.salin-tahun') }}" class="tombol-netral">Salin tahun</a>
        @endcan
    </x-slot:aksi>

    {{-- Kartu jumlah per status --}}
    <div class="mb-4 grid gap-4 sm:grid-cols-3">
        <x-kartu>
            <p class="text-tabel teks-redup">Ditetapkan</p>
            <p class="mt-1 text-[24px] font-semibold leading-8 text-tercapai">
                {{ \App\Support\Angka::format($jumlah['ditetapkan'], 0) }}
            </p>
        </x-kartu>
        <x-kartu>
            <p class="text-tabel teks-redup">Diusulkan</p>
            <p class="mt-1 text-[24px] font-semibold leading-8 text-mendekati">
                {{ \App\Support\Angka::format($jumlah['diusulkan'], 0) }}
            </p>
        </x-kartu>
        <x-kartu>
            <p class="text-tabel teks-redup">Draf</p>
            <p class="mt-1 text-[24px] font-semibold leading-8 text-redup">
                {{ \App\Support\Angka::format($jumlah['draf'], 0) }}
            </p>
        </x-kartu>
    </div>

    {{-- Tombol aksi massal --}}
    @if (\Illuminate\Support\Facades\Gate::any(['usulkan-indikator', 'tetapkan-indikator']))
        <x-kartu class="mb-4">
            <div class="flex flex-wrap items-center gap-2">
                @can('usulkan-indikator')
                    <form method="POST" action="{{ route('indikator.usulkan-semua') }}">
                        @csrf
                        <input type="hidden" name="tahun" value="{{ $tahun }}">
                        <button type="submit" class="tombol-netral" @disabled($jumlah['draf'] === 0)>
                            Usulkan semua draf ({{ $jumlah['draf'] }})
                        </button>
                    </form>
                @endcan

                @can('tetapkan-indikator')
                    <form method="POST" action="{{ route('indikator.tetapkan-semua') }}">
                        @csrf
                        <input type="hidden" name="tahun" value="{{ $tahun }}">
                        <button type="submit" class="tombol-primer" @disabled($jumlah['diusulkan'] === 0)>
                            Tetapkan semua yang diusulkan ({{ $jumlah['diusulkan'] }})
                        </button>
                    </form>
                @endcan
            </div>
        </x-kartu>
    @endif

    {{-- Penyaring --}}
    <x-kartu class="mb-4">
        <form method="GET" action="{{ route('indikator.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <div>
                <x-label untuk="tahun">Tahun</x-label>
                <select id="tahun" name="tahun" class="isian">
                    @foreach ($daftarTahun as $satu)
                        <option value="{{ $satu }}" @selected($satu === $tahun)>{{ $satu }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <x-label untuk="label">Label</x-label>
                <select id="label" name="label" class="isian">
                    <option value="">Semua label</option>
                    @foreach (App\Models\Indikator::LABEL as $satu)
                        <option value="{{ $satu }}" @selected(request('label') === $satu)>{{ $satu }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <x-label untuk="kelompok">Kelompok</x-label>
                <select id="kelompok" name="kelompok" class="isian">
                    <option value="">Semua kelompok</option>
                    @foreach ($kelompok as $satu)
                        <option value="{{ $satu->id }}" @selected((string) request('kelompok') === (string) $satu->id)>
                            {{ $satu->kode }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <x-label untuk="status">Status</x-label>
                <select id="status" name="status" class="isian">
                    <option value="">Semua status</option>
                    @foreach (App\Models\Indikator::STATUS as $satu)
                        <option value="{{ $satu }}" @selected(request('status') === $satu)>{{ ucfirst($satu) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <x-label untuk="cari">Cari kode, nama, atau program</x-label>
                <input id="cari" name="cari" type="search" class="isian" value="{{ request('cari') }}">
            </div>

            <div class="flex flex-wrap items-center gap-4 sm:col-span-2 lg:col-span-4">
                <label class="flex items-center gap-2 text-isi">
                    <input type="checkbox" name="tanpa_pj" value="1" class="kotak-centang"
                           @checked(request()->boolean('tanpa_pj'))>
                    <span>Hanya yang belum ada PJ</span>
                </label>
                <label class="flex items-center gap-2 text-isi">
                    <input type="checkbox" name="tanpa_target" value="1" class="kotak-centang"
                           @checked(request()->boolean('tanpa_target'))>
                    <span>Hanya yang belum ada target</span>
                </label>
            </div>

            <div class="flex items-end gap-2 lg:col-span-2">
                <button type="submit" class="tombol-primer">Terapkan</button>
                <a href="{{ route('indikator.index') }}" class="tombol-netral">Bersihkan</a>
            </div>
        </form>
    </x-kartu>

    {{-- Daftar --}}
    <x-kartu :judul="'Daftar indikator ('.$daftar->total().')'" :padat="true">
        @if ($daftar->isEmpty())
            <div class="kartu-isi">
                <x-tanpa-data pesan="Tidak ada indikator yang cocok dengan penyaring di atas." />
            </div>
        @else
            <div x-data="pilihBanyak">
            @if ($bisaAturPj)
                {{-- Tetapkan satu PJ untuk banyak indikator sekaligus. --}}
                <form id="form-pj" method="POST" action="{{ route('indikator.pj-massal') }}"
                      class="flex flex-wrap items-end gap-3 border-b border-garis bg-latar/60 px-4 py-3">
                    @csrf
                    <div class="min-w-[14rem] flex-1">
                        <x-label untuk="pegawai_id">PJ untuk indikator yang dicentang</x-label>
                        <select id="pegawai_id" name="pegawai_id" class="isian-kecil w-full" required>
                            <option value="">Pilih pegawai…</option>
                            @foreach ($pegawaiAktif as $p)
                                <option value="{{ $p->id }}">{{ $p->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-label untuk="cara">Cara</x-label>
                        <select id="cara" name="cara" class="isian-kecil">
                            <option value="tambah">Tambahkan sebagai PJ</option>
                            <option value="ganti">Ganti PJ lama</option>
                            <option value="lepas">Lepaskan dari PJ</option>
                        </select>
                    </div>
                    <button type="submit" class="tombol-primer tombol-kecil" x-bind:disabled="tanpaPilihan">Simpan PJ</button>
                    <p class="w-full text-tabel teks-redup sm:w-auto" x-text="teksJumlah">Centang indikator di tabel.</p>
                </form>
            @endif
            <div class="bungkus-tabel">
                <table class="tabel">
                    <thead>
                        <tr>
                            @if ($bisaAturPj)
                                <th scope="col" class="w-10">
                                    <input type="checkbox" class="kotak-centang" aria-label="Pilih semua di halaman ini"
                                           x-on:change="gantiSemua">
                                </th>
                            @endif
                            <th scope="col">Kode</th>
                            <th scope="col">Nama indikator</th>
                            <th scope="col">Label</th>
                            <th scope="col">Tipe input</th>
                            <th scope="col">Target</th>
                            <th scope="col">PJ</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daftar as $indikator)
                            <tr>
                                @if ($bisaAturPj)
                                    <td>
                                        <input type="checkbox" name="indikator[]" value="{{ $indikator->id }}" form="form-pj"
                                               class="kotak-centang" data-pilih x-on:change="hitung"
                                               aria-label="Pilih {{ $indikator->kode }}">
                                    </td>
                                @endif
                                <td class="whitespace-nowrap">
                                    <a href="{{ route('indikator.edit', $indikator) }}"
                                       class="font-medium text-primer hover:underline">{{ $indikator->kode }}</a>
                                </td>
                                <td>
                                    <p class="font-medium">{{ $indikator->nama }}</p>
                                    <p class="teks-redup">
                                        {{ $indikator->kelompok?->kode ?: 'Tanpa kelompok' }}
                                        @if ($indikator->jenis_pelayanan)
                                            &middot; {{ $indikator->jenis_pelayanan }}
                                        @endif
                                        @if ($indikator->profil)
                                            &middot; <span class="font-medium text-primer">Profil</span>
                                        @endif
                                    </p>
                                </td>
                                <td>
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($labelPerIndikator[$indikator->id] ?? [] as $label)
                                            <x-badge-label :label="$label" />
                                        @endforeach
                                    </div>
                                </td>
                                <td>{{ $indikator->tipeNama() }}</td>
                                <td class="whitespace-nowrap">
                                    @if ($indikator->target === null)
                                        <span class="badge-netral">Belum ada</span>
                                    @else
                                        @if ($indikator->operator === '<=')
                                            <span aria-label="paling besar">&le;</span>
                                        @endif
                                        {{ \App\Support\Angka::format($indikator->target) }}
                                        {{ $indikator->satuan }}
                                    @endif
                                </td>
                                <td>
                                    @if ($indikator->pj->isEmpty())
                                        <span class="badge-aksen">Belum ada PJ</span>
                                    @else
                                        {{ $indikator->pj->pluck('nama')->implode(', ') }}
                                    @endif
                                </td>
                                <td><x-badge-status :status="$indikator->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            </div>

            <div class="border-t border-garis px-4 py-3">
                {{ $daftar->links() }}
            </div>
        @endif
    </x-kartu>
</x-layouts.app>
