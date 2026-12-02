@props(['untuk'])

@error($untuk)
    <p class="pesan-salah" role="alert">{{ $message }}</p>
@enderror
