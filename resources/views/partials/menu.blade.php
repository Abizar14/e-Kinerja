@php
    use Illuminate\Support\Facades\Gate;

    $perluDicek = Gate::allows('lihat-cek-data')
        ? \App\Models\NamaBelumCocok::query()->belumSelesai()->count()
        : 0;

    $modul = request()->route('modul');
@endphp

<nav class="relative flex min-h-full flex-col px-3 pb-5 pt-4">

    <div class="relative mb-3 flex items-center justify-between px-2">
        <a href="{{ route('beranda') }}" class="flex min-w-0 items-center gap-3">
            <x-logo kelas="h-10 w-10" />
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-primer-terang">e-Kinerja</p>
                <p class="truncate text-isi font-semibold text-white">{{ \App\Models\Setting::namaPuskesmas() }}</p>
            </div>
        </a>

        {{-- Tombol tutup laci, hanya tampak di layar kecil. --}}
        <button type="button" class="rounded-lg p-2 text-white/70 hover:bg-white/10 hover:text-white menu:hidden"
                x-on:click="tutup" aria-label="Tutup menu">
            <x-ikon nama="silang" kelas="h-5 w-5" />
        </button>
    </div>

    <div class="relative space-y-0.5">
        <a href="{{ route('beranda') }}"
           class="menu-tautan {{ request()->routeIs('beranda') ? 'menu-aktif' : '' }}">
            <x-ikon nama="rumah" kelas="h-[18px] w-[18px]" />
            <span>Beranda</span>
        </a>

        <a href="{{ route('capaian.index') }}"
           class="menu-tautan {{ request()->routeIs('capaian.*') ? 'menu-aktif' : '' }}">
            <x-ikon nama="pena" kelas="h-[18px] w-[18px]" />
            <span>@can('isi-capaian') Input capaian bulanan @else Capaian bulanan @endcan</span>
        </a>

        <a href="{{ route('tautan.index') }}"
           class="menu-tautan {{ request()->routeIs('tautan.*') ? 'menu-aktif' : '' }}">
            <x-ikon nama="tautan" kelas="h-[18px] w-[18px]" />
            <span>Tautan pelaporan</span>
        </a>

        <p class="menu-judul">Kinerja</p>

        <a href="{{ route('rekap.spm') }}"
           class="menu-tautan {{ request()->routeIs('rekap.spm') ? 'menu-aktif' : '' }}">
            <x-ikon nama="stetoskop" kelas="h-[18px] w-[18px]" />
            <span>SPM</span>
        </a>

        <a href="{{ route('rekap.mutu') }}"
           class="menu-tautan {{ request()->routeIs('rekap.mutu') ? 'menu-aktif' : '' }}">
            <x-ikon nama="detak" kelas="h-[18px] w-[18px]" />
            <span>Indikator mutu</span>
        </a>

        <a href="{{ route('fase', 'pkp') }}"
           class="menu-tautan {{ request()->routeIs('fase') && $modul === 'pkp' ? 'menu-aktif' : '' }}">
            <x-ikon nama="grafik" kelas="h-[18px] w-[18px]" />
            <span>PKP</span>
            <span class="ml-auto whitespace-nowrap rounded-full bg-white/10 px-2 py-0.5 text-[10.5px] font-semibold text-white/60">Fase 2</span>
        </a>

        <p class="menu-judul">Anggaran</p>
        @foreach ([['bok', 'BOK', 'dompet'], ['pendapatan', 'Pendapatan', 'koin']] as [$kode, $nama, $ikon])
            <a href="{{ route('fase', $kode) }}"
               class="menu-tautan {{ request()->routeIs('fase') && $modul === $kode ? 'menu-aktif' : '' }}">
                <x-ikon :nama="$ikon" kelas="h-[18px] w-[18px]" />
                <span>{{ $nama }}</span>
                <span class="ml-auto whitespace-nowrap rounded-full bg-white/10 px-2 py-0.5 text-[10.5px] font-semibold text-white/60">Fase 3</span>
            </a>
        @endforeach

        <p class="menu-judul">Laporan</p>
        <a href="{{ route('fase', 'lokmin') }}"
           class="menu-tautan {{ request()->routeIs('fase') && $modul === 'lokmin' ? 'menu-aktif' : '' }}">
            <x-ikon nama="dokumen" kelas="h-[18px] w-[18px]" />
            <span>Bahan minilokakarya</span>
            <span class="ml-auto whitespace-nowrap rounded-full bg-white/10 px-2 py-0.5 text-[10.5px] font-semibold text-white/60">Fase 2</span>
        </a>

        @can('lihat-data')
            <p class="menu-judul">Data master</p>
            @foreach ([
                ['indikator.index', 'indikator.*', 'Indikator & target', 'target'],
                ['sasaran.index', 'sasaran.*', 'Sasaran', 'pengguna'],
                ['pegawai.index', 'pegawai.*', 'Pegawai & akun', 'papan-klip'],
                ['lokasi.index', 'lokasi.*', 'Posyandu & lokasi', 'peta'],
                ['kelompok.index', 'kelompok.*', 'Klaster & kelompok', 'lapisan'],
            ] as [$rute, $pola, $nama, $ikon])
                <a href="{{ route($rute) }}"
                   class="menu-tautan {{ request()->routeIs($pola) ? 'menu-aktif' : '' }}">
                    <x-ikon :nama="$ikon" kelas="h-[18px] w-[18px]" />
                    <span>{{ $nama }}</span>
                </a>
            @endforeach
        @endcan

        @if (Gate::allows('lihat-cek-data') || Gate::allows('lihat-log') || Gate::allows('kelola-pengaturan'))
            <p class="menu-judul">Admin</p>

            @can('lihat-cek-data')
                <a href="{{ route('cekdata.index') }}"
                   class="menu-tautan {{ request()->routeIs('cekdata.*') ? 'menu-aktif' : '' }}">
                    <x-ikon nama="bendera" kelas="h-[18px] w-[18px]" />
                    <span>Data perlu dicek</span>
                    @if ($perluDicek > 0)
                        <span class="ml-auto rounded-full bg-aksen px-2 py-0.5 text-[11px] font-bold text-sidebar-gelap">{{ $perluDicek }}</span>
                    @endif
                </a>
            @endcan

            @can('lihat-log')
                <a href="{{ route('log.index') }}"
                   class="menu-tautan {{ request()->routeIs('log.*') ? 'menu-aktif' : '' }}">
                    <x-ikon nama="riwayat" kelas="h-[18px] w-[18px]" />
                    <span>Log aktivitas</span>
                </a>
            @endcan

            @can('kelola-pengaturan')
                <a href="{{ route('pengaturan.edit') }}"
                   class="menu-tautan {{ request()->routeIs('pengaturan.*') ? 'menu-aktif' : '' }}">
                    <x-ikon nama="gerigi" kelas="h-[18px] w-[18px]" />
                    <span>Pengaturan</span>
                </a>
            @endcan
        @endif
    </div>

    <div class="relative mt-auto pt-6">
        <div class="flex items-start gap-2.5 rounded-xl bg-white/5 px-3 py-3 ring-1 ring-white/10">
            <x-ikon nama="perisai" kelas="mt-0.5 h-4 w-4 text-primer-terang" />
            <p class="text-[11.5px] leading-4 text-white/60">
                Tidak menyimpan data pasien perorangan.
            </p>
        </div>
    </div>
</nav>
