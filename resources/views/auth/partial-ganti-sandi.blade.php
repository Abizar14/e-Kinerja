<x-kartu>
    <h2 class="judul-kartu mb-1">Ganti kata sandi</h2>

    @if ($wajib)
        <p class="mb-4 text-tabel teks-redup">
            Ini login pertama Anda atau kata sandi baru saja direset Admin.
            Kata sandi wajib diganti sebelum membuka halaman lain.
        </p>
    @else
        <p class="mb-4 text-tabel teks-redup">Isi kata sandi lama, lalu kata sandi baru dua kali.</p>
    @endif

    <div class="mb-4">
        <x-kabar />
    </div>

    <div class="mb-4 kabar-info">
        <x-ikon nama="info" />
        <div>
            <p class="font-medium">Aturan kata sandi</p>
            <ul class="mt-1 list-inside list-disc">
                <li>Minimal {{ config('ekinerja.sandi.panjang_minimal') }} karakter.</li>
                <li>Berisi huruf dan angka.</li>
                <li>Tidak memuat username Anda.</li>
                <li>Berbeda dari kata sandi lama.</li>
            </ul>
        </div>
    </div>

    <form method="POST" action="{{ route('sandi.simpan') }}" class="space-y-4">
        @csrf

        <div>
            <x-label untuk="sandi_lama" :wajib="true">Kata sandi lama</x-label>
            <input id="sandi_lama" name="sandi_lama" type="password" class="isian" required
                   autocomplete="current-password" autofocus>
        </div>

        <div>
            <x-label untuk="sandi_baru" :wajib="true">Kata sandi baru</x-label>
            <input id="sandi_baru" name="sandi_baru" type="password" class="isian" required
                   autocomplete="new-password">
        </div>

        <div>
            <x-label untuk="sandi_baru_confirmation" :wajib="true">Ulangi kata sandi baru</x-label>
            <input id="sandi_baru_confirmation" name="sandi_baru_confirmation" type="password"
                   class="isian" required autocomplete="new-password">
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="submit" class="tombol-primer">Simpan kata sandi</button>

            @unless ($wajib)
                <a href="{{ route('beranda') }}" class="tombol-netral">Batal</a>
            @endunless
        </div>
    </form>

    {{-- Form keluar ditaruh di luar form di atas, karena form tidak boleh bersarang. --}}
    @if ($wajib)
        <form method="POST" action="{{ route('keluar') }}" class="mt-3 border-t border-garis pt-3">
            @csrf
            <button type="submit" class="tombol-netral">Keluar dari aplikasi</button>
        </form>
    @endif
</x-kartu>
