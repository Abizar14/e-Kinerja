{{-- Pesan hasil aksi: berhasil, peringatan, dan daftar kesalahan validasi. --}}
<div class="space-y-3">
    @if (session('pesan'))
        <div class="kabar-berhasil" role="status">
            <x-ikon nama="centang" />
            <span>{{ session('pesan') }}</span>
        </div>
    @endif

    @if (session('peringatan'))
        <div class="kabar-peringatan" role="status">
            <x-ikon nama="peringatan" />
            <span>{{ session('peringatan') }}</span>
        </div>
    @endif

    @if (session('info'))
        <div class="kabar-info" role="status">
            <x-ikon nama="info" />
            <span>{{ session('info') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="kabar-salah" role="alert">
            <x-ikon nama="silang" />
            <div>
                <p class="font-medium">Ada {{ $errors->count() }} hal yang perlu diperbaiki:</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif
</div>
