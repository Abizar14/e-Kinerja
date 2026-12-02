@php
    use App\Enums\Peran;

    $akun = $pegawai->user;
    $bisaAkun = \Illuminate\Support\Facades\Gate::allows('kelola-akun');
    $peranAkun = $akun ? $akun->peran() : [];
@endphp

<x-kartu judul="Akun aplikasi">
    @if (! $akun)
        <p class="mb-3 text-isi teks-redup">Pegawai ini belum punya akun.</p>

        @if ($bisaAkun && $pegawai->aktif)
            <form method="POST" action="{{ route('akun.store', $pegawai) }}" class="space-y-3">
                @csrf

                <div>
                    <x-label untuk="username" :wajib="true">Username</x-label>
                    <input id="username" name="username" type="text" class="isian" required
                           value="{{ old('username', \App\Support\NamaPengguna::dari($pegawai->nama)) }}">
                    <p class="bantuan">Huruf kecil, angka, dan titik. Contoh: anisha.sagita</p>
                    <x-salah untuk="username" />
                </div>

                <fieldset>
                    <legend class="label-isian">Peran awal</legend>
                    <div class="space-y-1">
                        @foreach (Peran::cases() as $peran)
                            <label class="flex items-start gap-2 text-isi">
                                <input type="checkbox" name="peran[]" value="{{ $peran->value }}"
                                       class="kotak-centang mt-0.5" @checked($peran === Peran::Petugas)>
                                <span>
                                    <span class="font-medium">{{ $peran->nama() }}</span>
                                    <span class="block text-tabel teks-redup">{{ $peran->keterangan() }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <x-salah untuk="peran" />
                </fieldset>

                <button type="submit" class="tombol-primer w-full">Buat akun</button>
            </form>
        @elseif (! $pegawai->aktif)
            <div class="kabar-peringatan">
                <x-ikon nama="peringatan" />
                <span>Pegawai nonaktif tidak dapat dibuatkan akun.</span>
            </div>
        @endif
    @else
        <dl class="mb-3 space-y-1 text-isi">
            <div class="flex justify-between gap-2">
                <dt class="teks-redup">Username</dt>
                <dd class="font-medium">{{ $akun->username }}</dd>
            </div>
            <div class="flex justify-between gap-2">
                <dt class="teks-redup">Status</dt>
                <dd>
                    @if ($akun->aktif)
                        <span class="badge-tercapai"><x-ikon nama="centang" />Aktif</span>
                    @else
                        <span class="badge-kurang"><x-ikon nama="silang" />Nonaktif</span>
                    @endif
                </dd>
            </div>
            <div class="flex justify-between gap-2">
                <dt class="teks-redup">Login terakhir</dt>
                <dd>{{ $akun->login_terakhir?->format('d-m-Y H:i') ?? 'Belum pernah' }}</dd>
            </div>
            @if ($akun->harus_ganti_sandi)
                <div class="flex justify-between gap-2">
                    <dt class="teks-redup">Kata sandi</dt>
                    <dd><span class="badge-aksen">Wajib diganti</span></dd>
                </div>
            @endif
        </dl>

        @if ($bisaAkun)
            <form method="POST" action="{{ route('akun.perbarui', $akun) }}"
                  class="space-y-3 border-t border-garis pt-3">
                @csrf
                @method('PUT')

                <fieldset>
                    <legend class="label-isian">Peran</legend>
                    <div class="space-y-1">
                        @foreach (Peran::cases() as $peran)
                            <label class="flex items-start gap-2 text-isi">
                                <input type="checkbox" name="peran[]" value="{{ $peran->value }}"
                                       class="kotak-centang mt-0.5"
                                       @checked(in_array($peran->value, $peranAkun, true))>
                                <span>
                                    <span class="font-medium">{{ $peran->nama() }}</span>
                                    <span class="block text-tabel teks-redup">{{ $peran->keterangan() }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <x-salah untuk="peran" />
                </fieldset>

                <label class="flex items-center gap-2 text-isi">
                    <input type="hidden" name="aktif" value="0">
                    <input type="checkbox" name="aktif" value="1" class="kotak-centang" @checked($akun->aktif)>
                    <span>Akun aktif</span>
                </label>
                <x-salah untuk="aktif" />

                <button type="submit" class="tombol-primer w-full">Simpan akun</button>
            </form>

            <form method="POST" action="{{ route('akun.reset-sandi', $akun) }}" class="mt-2">
                @csrf
                <button type="submit" class="tombol-netral w-full">Reset kata sandi</button>
            </form>
            <p class="bantuan">Reset membuat kata sandi sementara baru yang ditampilkan satu kali.</p>
        @endif
    @endif
</x-kartu>
