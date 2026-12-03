<x-layouts.tamu judul="Masuk">
    <div class="kartu p-6 sm:p-8">
        <span class="chip-ikon mb-4 bg-primer-muda text-primer">
            <x-ikon nama="tambah-medis" kelas="h-5 w-5" />
        </span>

        <h2 class="text-[22px] font-bold text-teks">Masuk ke aplikasi</h2>
        <p class="mb-5 mt-1 text-isi teks-redup">Gunakan username dan kata sandi dari Admin.</p>

        <div class="mb-4">
            <x-kabar />
        </div>

        <form method="POST" action="{{ route('masuk') }}" class="space-y-4">
            @csrf

            <div>
                <x-label untuk="username" :wajib="true">Username</x-label>
                <div class="relative">
                    <x-ikon nama="pengguna" kelas="pointer-events-none absolute left-3 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-redup" />
                    <input id="username" name="username" type="text" class="isian pl-10" required autofocus
                           autocomplete="username" value="{{ old('username') }}">
                </div>
            </div>

            <div>
                <x-label untuk="password" :wajib="true">Kata sandi</x-label>
                <div class="relative">
                    <x-ikon nama="kunci" kelas="pointer-events-none absolute left-3 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-redup" />
                    <input id="password" name="password" type="password" class="isian pl-10" required
                           autocomplete="current-password">
                </div>
            </div>

            <label class="flex items-center gap-2 text-isi">
                <input type="checkbox" name="ingat" value="1" class="kotak-centang">
                <span>Ingat saya di perangkat ini</span>
            </label>

            <button type="submit" class="tombol-primer w-full py-3">
                Masuk
                <x-ikon nama="panah-kanan" kelas="h-4 w-4" />
            </button>
        </form>
    </div>
</x-layouts.tamu>
