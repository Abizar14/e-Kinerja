<?php

namespace App\Http\Controllers;

use App\Models\Kelompok;
use App\Models\Tautan;
use App\Support\Catat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Daftar tautan web pelaporan yang wajib diisi puskesmas. */
class TautanController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('lihat-data');

        $bisaKelola = Gate::allows('kelola-tautan');
        $cari = trim((string) $request->query('cari')) ?: null;

        return view('tautan.index', [
            'kelompok' => Tautan::perKelompok(! $bisaKelola, $cari),
            'cari' => $cari,
            'bisaKelola' => $bisaKelola,
            'jumlah' => Tautan::query()->when(! $bisaKelola, fn ($q) => $q->aktif())->count(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('kelola-tautan');

        return view('tautan.form', [
            'tautan' => new Tautan(['aktif' => true, 'kelompok_id' => request()->integer('kelompok') ?: null]),
            'daftarKelompok' => Kelompok::query()->urut()->get(),
            'daftarBagian' => $this->daftarBagian(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('kelola-tautan');

        $tautan = Tautan::create($this->periksa($request));
        Catat::tulis('tambah', 'tautan', $tautan->id, ['nama' => $tautan->nama, 'url' => $tautan->url]);

        return redirect()->route('tautan.index')->with('pesan', 'Tautan "'.$tautan->nama.'" berhasil ditambahkan.');
    }

    public function edit(Tautan $tautan): View
    {
        Gate::authorize('kelola-tautan');

        return view('tautan.form', [
            'tautan' => $tautan,
            'daftarKelompok' => Kelompok::query()->urut()->get(),
            'daftarBagian' => $this->daftarBagian(),
        ]);
    }

    public function update(Request $request, Tautan $tautan): RedirectResponse
    {
        Gate::authorize('kelola-tautan');

        $lama = $tautan->getAttributes();
        $tautan->update($this->periksa($request));

        $detail = Catat::perubahan($lama, $tautan->getAttributes());
        if ($detail !== []) {
            Catat::tulis('ubah', 'tautan', $tautan->id, $detail);
        }

        return redirect()->route('tautan.index')->with('pesan', 'Tautan "'.$tautan->nama.'" berhasil disimpan.');
    }

    public function destroy(Tautan $tautan): RedirectResponse
    {
        Gate::authorize('kelola-tautan');

        Catat::tulis('hapus', 'tautan', $tautan->id, ['nama' => $tautan->nama, 'url' => $tautan->url]);
        $tautan->delete();

        return redirect()->route('tautan.index')->with('pesan', 'Tautan "'.$tautan->nama.'" sudah dihapus.');
    }

    private function periksa(Request $request): array
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            // Hanya http/https: mencegah tautan "javascript:" dan sejenisnya.
            'url' => ['required', 'string', 'max:500', 'url:http,https'],
            'kelompok_id' => ['nullable', 'integer', Rule::exists('kelompok', 'id')],
            'bagian' => ['nullable', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'tingkat' => ['nullable', Rule::in(array_keys(Tautan::TINGKAT))],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
            'aktif' => ['nullable', 'boolean'],
        ], [
            'url.url' => 'Alamat web harus lengkap dan diawali http:// atau https://.',
        ], [
            'nama' => 'nama aplikasi',
            'url' => 'alamat web',
            'kelompok_id' => 'klaster',
            'bagian' => 'program atau bagian',
            'tingkat' => 'tingkat',
        ]);

        // Kolom pilihan yang tidak dikirim berarti dikosongkan.
        $data += ['kelompok_id' => null, 'bagian' => null, 'keterangan' => null, 'tingkat' => null];
        $data['urutan'] = (int) ($data['urutan'] ?? 0);
        $data['aktif'] = $request->boolean('aktif');

        return $data;
    }

    /** Nama bagian yang sudah dipakai, untuk saran isian. */
    private function daftarBagian(): array
    {
        return Tautan::query()->whereNotNull('bagian')->distinct()->orderBy('bagian')->pluck('bagian')->all();
    }
}
