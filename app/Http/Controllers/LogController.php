<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Halaman log aktivitas untuk Admin dan Kepala Puskesmas. */
class LogController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('lihat-log');

        $daftar = LogAktivitas::query()
            ->with('user')
            ->objek($request->query('objek'))
            ->cari($request->query('cari'))
            ->orderByDesc('id')
            ->paginate((int) config('ekinerja.per_halaman.log', 50))
            ->withQueryString();

        return view('log.index', [
            'daftar' => $daftar,
            'jenisObjek' => LogAktivitas::query()->distinct()->orderBy('objek')->pluck('objek'),
        ]);
    }
}
