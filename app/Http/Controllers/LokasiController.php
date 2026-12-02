<?php

namespace App\Http\Controllers;

use App\Http\Requests\LokasiRequest;
use App\Models\Lokasi;
use App\Models\Pegawai;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Data master posyandu dan lokasi kegiatan lain. */
class LokasiController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('lihat-data');

        $daftar = Lokasi::query()
            ->with('pembina')
            ->cari($request->query('cari'))
            ->when($request->boolean('tanpa_kelurahan'), fn ($q) => $q->tanpaKelurahan())
            ->when($request->query('status') === 'aktif', fn ($q) => $q->where('aktif', true))
            ->when($request->query('status') === 'nonaktif', fn ($q) => $q->where('aktif', false))
            ->orderBy('nama')
            ->paginate((int) config('ekinerja.per_halaman.lokasi', 50))
            ->withQueryString();

        return view('lokasi.index', [
            'daftar' => $daftar,
            'jumlahTanpaKelurahan' => Lokasi::query()->tanpaKelurahan()->count(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('kelola-lokasi');

        return view('lokasi.form', [
            'lokasi' => new Lokasi(['aktif' => true, 'jenis' => 'Posyandu']),
            'pegawaiAktif' => Pegawai::query()->aktif()->orderBy('nama')->get(),
            'pembinaTerpilih' => [],
            'bisaUbah' => true,
        ]);
    }

    public function store(LokasiRequest $request): RedirectResponse
    {
        $lokasi = DB::transaction(function () use ($request) {
            $lokasi = Lokasi::create(collect($request->validated())->except('pembina')->all());
            $lokasi->pembina()->sync($request->input('pembina', []));

            return $lokasi;
        });

        return redirect()->route('lokasi.edit', $lokasi)
            ->with('pesan', 'Lokasi '.$lokasi->nama.' berhasil ditambahkan.');
    }

    public function edit(Lokasi $lokasi): View
    {
        Gate::authorize('lihat-data');

        return view('lokasi.form', [
            'lokasi' => $lokasi,
            'pegawaiAktif' => Pegawai::query()->aktif()->orderBy('nama')->get(),
            'pembinaTerpilih' => $lokasi->pembina()->pluck('pegawai.id')->all(),
            'bisaUbah' => Gate::allows('kelola-lokasi'),
        ]);
    }

    public function update(LokasiRequest $request, Lokasi $lokasi): RedirectResponse
    {
        DB::transaction(function () use ($request, $lokasi) {
            $lokasi->update(collect($request->validated())->except('pembina')->all());
            $lokasi->pembina()->sync($request->input('pembina', []));
        });

        return redirect()->route('lokasi.edit', $lokasi)
            ->with('pesan', 'Lokasi '.$lokasi->nama.' berhasil disimpan.');
    }
}
