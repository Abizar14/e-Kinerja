@php
    $pengguna = auth()->user();
    $nama = $pengguna->namaTampil();

    // Inisial untuk avatar, mis. "Uji Tim Mutu" -> "UT".
    $inisial = collect(preg_split('/\s+/', trim($nama)))
        ->filter()
        ->take(2)
        ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
        ->implode('');
@endphp

<header class="topbar print:hidden">
    <div class="flex min-h-[64px] flex-wrap items-center gap-3 px-4 py-2 sm:px-6">

        {{-- Tombol menu hanya untuk layar kecil. --}}
        <button type="button" class="tombol-netral tombol-kecil menu:hidden" x-on:click="ganti"
                aria-label="Buka menu">
            <x-ikon nama="menu" kelas="h-5 w-5" />
            <span>Menu</span>
        </button>

        <span class="badge-primer gap-1.5 px-3 py-1">
            <x-ikon nama="kalender" kelas="h-3.5 w-3.5" />
            Tahun {{ \App\Models\Setting::tahunAktif() }}
        </span>

        <span class="hidden items-center gap-1.5 text-tabel teks-redup lg:inline-flex">
            <x-ikon nama="jam" kelas="h-3.5 w-3.5" />
            {{ \App\Support\Dasbor::sekarang()->translatedFormat('l, j F Y') }}
        </span>

        <div class="ml-auto flex items-center gap-3">
            <div class="relative" x-data="menuAkun" x-on:keydown.escape.window="tutup" x-on:click.outside="tutup">
                <button type="button" x-on:click="ganti" aria-haspopup="true"
                        class="flex items-center gap-2.5 rounded-xl py-1 pl-1 pr-2 transition hover:bg-primer-muda/60">
                    <span class="avatar">{{ $inisial ?: 'U' }}</span>
                    <span class="hidden text-left sm:block">
                        <span class="block text-isi font-semibold leading-5 text-teks">{{ $nama }}</span>
                        <span class="block text-[12px] leading-4 teks-redup">{{ $pengguna->peranTampil() }}</span>
                    </span>
                    <span class="text-tabel font-medium teks-redup sm:hidden">Akun</span>
                    <x-ikon nama="panah-bawah" kelas="h-4 w-4 text-redup" />
                </button>

                <div x-bind:class="kelasPanel"
                     class="absolute right-0 z-30 mt-2 w-64 overflow-hidden rounded-kartu border border-garis bg-kartu shadow-angkat">
                    <div class="flex items-center gap-3 border-b border-garis bg-primer-muda/50 px-4 py-3">
                        <span class="avatar">{{ $inisial ?: 'U' }}</span>
                        <div class="min-w-0">
                            <p class="truncate text-isi font-semibold">{{ $nama }}</p>
                            <p class="truncate text-tabel teks-redup">{{ $pengguna->peranTampil() }}</p>
                        </div>
                    </div>

                    <div class="p-2">
                        <p class="px-2 pb-1 pt-1 text-tabel teks-redup">
                            Username: <span class="font-medium text-teks">{{ $pengguna->username }}</span>
                        </p>

                        <a href="{{ route('sandi.form') }}"
                           class="flex items-center gap-2.5 rounded-lg px-2 py-2 text-isi hover:bg-latar">
                            <x-ikon nama="kunci" kelas="h-4 w-4 text-redup" />
                            Ganti kata sandi
                        </a>

                        <form method="POST" action="{{ route('keluar') }}">
                            @csrf
                            <button type="submit"
                                    class="flex w-full items-center gap-2.5 rounded-lg px-2 py-2 text-left text-isi text-kurang hover:bg-kurang-latar">
                                <x-ikon nama="pintu-keluar" kelas="h-4 w-4" />
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
