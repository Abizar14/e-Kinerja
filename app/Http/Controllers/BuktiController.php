<?php

namespace App\Http\Controllers;

use App\Models\BuktiCapaian;
use App\Support\Catat;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Unduh berkas bukti capaian. Unggah dan hapus lewat simpan capaian. */
class BuktiController extends Controller
{
    public function unduh(BuktiCapaian $bukti): StreamedResponse
    {
        Gate::authorize('lihat-data');

        abort_unless(Storage::disk('local')->exists($bukti->jalur), 404);

        Catat::tulis('unduh', 'bukti', $bukti->id);

        return Storage::disk('local')->download($bukti->jalur, $bukti->nama_asli);
    }
}
