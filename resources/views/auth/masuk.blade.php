<x-layouts.tamu judul="Masuk">
    <x-kartu>
        <div class="mb-4 flex items-center gap-3">
            <x-logo kelas="h-11 w-11" />
            <div>
                <p class="text-[13px] font-semibold uppercase tracking-wide teks-redup">e-Kinerja</p>
                <p class="text-isi font-semibold">{{ \App\Models\Setting::namaPuskesmas() }}</p>
            </div>
        </div>

        <h2 class="judul-kartu mb-1">Masuk ke aplikasi</h2>
        <p class="mb-4 text-tabel teks-redup">Gunakan username dan kata sandi dari Admin.</p>

        <div class="mb-4">
            <x-kabar />
        </div>

        <form method="POST" action="{{ route('masuk') }}" class="space-y-4">
            @csrf

            <div>
                <x-label untuk="username" :wajib="true">Username</x-label>
                <input id="username" name="username" type="text" class="isian" required autofocus
                       autocomplete="username" value="{{ old('username') }}">
            </div>

            <div>
                <x-label untuk="password" :wajib="true">Kata sandi</x-label>
                <input id="password" name="password" type="password" class="isian" required
                       autocomplete="current-password">
            </div>

            <label class="flex items-center gap-2 text-isi">
                <input type="checkbox" name="ingat" value="1" class="kotak-centang">
                <span>Ingat saya di perangkat ini</span>
            </label>

            <button type="submit" class="tombol-primer w-full">Masuk</button>
        </form>
    </x-kartu>
</x-layouts.tamu>
