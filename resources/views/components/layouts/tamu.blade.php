<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $judul ?? 'Masuk' }} &middot; e-Kinerja {{ \App\Models\Setting::namaPuskesmas() }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-latar">
    <div class="grid min-h-screen lg:grid-cols-[1.1fr_1fr]">

        {{-- Panel kiri bernuansa kesehatan, hanya di layar lebar. --}}
        <section class="latar-sidebar relative hidden overflow-hidden lg:flex lg:flex-col lg:justify-between lg:p-12">
            {{-- Lingkaran cahaya samar sebagai hiasan. --}}
            <div class="pointer-events-none absolute -right-24 -top-24 h-96 w-96 rounded-full bg-primer-terang/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-32 -left-20 h-96 w-96 rounded-full bg-primer/30 blur-3xl"></div>

            <div class="relative flex items-center gap-3">
                <x-logo kelas="h-12 w-12" />
                <div>
                    <p class="text-[12px] font-semibold uppercase tracking-[0.18em] text-primer-terang">e-Kinerja</p>
                    <p class="text-[17px] font-semibold text-white">{{ \App\Models\Setting::namaPuskesmas() }}</p>
                </div>
            </div>

            <div class="relative">
                <h1 class="max-w-md text-[34px] font-bold leading-tight text-white">
                    Pantau kinerja layanan kesehatan, dari satu tempat.
                </h1>
                <p class="mt-4 max-w-md text-[15px] leading-6 text-white/70">
                    Capaian SPM, indikator mutu, dan bahan minilokakarya
                    {{ \App\Models\Setting::ambil('nama_kabupaten') }} tersusun rapi setiap bulan.
                </p>

                {{-- Garis detak jantung yang terus berjalan. --}}
                <svg class="mt-10 h-24 w-full text-primer-terang" viewBox="0 0 600 100" fill="none"
                     preserveAspectRatio="none" aria-hidden="true" focusable="false">
                    <path d="M0 55h140l12-22 14 46 16-70 14 62 10-16h120l12-22 14 46 16-70 14 62 10-16h176"
                          stroke="currentColor" stroke-opacity=".18" stroke-width="2.5"
                          stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M0 55h140l12-22 14 46 16-70 14 62 10-16h120l12-22 14 46 16-70 14 62 10-16h176"
                          pathLength="1" stroke="currentColor" stroke-width="3"
                          stroke-linecap="round" stroke-linejoin="round" class="anim-denyut"/>
                </svg>

                <div class="mt-8 grid max-w-lg grid-cols-3 gap-3">
                    @foreach ([['stetoskop', 'SPM'], ['detak', 'Indikator mutu'], ['grafik', 'Rekap & grafik']] as $i => [$ikon, $teks])
                        <div class="anim-muncul tunda-{{ $i + 2 }} rounded-2xl bg-white/5 p-4 ring-1 ring-white/10">
                            <x-ikon :nama="$ikon" kelas="h-5 w-5 text-primer-terang" />
                            <p class="mt-2 text-[13px] font-semibold text-white/90">{{ $teks }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <p class="relative flex items-center gap-2 text-[12.5px] text-white/50">
                <x-ikon nama="perisai" kelas="h-4 w-4" />
                Tidak menyimpan data pasien perorangan.
            </p>
        </section>

        {{-- Panel kanan berisi formulir. --}}
        <main class="flex min-h-screen flex-col justify-center px-4 py-10 sm:px-8">
            <div class="mx-auto w-full max-w-md">
                <div class="mb-6 flex items-center gap-3 lg:hidden">
                    <x-logo kelas="h-11 w-11" />
                    <div>
                        <p class="text-[12px] font-semibold uppercase tracking-[0.16em] text-primer">e-Kinerja</p>
                        <p class="text-isi font-semibold">{{ \App\Models\Setting::namaPuskesmas() }}</p>
                        <p class="text-tabel teks-redup">{{ \App\Models\Setting::ambil('nama_kabupaten') }}</p>
                    </div>
                </div>

                {{ $slot }}

                <p class="mt-6 text-center text-tabel teks-redup">
                    Aplikasi internal. Akun dibuat oleh Admin, tidak ada pendaftaran sendiri.
                </p>
            </div>
        </main>
    </div>
</body>
</html>
