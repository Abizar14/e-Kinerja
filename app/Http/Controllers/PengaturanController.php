<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
                'kop_instansi' => Setting::ambil('kop_instansi'),
                'kop_alamat' => Setting::ambil('kop_alamat'),
                'kepala_nama' => Setting::ambil('kepala_nama'),
                'kepala_pangkat' => Setting::ambil('kepala_pangkat'),
                'kepala_nip' => Setting::ambil('kepala_nip'),
                'kop_logo' => Setting::ambil('kop_logo'),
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
            'kop_instansi' => ['nullable', 'string', 'max:300'],
            'kop_alamat' => ['nullable', 'string', 'max:500'],
            'kepala_nama' => ['nullable', 'string', 'max:150'],
            'kepala_pangkat' => ['nullable', 'string', 'max:100'],
            'kepala_nip' => ['nullable', 'string', 'max:30'],
            'logo_kop' => ['nullable', 'file', 'max:1024', 'mimes:png,jpg,jpeg,webp'],
            'hapus_logo_kop' => ['nullable', 'boolean'],
        ], [
            'batas_input_tanggal.between' => 'Batas tanggal input harus antara 1 sampai 28.',
            'logo_kop.mimes' => 'Logo harus berupa gambar PNG, JPG, atau WEBP.',
            'logo_kop.max' => 'Ukuran logo paling besar 1 MB.',
        ], [
            'nama_puskesmas' => 'nama puskesmas',
            'nama_kabupaten' => 'nama kabupaten',
            'tahun_aktif' => 'tahun aktif',
            'batas_input_tanggal' => 'batas tanggal input',
            'kop_instansi' => 'kop instansi',
            'kop_alamat' => 'alamat dan kontak',
            'kepala_nama' => 'nama Kepala Puskesmas',
            'kepala_pangkat' => 'pangkat/golongan',
            'kepala_nip' => 'NIP Kepala Puskesmas',
            'logo_kop' => 'logo kop',
        ]);

        $logo = $request->file('logo_kop');
        $hapusLogo = $request->boolean('hapus_logo_kop');
        unset($data['logo_kop'], $data['hapus_logo_kop']);

        foreach ($data as $key => $value) {
            Setting::simpan($key, $value ?? '');
        }

        if ($logo || $hapusLogo) {
            $lama = (string) Setting::ambil('kop_logo', '');
            if ($lama !== '') {
                Storage::disk('local')->delete($lama);
            }

            $baru = $logo ? $logo->storeAs('kop', 'logo-'.now()->format('YmdHis').'.'.strtolower($logo->extension()), 'local') : '';
            Setting::simpan('kop_logo', $baru);
        }

        return back()->with('pesan', 'Pengaturan berhasil disimpan.');
    }

    /** Logo kop surat, untuk pengguna yang sudah masuk. */
    public function logo(): StreamedResponse
    {
        Gate::authorize('lihat-data');

        $jalur = (string) Setting::ambil('kop_logo', '');
        abort_if($jalur === '' || ! Storage::disk('local')->exists($jalur), 404);

        return Storage::disk('local')->response($jalur, null, ['Cache-Control' => 'private, max-age=3600']);
    }
}
