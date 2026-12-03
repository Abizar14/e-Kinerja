<x-layouts.app judul="Salin indikator antar tahun"
               keterangan="Hasil salinan selalu berstatus draf dan sasarannya dikosongkan.">
    <x-slot:aksi>
        <a href="{{ route('indikator.index') }}" class="tombol-netral">Kembali</a>
    </x-slot:aksi>

    <div class="max-w-xl space-y-4">
        <div class="kabar-info">
            <x-ikon nama="info" />
            <div>
                <p class="font-medium">Yang terjadi saat menyalin</p>
                <ul class="mt-1 list-inside list-disc">
                    <li>Hanya indikator yang masih aktif yang disalin.</li>
                    <li>Label dan PJ ikut disalin; PJ yang sudah nonaktif dilewati.</li>
                    <li>Sasaran riil dan sasaran DKK dikosongkan.</li>
                    <li>Kode yang sudah ada di tahun tujuan dilewati, data lama tidak tertimpa.</li>
                </ul>
            </div>
        </div>

        <x-kartu judul="Pilih tahun">
            <form method="POST" action="{{ route('indikator.salin-tahun.jalan') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @csrf

                <div>
                    <x-label untuk="dari" :wajib="true">Tahun sumber</x-label>
                    <input id="dari" name="dari" type="number" class="isian" required min="2000" max="2100"
                           value="{{ old('dari', $dari) }}">
                    <x-salah untuk="dari" />
                </div>

                <div>
                    <x-label untuk="ke" :wajib="true">Tahun tujuan</x-label>
                    <input id="ke" name="ke" type="number" class="isian" required min="2000" max="2100"
                           value="{{ old('ke', $ke) }}">
                    <x-salah untuk="ke" />
                </div>

                <div class="sm:col-span-2">
                    <button type="submit" class="tombol-primer">Salin indikator</button>
                </div>
            </form>
        </x-kartu>

        <x-kartu judul="Tahun yang sudah punya indikator">
            @if ($tahunAda === [])
                <x-tanpa-data pesan="Belum ada indikator sama sekali." />
            @else
                <div class="flex flex-wrap gap-2">
                    @foreach ($tahunAda as $satu)
                        <a href="{{ route('indikator.index', ['tahun' => $satu]) }}" class="badge-primer">{{ $satu }}</a>
                    @endforeach
                </div>
            @endif
        </x-kartu>
    </div>
</x-layouts.app>
