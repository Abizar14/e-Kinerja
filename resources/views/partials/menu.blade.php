@php
    use Illuminate\Support\Facades\Gate;

    $perluDicek = Gate::allows('lihat-cek-data')
        ? \App\Models\NamaBelumCocok::query()->belumSelesai()->count()
        : 0;
@endphp

<nav class="flex min-h-full flex-col px-3 pb-6 pt-4">

    <div class="mb-4 flex items-center justify-between px-3">
        <div class="flex min-w-0 items-center gap-2.5">
            <x-logo kelas="h-9 w-9" />
            <div class="min-w-0">
                <p class="text-[13px] font-semibold uppercase tracking-wide text-white/70">e-Kinerja</p>
                <p class="text-isi truncate font-semibold text-white">{{ \App\Models\Setting::namaPuskesmas() }}</p>
            </div>
        </div>

        {{-- Tombol tutup laci, hanya tampak di layar kecil. --}}
        <button type="button" class="tombol-netral tombol-kecil menu:hidden" x-on:click="tutup">
            Tutup
        </button>
    </div>

    <a href="{{ route('beranda') }}"
       class="menu-tautan {{ request()->routeIs('beranda') ? 'menu-aktif' : '' }}">
        Beranda
    </a>

    <a href="{{ route('capaian.index') }}"
       class="menu-tautan {{ request()->routeIs('capaian.*') ? 'menu-aktif' : '' }}">
        <span>@can('isi-capaian') Input capaian bulanan @else Capaian bulanan @endcan</span>
    </a>

    <p class="menu-judul">Kinerja</p>

    {{-- Rekap SPM dan mutu sudah dibangun di Fase 1. --}}
    @foreach ([['rekap.spm', 'SPM', 'bg-spm'], ['rekap.mutu', 'Indikator mutu', 'bg-mutu']] as [$rute, $nama, $warna])
        <a href="{{ route($rute) }}"
           class="menu-tautan {{ request()->routeIs($rute) ? 'menu-aktif' : '' }}">
            <span class="titik {{ $warna }}" aria-hidden="true"></span>
            <span>{{ $nama }}</span>
        </a>
    @endforeach

    <a href="{{ route('fase', 'pkp') }}"
       class="menu-tautan {{ request()->routeIs('fase') && request()->route('modul') === 'pkp' ? 'menu-aktif' : '' }}">
        <span class="titik bg-pkp" aria-hidden="true"></span>
        <span>PKP</span>
        <span class="badge-netral ml-auto">Fase 2</span>
    </a>

    <p class="menu-judul">Anggaran</p>
    @foreach ([['bok', 'BOK', 'bg-bok'], ['pendapatan', 'Pendapatan', 'bg-bok']] as [$kode, $nama, $warna])
        <a href="{{ route('fase', $kode) }}"
           class="menu-tautan {{ request()->routeIs('fase') && request()->route('modul') === $kode ? 'menu-aktif' : '' }}">
            <span class="titik {{ $warna }}" aria-hidden="true"></span>
            <span>{{ $nama }}</span>
            <span class="badge-netral ml-auto">Fase 3</span>
        </a>
    @endforeach

    <p class="menu-judul">Laporan</p>
    <a href="{{ route('fase', 'lokmin') }}"
       class="menu-tautan {{ request()->routeIs('fase') && request()->route('modul') === 'lokmin' ? 'menu-aktif' : '' }}">
        <span>Bahan minilokakarya</span>
        <span class="badge-netral ml-auto">Fase 2</span>
    </a>

    @can('lihat-data')
        <p class="menu-judul">Data master</p>
        <a href="{{ route('indikator.index') }}"
           class="menu-tautan {{ request()->routeIs('indikator.*') ? 'menu-aktif' : '' }}">Indikator &amp; target</a>
        <a href="{{ route('sasaran.index') }}"
           class="menu-tautan {{ request()->routeIs('sasaran.*') ? 'menu-aktif' : '' }}">Sasaran</a>
        <a href="{{ route('pegawai.index') }}"
           class="menu-tautan {{ request()->routeIs('pegawai.*') ? 'menu-aktif' : '' }}">Pegawai &amp; akun</a>
        <a href="{{ route('lokasi.index') }}"
           class="menu-tautan {{ request()->routeIs('lokasi.*') ? 'menu-aktif' : '' }}">Posyandu &amp; lokasi</a>
        <a href="{{ route('kelompok.index') }}"
           class="menu-tautan {{ request()->routeIs('kelompok.*') ? 'menu-aktif' : '' }}">Klaster &amp; kelompok</a>
    @endcan

    @if (Gate::allows('lihat-cek-data') || Gate::allows('lihat-log') || Gate::allows('kelola-pengaturan'))
        <p class="menu-judul">Admin</p>

        @can('lihat-cek-data')
            <a href="{{ route('cekdata.index') }}"
               class="menu-tautan {{ request()->routeIs('cekdata.*') ? 'menu-aktif' : '' }}">
                <span>Data perlu dicek</span>
                @if ($perluDicek > 0)
                    <span class="badge-aksen ml-auto">{{ $perluDicek }}</span>
                @endif
            </a>
        @endcan

        @can('lihat-log')
            <a href="{{ route('log.index') }}"
               class="menu-tautan {{ request()->routeIs('log.*') ? 'menu-aktif' : '' }}">Log aktivitas</a>
        @endcan

        @can('kelola-pengaturan')
            <a href="{{ route('pengaturan.edit') }}"
               class="menu-tautan {{ request()->routeIs('pengaturan.*') ? 'menu-aktif' : '' }}">Pengaturan</a>
        @endcan
    @endif

    <p class="mt-auto px-3 pt-6 text-[11px] text-white/50">
        Tidak menyimpan data pasien perorangan.
    </p>
</nav>
