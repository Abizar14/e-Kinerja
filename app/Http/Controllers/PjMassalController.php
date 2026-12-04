<?php

namespace App\Http\Controllers;

use App\Models\Indikator;
use App\Models\Pegawai;
use App\Support\Catat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Menetapkan satu PJ untuk banyak indikator sekaligus, mis. seluruh
 * indikator PKP satu variabel yang dipegang pemegang program yang sama.
 */
class PjMassalController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(Gate::allows('kelola-indikator') || $user->adalahKapus(), 403);

        $data = $request->validate([
            'indikator' => ['required', 'array', 'min:1', 'max:500'],
            'indikator.*' => ['integer', 'exists:indikator,id'],
            'pegawai_id' => ['required', 'integer', Rule::exists('pegawai', 'id')->where('aktif', true)],
            'cara' => ['required', Rule::in(['tambah', 'ganti', 'lepas'])],
        ], [
            'indikator.required' => 'Centang dulu indikator yang akan diberi PJ.',
            'pegawai_id.required' => 'Pilih pegawai yang menjadi PJ.',
        ], [
            'pegawai_id' => 'PJ',
        ]);

        $pegawai = Pegawai::findOrFail($data['pegawai_id']);
        $daftar = Indikator::query()->whereIn('id', $data['indikator'])->get();
        $diubah = [];

        DB::transaction(function () use ($daftar, $data, $pegawai, &$diubah) {
            foreach ($daftar as $indikator) {
                if (! Gate::allows('ubah', $indikator)) {
                    continue;
                }

                match ($data['cara']) {
                    'ganti' => $indikator->pj()->sync([$pegawai->id]),
                    'lepas' => $indikator->pj()->detach($pegawai->id),
                    default => $indikator->pj()->syncWithoutDetaching([$pegawai->id]),
                };

                $diubah[] = $indikator->kode;
            }
        });

        Catat::tulis('ubah', 'indikator', null, [
            'pj_massal' => $data['cara'],
            'pegawai' => $pegawai->nama,
            'indikator' => $diubah,
        ]);

        $kata = match ($data['cara']) {
            'ganti' => 'menjadi satu-satunya PJ untuk',
            'lepas' => 'dilepas dari',
            default => 'ditambahkan sebagai PJ untuk',
        };

        return back()->with('pesan', $pegawai->nama.' '.$kata.' '.count($diubah).' indikator.');
    }
}
