<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Pengaturan aplikasi; hanya Admin. */
class PengaturanController extends Controller
{
    public function edit(): View
    {
        Gate::authorize('kelola-pengaturan');

        return view('pengaturan.edit', [
            'nilai' => [
                'nama_puskesmas' => Setting::ambil('nama_puskesmas'),
                'nama_kabupaten' => Setting::ambil('nama_kabupaten'),
                'tahun_aktif' => Setting::ambil('tahun_aktif'),
                'batas_input_tanggal' => Setting::ambil('batas_input_tanggal'),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('kelola-pengaturan');

        $data = $request->validate([
            'nama_puskesmas' => ['required', 'string', 'max:150'],
            'nama_kabupaten' => ['required', 'string', 'max:150'],
            'tahun_aktif' => ['required', 'integer', 'between:2000,2100'],
            'batas_input_tanggal' => ['required', 'integer', 'between:1,28'],
        ], [
            'batas_input_tanggal.between' => 'Batas tanggal input harus antara 1 sampai 28.',
        ], [
            'nama_puskesmas' => 'nama puskesmas',
            'nama_kabupaten' => 'nama kabupaten',
            'tahun_aktif' => 'tahun aktif',
            'batas_input_tanggal' => 'batas tanggal input',
        ]);

        foreach ($data as $key => $value) {
            Setting::simpan($key, $value);
        }

        return back()->with('pesan', 'Pengaturan berhasil disimpan.');
    }
}
