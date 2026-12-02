<x-kartu judul="Riwayat perubahan" keterangan="Diambil dari log aktivitas.">
    @if ($riwayat->isEmpty())
        <x-tanpa-data pesan="Belum ada perubahan tercatat." />
    @else
        <ol class="space-y-3">
            @foreach ($riwayat as $log)
                <li class="border-b border-garis pb-3 last:border-0 last:pb-0">
                    <p class="text-isi">
                        <span class="font-medium">{{ $log->aksi }}</span>
                        <span class="teks-redup">oleh {{ $log->user?->username ?? 'sistem' }}</span>
                    </p>
                    <p class="text-tabel teks-redup">{{ $log->created_at?->format('d-m-Y H:i') }}</p>

                    @php $detail = $log->detailArray(); @endphp
                    @if ($detail !== [])
                        <ul class="mt-1 space-y-0.5 text-tabel">
                            @foreach ($detail as $kolom => $nilai)
                                <li>
                                    <span class="teks-redup">{{ $kolom }}:</span>
                                    @if (is_array($nilai) && array_key_exists('lama', $nilai))
                                        <span>{{ $nilai['lama'] ?? 'kosong' }}</span>
                                        <span aria-hidden="true">&rarr;</span>
                                        <span class="font-medium">{{ $nilai['baru'] ?? 'kosong' }}</span>
                                    @else
                                        <span>{{ is_array($nilai) ? json_encode($nilai, JSON_UNESCAPED_UNICODE) : $nilai }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ol>
    @endif
</x-kartu>
