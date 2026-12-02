<x-kartu judul="Alias nama"
         keterangan="Semua cara nama ini ditulis di data lama. Satu alias hanya boleh dimiliki satu pegawai.">
    @if ($pegawai->alias->isEmpty())
        <x-tanpa-data pesan="Belum ada alias. Nama lengkap tetap bisa dicari." />
    @else
        <ul class="flex flex-wrap gap-2">
            @foreach ($pegawai->alias as $alias)
                <li class="flex items-center gap-1 rounded-full border border-garis bg-latar py-1 pl-3 pr-1">
                    <span class="text-tabel">{{ $alias->alias }}</span>

                    @if ($bisaUbah)
                        <form method="POST" action="{{ route('pegawai.alias.hapus', [$pegawai, $alias]) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="flex h-7 w-7 items-center justify-center rounded-full text-kurang hover:bg-kurang-latar"
                                    aria-label="Hapus alias {{ $alias->alias }}">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    @if ($bisaUbah)
        <form method="POST" action="{{ route('pegawai.alias.tambah', $pegawai) }}"
              class="mt-4 flex flex-wrap items-end gap-2 border-t border-garis pt-4">
            @csrf
            <div class="min-w-[220px] flex-1">
                <x-label untuk="alias">Tambah alias</x-label>
                <input id="alias" name="alias" type="text" class="isian"
                       placeholder="Contoh: Setiana (Kutilang)" value="{{ old('alias') }}">
            </div>
            <button type="submit" class="tombol-primer">Tambah</button>
        </form>
        <x-salah untuk="alias" />
    @endif
</x-kartu>
