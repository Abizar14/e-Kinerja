@props(['indikator', 'terbuka' => false])

{{--
    Definisi operasional dan cara menghitung satu indikator, dilipat di
    bawah nama indikator. Isinya dari kolom definisi, keterangan pembilang,
    dan keterangan penyebut (diimpor dari Excel PKP atau diisi Tim Mutu).
--}}
@php
    use App\Support\Angka;

    $ind = $indikator;
    $definisi = trim((string) $ind->definisi);
    $pembilang = trim((string) $ind->pembilang_ket);
    $penyebut = trim((string) $ind->penyebut_ket);
    // Excel kadang sudah menulis pengalinya, mis. "x 100%" atau "x 1000".
    $adaPengali = preg_match('/[x×*]\s*[\d.,]+|per\s*[\d.,]{3,}/iu', $penyebut.' '.$pembilang) === 1;
    $persen = $ind->satuan === '%' || $ind->tipe_input === 'kumulatif_sasaran';
    $sasaran = $ind->sasaran_riil ?? $ind->sasaran_dkk;
    $kosong = $definisi === '' && $pembilang === '' && $penyebut === '' && $ind->tipe_input !== 'skor' && ! $ind->ya_tidak;
@endphp

<details {{ $attributes->merge(['class' => 'mt-1 max-w-prose text-tabel']) }} @if ($terbuka) open @endif>
    <summary class="cursor-pointer select-none font-medium text-primer-tua print:hidden">
        Definisi &amp; cara hitung
    </summary>

    <div class="mt-1.5 space-y-1.5 rounded-lg border border-garis bg-latar px-3 py-2 font-normal text-teks">
        @if ($definisi !== '')
            <p class="whitespace-pre-line"><span class="font-semibold">Definisi operasional:</span> {{ $definisi }}</p>
        @endif

        @if ($ind->tipe_input === 'skor')
            <p><span class="font-semibold">Cara menilai:</span> pilih satu skor sesuai keadaan bulan itu. Skor variabel = skor bulan terakhir yang diisi.</p>
            <ul class="space-y-0.5 pl-3">
                @foreach ($ind->pilihanSkor() as $skor => $teks)
                    <li><span class="font-semibold">{{ $skor }}</span> = {{ $teks ?: '-' }}</li>
                @endforeach
            </ul>
        @elseif ($ind->ya_tidak)
            <p><span class="font-semibold">Cara menilai:</span> pilih <em>Ya</em> bila kegiatan terlaksana pada bulan itu (dihitung 100%), <em>Tidak</em> bila tidak terlaksana (0%).</p>
            @if ($pembilang !== '')
                <p><span class="font-semibold">Yang dinilai:</span> {{ $pembilang }}</p>
            @endif
        @elseif ($ind->tipe_input === 'kumulatif_sasaran')
            <p>
                <span class="font-semibold">Rumus:</span>
                capaian = jumlah sejak Januari &divide; sasaran setahun{{ $adaPengali ? ', dikali sesuai keterangan' : ' × 100%' }}
            </p>
            <p><span class="font-semibold">Diisi tiap bulan:</span> {{ $pembilang !== '' ? $pembilang : 'jumlah '.($ind->satuan ?: 'sasaran').' yang dilayani pada bulan itu' }}</p>
            <p>
                <span class="font-semibold">Sasaran setahun:</span>
                {{ $penyebut !== '' ? $penyebut : 'sasaran indikator' }}
                <span class="teks-redup">({{ $sasaran !== null ? 'angka sasaran '.Angka::format($sasaran) : 'angka sasaran belum diisi' }})</span>
            </p>
        @else
            <p>
                <span class="font-semibold">Rumus:</span>
                capaian = pembilang &divide; penyebut{{ $adaPengali ? ', dikali sesuai keterangan' : ($persen ? ' × 100%' : '') }}
            </p>
            @unless ($kosong)
            <p><span class="font-semibold">Pembilang:</span> {{ $pembilang !== '' ? $pembilang : 'belum dijelaskan' }}</p>
            <p>
                <span class="font-semibold">Penyebut:</span>
                {{ $penyebut !== '' ? $penyebut : ($ind->penyebut_tetap !== null ? 'angka tetap' : 'belum dijelaskan') }}
                @if ($ind->penyebut_tetap !== null)
                    <span class="teks-redup">(tetap {{ Angka::format($ind->penyebut_tetap) }})</span>
                @endif
            </p>
            @endunless
        @endif

        @if ($ind->target !== null)
            <p><span class="font-semibold">Target:</span> {{ $ind->teksTarget() }}{{ $ind->operator === '<=' ? ' (makin kecil makin baik)' : '' }}</p>
        @endif

        @if ($kosong)
            <p class="teks-redup">
                Definisi dan cara hitung indikator ini belum diisi.
                @can('kelola-indikator')
                    <a href="{{ route('indikator.edit', $ind) }}" class="font-semibold text-primer-tua underline">Lengkapi</a>
                @else
                    Minta Tim Mutu melengkapinya.
                @endcan
            </p>
        @endif
    </div>
</details>
