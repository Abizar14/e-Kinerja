<x-layouts.app judul="Log aktivitas"
               keterangan="Catatan setiap perubahan data beserta nilai lama dan nilai baru.">

    <x-kartu class="mb-4">
        <form method="GET" action="{{ route('log.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <x-label untuk="objek">Jenis data</x-label>
                <select id="objek" name="objek" class="isian">
                    <option value="">Semua jenis data</option>
                    @foreach ($jenisObjek as $satu)
                        <option value="{{ $satu }}" @selected(request('objek') === $satu)>{{ $satu }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <x-label untuk="cari">Cari aksi, detail, atau username</x-label>
                <input id="cari" name="cari" type="search" class="isian" value="{{ request('cari') }}">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="tombol-primer">Terapkan</button>
                <a href="{{ route('log.index') }}" class="tombol-netral">Bersihkan</a>
            </div>
        </form>
    </x-kartu>

    <x-kartu :judul="'Catatan aktivitas ('.$daftar->total().')'" :padat="true">
        @if ($daftar->isEmpty())
            <div class="kartu-isi">
                <x-tanpa-data pesan="Tidak ada catatan yang cocok dengan penyaring di atas." />
            </div>
        @else
            <div class="bungkus-tabel">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th scope="col">Waktu</th>
                            <th scope="col">Pengguna</th>
                            <th scope="col">Aksi</th>
                            <th scope="col">Jenis data</th>
                            <th scope="col">Perubahan</th>
                            <th scope="col">IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daftar as $log)
                            <tr>
                                <td class="whitespace-nowrap">{{ $log->created_at?->format('d-m-Y H:i:s') }}</td>
                                <td>{{ $log->user?->username ?? 'sistem' }}</td>
                                <td class="font-medium">{{ $log->aksi }}</td>
                                <td>
                                    {{ $log->objek }}
                                    @if ($log->objek_id)
                                        <span class="teks-redup">#{{ $log->objek_id }}</span>
                                    @endif
                                </td>
                                <td>
                                    @php $detail = $log->detailArray(); @endphp
                                    @if ($detail === [])
                                        <span class="teks-redup">-</span>
                                    @else
                                        <ul class="space-y-0.5">
                                            @foreach ($detail as $kolom => $nilai)
                                                <li>
                                                    <span class="teks-redup">{{ $kolom }}:</span>
                                                    @if (is_array($nilai) && array_key_exists('lama', $nilai))
                                                        <span>{{ $nilai['lama'] ?? 'kosong' }}</span>
                                                        <span aria-hidden="true">&rarr;</span>
                                                        <span class="font-medium">{{ $nilai['baru'] ?? 'kosong' }}</span>
                                                    @else
                                                        <span>{{ is_array($nilai) ? json_encode($nilai, JSON_UNESCAPED_UNICODE) : $nilai }}</span>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">{{ $log->ip ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-garis px-4 py-3">
                {{ $daftar->links() }}
            </div>
        @endif
    </x-kartu>
</x-layouts.app>
