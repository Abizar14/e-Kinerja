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
    <main class="mx-auto flex min-h-screen w-full max-w-md flex-col justify-center px-4 py-10">
        <div class="mb-6 text-center">
            <p class="text-[13px] font-semibold uppercase tracking-wide text-primer">e-Kinerja</p>
            <h1 class="judul-halaman mt-1">{{ \App\Models\Setting::namaPuskesmas() }}</h1>
            <p class="text-isi teks-redup">{{ \App\Models\Setting::ambil('nama_kabupaten') }}</p>
        </div>

        {{ $slot }}

        <p class="mt-6 text-center text-tabel teks-redup">
            Aplikasi internal. Akun dibuat oleh Admin, tidak ada pendaftaran sendiri.
        </p>
    </main>
</body>
</html>
