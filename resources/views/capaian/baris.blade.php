@php
    use App\Support\Angka;
    use App\Support\Rekap;

    $nama = 'capaian['.$indikator->id.']';
    $id = 'c'.$indikator->id;
    // SPM: angka satu bulan adalah jumlah orang, jadi dibandingkan dengan
    // sasaran setahun secara kumulatif, bukan dengan target per bulan.
    $kumulatif = $indikator->tipe_input === 'kumulatif_sasaran';
    $sasaran = (float) ($indikator->sasaran_riil ?? $indikator->sasaran_dkk);
    $sampaiBulanIni = $kumulatif && $baris?->pembilang !== null ? $kumulatifLalu + (float) $baris->pembilang : null;
    $status = $kumulatif ? null : Rekap::status($indikator, $baris?->nilai === null ? null : (float) $baris->nilai);
    $tercapai = $status === null ? null : $status === 'tercapai';
    // Jawaban Ya/Tidak dari angka tersimpan (angka impor Excel hanya punya persen).
    $jawabanYaTidak = null;
    if ($indikator->ya_tidak && $baris !== null) {
        $angkaYt = $baris->pembilang !== null && (float) $baris->penyebut > 0
            ? (float) $baris->pembilang / (float) $baris->penyebut * 100
            : ($baris->nilai === null ? null : (float) $baris->nilai);
        $jawabanYaTidak = match (true) {
            $angkaYt === null => null,
            $angkaYt >= 100 => 'ya',
            $angkaYt <= 0 => 'tidak',
            default => null,
        };
    }
@endphp

<tr>
    <td class="whitespace-nowrap font-medium">{{ $indikator->kode }}</td>

    <td class="min-w-[16rem]">
        <p class="font-medium">{{ $indikator->nama }}</p>
        <p class="text-tabel teks-redup">
            {{ $indikator->ya_tidak ? 'Jawaban Ya/Tidak' : $indikator->tipeNama() }}
            @if ($indikator->satuan && ! $indikator->ya_tidak)
                &middot; satuan {{ $indikator->satuan }}
            @endif
        </p>
        <x-cara-hitung :indikator="$indikator" />
    </td>

    <td class="whitespace-nowrap">
        {{ $indikator->teksTarget() }}
    </td>

    {{-- Kolom isian, bentuknya mengikuti tipe indikator. --}}
    <td>
        @if (! $bolehIsi)
            {{-- Hanya menampilkan angka yang sudah ada. --}}
            @if ($indikator->ya_tidak)
                <p>{{ ['ya' => 'Ya, terlaksana', 'tidak' => 'Tidak terlaksana'][$jawabanYaTidak] ?? '-' }}</p>
            @elseif ($indikator->tipe_input === 'rasio_bulanan')
                <p>{{ Angka::format($baris?->pembilang) }} / {{ Angka::format($baris?->penyebut) }}</p>
            @else
                <p>{{ Angka::format($baris?->nilai) }}</p>
            @endif
        @elseif ($indikator->ya_tidak)
            {{-- Terlaksana atau tidak: disimpan sebagai 1/1 atau 0/1. --}}
            @php $terpilihYt = old($nama.'.ya_tidak', $jawabanYaTidak ?? ''); @endphp
            <x-label :untuk="$id.'-ya-tidak'" class="sr-only">Terlaksana {{ $indikator->kode }}</x-label>
            <select id="{{ $id }}-ya-tidak" name="{{ $nama }}[ya_tidak]" class="isian-kecil w-48">
                <option value="">Belum diisi</option>
                <option value="ya" @selected($terpilihYt === 'ya')>Ya, terlaksana</option>
                <option value="tidak" @selected($terpilihYt === 'tidak')>Tidak terlaksana</option>
            </select>
            <p class="mt-1 text-tabel teks-redup">Ya = 100%, Tidak = 0%.{{ $indikator->pembilang_ket ? ' '.$indikator->pembilang_ket.'.' : '' }}</p>
        @elseif ($indikator->tipe_input === 'rasio_bulanan')
            <div class="flex items-center gap-1.5">
                <div>
                    <x-label :untuk="$id.'-pembilang'" class="sr-only">Pembilang {{ $indikator->kode }}</x-label>
                    <input id="{{ $id }}-pembilang" name="{{ $nama }}[pembilang]" type="text"
                           class="isian-kecil w-24" inputmode="decimal"
                           value="{{ old($nama.'.pembilang', Angka::format($baris?->pembilang, null, '')) }}"
                           placeholder="{{ $indikator->pembilang_ket ?: 'pembilang' }}">
                </div>
                <span aria-hidden="true" class="teks-redup">/</span>
                <div>
                    <x-label :untuk="$id.'-penyebut'" class="sr-only">Penyebut {{ $indikator->kode }}</x-label>
                    @if ($indikator->penyebut_tetap !== null)
                        {{-- Penyebut sudah ditentukan Tim Mutu; tidak dikirim, diisi di server. --}}
                        <input id="{{ $id }}-penyebut" type="text" readonly tabindex="-1"
                               class="isian-kecil w-24 cursor-not-allowed bg-latar font-semibold text-redup"
                               value="{{ Angka::format($baris?->penyebut ?? $indikator->penyebut_tetap) }}"
                               title="Penyebut tetap, ditentukan Tim Mutu" aria-describedby="{{ $id }}-tetap">
                    @else
                        <input id="{{ $id }}-penyebut" name="{{ $nama }}[penyebut]" type="text"
                               class="isian-kecil w-24" inputmode="decimal"
                               value="{{ old($nama.'.penyebut', Angka::format($baris?->penyebut, null, '')) }}"
                               placeholder="{{ $indikator->penyebut_ket ?: 'penyebut' }}">
                    @endif
                </div>
            </div>
            @if ($indikator->penyebut_tetap !== null)
                <p id="{{ $id }}-tetap" class="mt-1 flex items-center gap-1 text-tabel teks-redup">
                    <x-ikon nama="kunci" kelas="h-3 w-3" />
                    Penyebut tetap {{ Angka::format($indikator->penyebut_tetap) }}{{ $indikator->penyebut_ket ? ' ('.$indikator->penyebut_ket.')' : '' }}, cukup isi pembilang.
                </p>
            @endif
            @if ($indikator->sifat === 'kumulatif')
                <p class="mt-1 text-tabel teks-redup">
                    Kumulatif: isi jumlah sejak Januari sampai bulan ini.
                    @if ($terakhirLalu ?? null)
                        {{ \App\Support\Bulan::nama((int) $terakhirLalu->bulan) }}: {{ Angka::persen($terakhirLalu->nilai) }}
                    @endif
                </p>
            @endif
        @elseif ($indikator->tipe_input === 'kumulatif_sasaran')
            @php
                // Penyebut indikator kumulatif adalah sasaran setahun (dari
                // Sasaran/Excel), jadi tidak diisi PJ setiap bulan.
                $sasaranTampil = $indikator->pkp_sasaran ?? ($sasaran > 0 ? $sasaran : null);
                $targetPkp = $indikator->pkp_jalur ? ($indikator->pkp_target ?? $indikator->target) : null;
                $tPkp = $indikator->pkp_target_abs
                    ?? ($sasaranTampil !== null && $targetPkp !== null ? $sasaranTampil * $targetPkp / 100 : null);
            @endphp
            <div class="flex items-center gap-1.5">
                <div>
                    <x-label :untuk="$id.'-pembilang'" class="sr-only">Jumlah layanan {{ $indikator->kode }}</x-label>
                    <input id="{{ $id }}-pembilang" name="{{ $nama }}[pembilang]" type="text"
                           class="isian-kecil w-24" inputmode="decimal"
                           value="{{ old($nama.'.pembilang', Angka::format($baris?->pembilang, null, '')) }}"
                           placeholder="jumlah">
                </div>
                <span aria-hidden="true" class="teks-redup">/</span>
                <div>
                    <x-label :untuk="$id.'-sasaran'" class="sr-only">Sasaran setahun {{ $indikator->kode }}</x-label>
                    <input id="{{ $id }}-sasaran" type="text" readonly tabindex="-1"
                           class="isian-kecil w-24 cursor-not-allowed bg-latar font-semibold text-redup"
                           value="{{ $sasaranTampil === null ? 'belum ada' : Angka::format($sasaranTampil) }}"
                           title="Sasaran setahun (penyebut), diisi Tim Mutu">
                </div>
            </div>
            <p class="mt-1 text-tabel teks-redup">
                @if ($sasaranTampil === null)
                    <span class="text-kurang">Sasaran setahun belum diisi Tim Mutu.</span>
                @else
                    Penyebut = sasaran setahun{{ $tPkp !== null && $targetPkp !== null && (float) $targetPkp != 100.0 ? ', target PKP '.Angka::persen($targetPkp).' = '.Angka::format(round($tPkp, 2)) : '' }}.
                @endif
                Isi jumlah bulan ini saja. Sampai bulan lalu: {{ Angka::format($kumulatifLalu, 0) }}
            </p>
        @else
            {{-- Skor manajemen 0/4/7/10, keterangan tiap tingkat dari Excel PKP. --}}
            @php
                $pilihan = $indikator->pilihanSkor();
                $terpilih = old($nama.'.nilai', $baris?->nilai === null ? '' : (string) (int) $baris->nilai);
            @endphp
            <x-label :untuk="$id.'-nilai'" class="sr-only">Skor {{ $indikator->kode }}</x-label>
            <select id="{{ $id }}-nilai" name="{{ $nama }}[nilai]" class="isian-kecil w-full max-w-[22rem]">
                <option value="">Belum dinilai</option>
                @foreach ($pilihan as $skor => $teks)
                    <option value="{{ $skor }}" @selected((string) $terpilih === (string) $skor)>{{ $skor }}{{ $teks !== '' ? ' – '.\Illuminate\Support\Str::limit($teks, 90) : '' }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-tabel teks-redup">Pilih skor sesuai kondisi bulan ini. Unggah berkas bukti di kolom sebelah, atau tulis nama dokumen/tautannya di analisa.</p>
        @endif
    </td>

    {{-- Hasil hitung terakhir yang tersimpan. --}}
    <td class="whitespace-nowrap">
        @if ($indikator->tipe_input === 'rasio_bulanan' && $baris?->penyebut !== null && (float) $baris->penyebut == 0.0)
            {{-- PRD F1.1: penyebut 0 bukan kesalahan, hanya tidak ada sasaran. --}}
            <span class="teks-redup">Tidak ada sasaran bulan ini</span>
        @elseif ($kumulatif && $sampaiBulanIni !== null)
            <span class="font-medium">{{ Angka::format($baris->pembilang, 0) }} orang</span>
            <p class="mt-1 text-tabel teks-redup">
                Sampai bulan ini: {{ Angka::format($sampaiBulanIni, 0) }}
                @if ($sasaran > 0)
                    dari sasaran {{ Angka::format($sasaran, 0) }}
                    ({{ Angka::persen(round($sampaiBulanIni / $sasaran * 100, 2)) }})
                @endif
            </p>
        @elseif ($baris?->nilai === null)
            <span class="teks-redup">Belum ada</span>
        @elseif ($indikator->tipe_input === 'rasio_bulanan')
            <span class="font-medium">{{ Angka::persen($baris->nilai) }}</span>
        @else
            <span class="font-medium">{{ Angka::format($baris->nilai) }}</span>
        @endif

        <x-badge-capaian :status="$status" class="mt-1" teks-kurang="Di bawah target" />
    </td>

    {{-- Analisa dan rencana tindak lanjut. --}}
    <td class="min-w-[18rem]">
        @if ($bolehIsi)
            <x-label :untuk="$id.'-analisa'" class="sr-only">Analisa {{ $indikator->kode }}</x-label>
            <textarea id="{{ $id }}-analisa" name="{{ $nama }}[analisa]" rows="2"
                      class="isian-kecil w-full" placeholder="Analisa penyebab">{{ old($nama.'.analisa', $baris?->analisa) }}</textarea>

            <x-label :untuk="$id.'-rtl'" class="sr-only">Rencana tindak lanjut {{ $indikator->kode }}</x-label>
            <textarea id="{{ $id }}-rtl" name="{{ $nama }}[rtl]" rows="2"
                      class="isian-kecil mt-1 w-full" placeholder="Rencana tindak lanjut">{{ old($nama.'.rtl', $baris?->rtl) }}</textarea>

            @if ($tercapai === false && (! $baris?->analisa || ! $baris?->rtl))
                <p class="mt-1 text-tabel text-kurang">Wajib diisi karena capaian di bawah target.</p>
            @endif
        @else
            <p class="text-tabel">{{ $baris?->analisa ?: '-' }}</p>
            <p class="mt-1 text-tabel teks-redup">{{ $baris?->rtl ?: '-' }}</p>
        @endif

        @include('capaian.bukti', ['bukti' => $bukti ?? collect(), 'nama' => $nama, 'id' => $id, 'bolehIsi' => $bolehIsi, 'kode' => $indikator->kode, 'indikatorId' => $indikator->id])
    </td>

    <td class="min-w-[14rem]">
        @if ($baris === null)
            <span class="badge-netral">Belum diisi</span>
        @elseif ($baris->status === 'terverifikasi')
            <span class="badge-tercapai"><x-ikon nama="centang" kelas="h-3.5 w-3.5" />Terverifikasi</span>
            <p class="mt-1 text-tabel teks-redup">oleh {{ $baris->pemeriksa?->namaTampil() ?? '-' }}</p>

            @if ($bisaVerifikasi ?? false)
                {{-- Buka kunci wajib beralasan (PRD R8). Formnya di luar tabel,
                     dihubungkan lewat atribut form karena form tidak boleh bersarang. --}}
                <details class="mt-2">
                    <summary class="text-tabel font-medium text-primer hover:underline">Buka kunci</summary>
                    <x-label :untuk="'alasan-'.$baris->id" class="sr-only">Alasan membuka kunci {{ $indikator->kode }}</x-label>
                    <input id="alasan-{{ $baris->id }}" name="catatan" form="buka-{{ $baris->id }}" type="text"
                           class="isian-kecil mt-2 w-full" maxlength="300" required
                           placeholder="Alasan (wajib), mis. penyebut salah">
                    <button type="submit" form="buka-{{ $baris->id }}" class="tombol-netral tombol-kecil mt-2">
                        Buka kunci
                    </button>
                </details>
            @endif
        @elseif ($baris->dikembalikan())
            <span class="badge-kurang"><x-ikon nama="silang" kelas="h-3.5 w-3.5" />Dikembalikan</span>
            <p class="mt-1 text-tabel text-kurang">Alasan: {{ $baris->catatan_verifikasi }}</p>
            <p class="mt-1 text-tabel teks-redup">Perbaiki lalu simpan ulang.</p>
        @else
            <span class="badge-aksen">Terkirim</span>
            <p class="mt-1 text-tabel teks-redup">oleh {{ $baris->pengisi?->namaTampil() ?? '-' }}</p>

            @if ($bisaVerifikasi ?? false)
                <a href="{{ route('capaian.periksa', $baris) }}" class="tombol-netral tombol-kecil mt-2">Periksa</a>
            @endif
        @endif

        @if ($baris?->catatan_verifikasi && ! $baris->dikembalikan())
            <p class="mt-1 text-tabel teks-redup">Catatan Tim Mutu: {{ $baris->catatan_verifikasi }}</p>
        @endif
    </td>
</tr>
