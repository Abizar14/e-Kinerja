<?php

namespace App\Http\Controllers;

use App\Models\Kelompok;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Data master klaster dan kelompok lintas klaster. */
class KelompokController extends Controller
{
    public function index(): View
    {
        Gate::authorize('lihat-data');

        return view('kelompok.index', [
            'daftar' => Kelompok::query()
                ->withCount(['indikator', 'pegawai'])
                ->urut()
                ->get(),
            'bisaUbah' => Gate::allows('kelola-kelompok'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('kelola-kelompok');

        $data = $this->periksa($request);

        $kelompok = Kelompok::create($data);

        return back()->with('pesan', 'Kelompok '.$kelompok->kode.' berhasil ditambahkan.');
    }

    public function update(Request $request, Kelompok $kelompok): RedirectResponse
    {
        Gate::authorize('kelola-kelompok');

        $kelompok->update($this->periksa($request, $kelompok));

        return back()->with('pesan', 'Kelompok '.$kelompok->kode.' berhasil disimpan.');
    }

    private function periksa(Request $request, ?Kelompok $kelompok = null): array
    {
        return $request->validate([
            'kode' => [
                'required', 'string', 'max:10',
                Rule::unique('kelompok', 'kode')->ignore($kelompok?->id),
            ],
            'nama' => ['required', 'string', 'max:150'],
            'jenis' => ['required', Rule::in(['klaster', 'lintas'])],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'kode.unique' => 'Kode kelompok ini sudah dipakai.',
        ], [
            'kode' => 'kode',
            'nama' => 'nama',
            'jenis' => 'jenis',
            'urutan' => 'urutan',
        ]);
    }
}
