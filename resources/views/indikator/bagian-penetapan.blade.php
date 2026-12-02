@php
    use Illuminate\Support\Facades\Gate;

    $bisaUsulkan = Gate::allows('usulkan', $indikator);
    $bisaTetapkan = Gate::allows('tetapkan', $indikator);
    $bisaKembalikan = Gate::allows('kembalikan', $indikator);
@endphp

<x-kartu judul="Status penetapan">
    <div class="mb-3">
        <x-badge-status :status="$indikator->status" />
    </div>

    <ol class="mb-3 space-y-1 text-tabel teks-redup">
        <li>1. Draf &rarr; disiapkan Admin atau Tim Mutu.</li>
        <li>2. Diusulkan &rarr; diajukan ke Kepala Puskesmas.</li>
        <li>3. Ditetapkan &rarr; hanya Kepala Puskesmas.</li>
    </ol>

    @if ($indikator->status === 'ditetapkan')
        <dl class="mb-3 space-y-1 text-isi">
            <div class="flex justify-between gap-2">
                <dt class="teks-redup">Ditetapkan oleh</dt>
                <dd class="font-medium">{{ $indikator->penetap?->username ?? 'tidak tercatat' }}</dd>
            </div>
            <div class="flex justify-between gap-2">
                <dt class="teks-redup">Tanggal</dt>
                <dd>{{ $indikator->ditetapkan_pada?->format('d-m-Y H:i') ?? '-' }}</dd>
            </div>
        </dl>
    @endif

    @if ($indikator->catatan_status)
        <p class="mb-3 rounded-lg bg-latar px-3 py-2 text-tabel teks-redup">
            {{ $indikator->catatan_status }}
        </p>
    @endif

    @if ($indikator->targetWajib() && $indikator->target === null)
        <div class="mb-3 kabar-peringatan">
            <x-ikon nama="peringatan" />
            <span>Target masih kosong, jadi indikator ini belum dapat ditetapkan.</span>
        </div>
    @endif

    <div class="space-y-2">
        @if ($bisaUsulkan)
            <form method="POST" action="{{ route('indikator.usulkan', $indikator) }}">
                @csrf
                <button type="submit" class="tombol-netral w-full">Usulkan untuk ditetapkan</button>
            </form>
        @endif

        @if ($bisaTetapkan)
            <form method="POST" action="{{ route('indikator.tetapkan', $indikator) }}">
                @csrf
                <button type="submit" class="tombol-primer w-full">Tetapkan indikator</button>
            </form>
        @endif

        @if ($bisaKembalikan)
            <div x-data="kotakLipat" data-terbuka="{{ $errors->has('catatan') ? 'ya' : 'tidak' }}">
                <button type="button" class="tombol-bahaya w-full" x-on:click="ganti">
                    Kembalikan ke draf
                </button>

                <form method="POST" action="{{ route('indikator.kembalikan', $indikator) }}"
                      class="mt-2 space-y-2" x-bind:class="kelasIsi">
                    @csrf
                    <div>
                        <x-label untuk="catatan" :wajib="true">Catatan alasan</x-label>
                        <textarea id="catatan" name="catatan" rows="3" class="isian"
                                  placeholder="Contoh: target belum sesuai pedoman terbaru">{{ old('catatan') }}</textarea>
                        <x-salah untuk="catatan" />
                    </div>
                    <button type="submit" class="tombol-bahaya w-full">Kirim dan kembalikan ke draf</button>
                </form>
            </div>
        @endif

        @if (! $bisaUsulkan && ! $bisaTetapkan && ! $bisaKembalikan)
            <p class="text-tabel teks-redup">
                Tidak ada aksi penetapan yang dapat Anda lakukan pada status ini.
            </p>
        @endif
    </div>
</x-kartu>
