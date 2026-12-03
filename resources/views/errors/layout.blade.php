{{--
    Kerangka halaman galat. Sengaja tidak memanggil basis data (mis. nama
    puskesmas), karena halaman ini juga dipakai saat basis data bermasalah.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>@yield('judul') &middot; e-Kinerja</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-latar">
    <main class="mx-auto flex min-h-screen w-full max-w-lg flex-col items-center justify-center px-4 py-10 text-center">
        <x-logo kelas="h-12 w-12" />

        <p class="mt-6 text-[64px] font-bold leading-none tracking-tight text-primer">@yield('kode')</p>

        <svg class="mt-3 h-10 w-64 text-primer-terang" viewBox="0 0 260 40" fill="none" aria-hidden="true" focusable="false">
            <path d="M0 22h90l8-14 10 26 10-30 8 18h134" stroke="currentColor" stroke-opacity=".2" stroke-width="2.5"
                  stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M0 22h90l8-14 10 26 10-30 8 18h134" pathLength="1" stroke="currentColor" stroke-width="2.5"
                  stroke-linecap="round" stroke-linejoin="round" class="anim-denyut"/>
        </svg>

        <h1 class="mt-4 text-[22px] font-bold text-teks">@yield('judul')</h1>
        <p class="mt-2 text-isi leading-6 teks-redup">@yield('pesan')</p>

        <div class="mt-6 flex flex-wrap justify-center gap-2">
            @hasSection('tombol')
                @yield('tombol')
            @else
                <a href="{{ url('/') }}" class="tombol-primer">
                    <x-ikon nama="rumah" kelas="h-4 w-4" />
                    Ke Beranda
                </a>
            @endif
        </div>
    </main>
</body>
</html>
