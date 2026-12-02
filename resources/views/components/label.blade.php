@props(['untuk', 'wajib' => false])

<label for="{{ $untuk }}" {{ $attributes->merge(['class' => 'label-isian']) }}>
    {{ $slot }}
    @if ($wajib)
        <span class="text-kurang" aria-hidden="true">*</span>
        <span class="sr-only">(wajib diisi)</span>
    @endif
</label>
