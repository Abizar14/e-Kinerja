<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $judul ?? 'Beranda' }} &middot; e-Kinerja {{ \App\Models\Setting::namaPuskesmas() }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-latar">

<div x-data="sidebar" x-on:keydown.escape.window="tutup">

    {{-- Latar gelap saat laci menu terbuka di layar kecil. --}}
    <div x-bind:class="kelasLatarGelap" x-on:click="tutup"
         class="fixed inset-0 z-30 bg-sidebar-gelap/60 backdrop-blur-sm menu:hidden" aria-hidden="true"></div>

    {{-- Menu samping: tetap di layar lebar, menjadi laci geser di layar kecil. --}}
    <aside x-bind:class="kelasLaci"
           class="fixed inset-y-0 left-0 z-40 lebar-sidebar overflow-y-auto latar-sidebar shadow-angkat
                  transition-transform duration-200 menu:translate-x-0 print:hidden"
           aria-label="Menu utama">
        @include('partials.menu')
    </aside>

    {{-- Bagian kanan: topbar dan isi halaman. --}}
    <div class="menu:geser-sidebar">
        @include('partials.topbar')

        <main class="mx-auto max-w-[1600px] px-4 py-6 sm:px-6">
            <div class="mb-5 flex flex-wrap items-start justify-between gap-3 {{ isset($polos) ? 'print:hidden' : '' }}">
                <div>
                    <h1 class="judul-halaman">{{ $judul ?? 'Beranda' }}</h1>
                    @isset($keterangan)
                        <p class="mt-1 text-isi teks-redup">{{ $keterangan }}</p>
                    @endisset
                </div>

                @isset($aksi)
                    <div class="flex flex-wrap items-center gap-2 print:hidden">{{ $aksi }}</div>
                @endisset
            </div>

            <div class="mb-4 print:hidden">
                <x-kabar />
            </div>

            @isset($sandiSekali)
                {{ $sandiSekali }}
            @endisset

            @if (session('sandi_sekali'))
                <div class="mb-4">
                    <x-sandi-sekali :daftar="session('sandi_sekali')" />
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>
</div>

</body>
</html>
