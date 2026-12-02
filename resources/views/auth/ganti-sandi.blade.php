@if ($wajib)
    <x-layouts.tamu judul="Ganti kata sandi">
        @include('auth.partial-ganti-sandi')
    </x-layouts.tamu>
@else
    <x-layouts.app judul="Ganti kata sandi">
        <div class="max-w-xl">
            @include('auth.partial-ganti-sandi')
        </div>
    </x-layouts.app>
@endif
