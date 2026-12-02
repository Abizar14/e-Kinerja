<header class="sticky top-0 z-20 border-b border-garis bg-kartu">
    <div class="flex min-h-[56px] flex-wrap items-center gap-3 px-4 py-2 sm:px-6">

        {{-- Tombol menu hanya untuk layar kecil. --}}
        <button type="button" class="tombol-netral tombol-kecil menu:hidden" x-on:click="ganti"
                aria-label="Buka menu">
            <x-ikon nama="menu" kelas="h-5 w-5" />
            <span>Menu</span>
        </button>

        <span class="badge-primer">Tahun {{ \App\Models\Setting::tahunAktif() }}</span>

        <div class="ml-auto flex items-center gap-3">
            <div class="hidden text-right sm:block">
                <p class="text-isi font-medium text-teks">{{ auth()->user()->namaTampil() }}</p>
                <p class="text-tabel teks-redup">{{ auth()->user()->peranTampil() }}</p>
            </div>

            <div class="relative" x-data="menuAkun" x-on:keydown.escape.window="tutup">
                <button type="button" class="tombol-netral tombol-kecil" x-on:click="ganti"
                        aria-haspopup="true">
                    <span>Akun</span>
                    <x-ikon nama="panah-bawah" kelas="h-3.5 w-3.5" />
                </button>

                <div x-bind:class="kelasPanel" x-on:click.outside="tutup"
                     class="absolute right-0 z-30 mt-1 w-56 rounded-kartu border border-garis bg-kartu p-2">
                    <div class="border-b border-garis px-2 pb-2 sm:hidden">
                        <p class="text-isi font-medium">{{ auth()->user()->namaTampil() }}</p>
                        <p class="text-tabel teks-redup">{{ auth()->user()->peranTampil() }}</p>
                    </div>

                    <p class="px-2 pt-2 text-tabel teks-redup">
                        Username: <span class="font-medium text-teks">{{ auth()->user()->username }}</span>
                    </p>

                    <a href="{{ route('sandi.form') }}" class="mt-2 block rounded-lg px-2 py-2 text-isi hover:bg-latar">
                        Ganti kata sandi
                    </a>

                    <form method="POST" action="{{ route('keluar') }}" class="mt-1">
                        @csrf
                        <button type="submit" class="w-full rounded-lg px-2 py-2 text-left text-isi text-kurang hover:bg-kurang-latar">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
