<x-layouts.app judul="Sasaran"
               :keterangan="'Sasaran tahunan untuk indikator kumulatif tahun '.$tahun.'.'">
    <x-slot:aksi>
        <form method="GET" action="{{ route('sasaran.index') }}" class="flex items-end gap-2">
            <div>
                <x-label untuk="tahun">Tahun</x-label>
                <select id="tahun" name="tahun" class="isian-kecil">
                    @foreach (($daftarTahun === [] ? [$tahun] : $daftarTahun) as $satu)
                        <option value="{{ $satu }}" @selected((int) $satu === $tahun)>{{ $satu }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="tombol-netral tombol-kecil">Tampilkan</button>
        </form>
    </x-slot:aksi>

    <div class="mb-4 kabar-info">
        <x-ikon nama="info" />
        <span>
            Angka boleh ditulis gaya Indonesia, mis. <strong>19.800</strong> untuk sembilan belas ribu delapan ratus.
            Semua baris disimpan sekaligus dengan satu tombol.
        </span>
    </div>

    <x-kartu :judul="'Indikator kumulatif ('.$daftar->count().')'" :padat="true">
        @if ($daftar->isEmpty())
            <div class="kartu-isi">
                <x-tanpa-data pesan="Belum ada indikator bertipe kumulatif pada tahun ini." />
            </div>
        @else
            <form method="POST" action="{{ route('sasaran.simpan') }}">
                @csrf

                <div class="bungkus-tabel">
                    <table class="tabel">
                        <thead>
                            <tr>
                                <th scope="col">Kode</th>
                                <th scope="col">Nama indikator</th>
                                <th scope="col">Kelompok</th>
                                <th scope="col">Sasaran riil</th>
                                <th scope="col">Sasaran DKK</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($daftar as $indikator)
                                <tr>
                                    <td class="whitespace-nowrap">
                                        <a href="{{ route('indikator.edit', $indikator) }}"
                                           class="font-medium text-primer hover:underline">{{ $indikator->kode }}</a>
                                    </td>
                                    <td>{{ $indikator->nama }}</td>
                                    <td>{{ $indikator->kelompok?->kode ?: '-' }}</td>
                                    <td>
                                        <label class="sr-only" for="riil-{{ $indikator->id }}">
                                            Sasaran riil {{ $indikator->kode }}
                                        </label>
                                        <input id="riil-{{ $indikator->id }}"
                                               name="sasaran[{{ $indikator->id }}][riil]" type="text"
                                               class="isian-kecil w-28" inputmode="numeric"
                                               value="{{ $indikator->sasaran_riil !== null ? \App\Support\Angka::format($indikator->sasaran_riil) : '' }}"
                                               @disabled(! $bisaUbah)>
                                    </td>
                                    <td>
                                        <label class="sr-only" for="dkk-{{ $indikator->id }}">
                                            Sasaran DKK {{ $indikator->kode }}
                                        </label>
                                        <input id="dkk-{{ $indikator->id }}"
                                               name="sasaran[{{ $indikator->id }}][dkk]" type="text"
                                               class="isian-kecil w-28" inputmode="numeric"
                                               value="{{ $indikator->sasaran_dkk !== null ? \App\Support\Angka::format($indikator->sasaran_dkk) : '' }}"
                                               @disabled(! $bisaUbah)>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($bisaUbah)
                    <div class="border-t border-garis px-4 py-3">
                        <button type="submit" class="tombol-primer">Simpan semua sasaran</button>
                    </div>
                @endif
            </form>
        @endif
    </x-kartu>
</x-layouts.app>
