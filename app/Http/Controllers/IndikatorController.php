<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndikatorRequest;
use App\Models\Indikator;
use App\Models\Kelompok;
use App\Models\LogAktivitas;
use App\Models\Pegawai;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Data master indikator beserta alur penetapannya. */
class IndikatorController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('lihat-data');

        $tahun = (int) ($request->query('tahun') ?: Setting::tahunAktif());

        $daftar = Indikator::query()
            ->with(['kelompok', 'pj'])
            ->tahun($tahun)
            ->label($request->query('label'))
            ->cari($request->query('cari'))
            ->when($request->query('kelompok'), fn ($q, $v) => $q->where('kelompok_id', $v))
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->boolean('tanpa_pj'), fn ($q) => $q->tanpaPj())
            ->when($request->boolean('tanpa_target'), fn ($q) => $q->tanpaTarget())
            ->urut()
            ->paginate((int) config('ekinerja.per_halaman.indikator', 50))
            ->withQueryString();

        // Label dibaca sekali untuk seluruh halaman agar tidak banyak query.
        $labelPerIndikator = DB::table('indikator_label')
            ->whereIn('indikator_id', $daftar->pluck('id'))
            ->get()
            ->groupBy('indikator_id')
            ->map(fn ($baris) => $baris->pluck('label')->all());

        return view('indikator.index', [
            'daftar' => $daftar,
            'labelPerIndikator' => $labelPerIndikator,
            'tahun' => $tahun,
            'daftarTahun' => $this->daftarTahun($tahun),
            'kelompok' => Kelompok::query()->urut()->get(),
            'bisaAturPj' => Gate::allows('kelola-indikator') || $request->user()->adalahKapus(),
            'pegawaiAktif' => Pegawai::query()->aktif()->orderBy('nama')->get(['id', 'nama']),
            'jumlah' => [
                'ditetapkan' => Indikator::query()->tahun($tahun)->where('status', 'ditetapkan')->count(),
                'diusulkan' => Indikator::query()->tahun($tahun)->where('status', 'diusulkan')->count(),
                'draf' => Indikator::query()->tahun($tahun)->where('status', 'draf')->count(),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('tambah', Indikator::class);

        $indikator = new Indikator([
            'tahun' => (int) ($request->query('tahun') ?: Setting::tahunAktif()),
            'tipe_input' => 'rasio_bulanan',
            'operator' => '>=',
            'status' => 'draf',
            'aktif' => true,
            'satuan' => '%',
        ]);

        return view('indikator.form', $this->dataForm($indikator));
    }

    public function store(IndikatorRequest $request): RedirectResponse
    {
        $indikator = DB::transaction(function () use ($request) {
            $indikator = Indikator::create($request->kolomIndikator() + ['status' => 'draf']);
            $indikator->aturLabel($request->input('label', []));
            $indikator->pj()->sync($request->input('pj', []));

            return $indikator;
        });

        return redirect()->route('indikator.edit', $indikator)
            ->with('pesan', 'Indikator '.$indikator->kode.' berhasil ditambahkan sebagai draf.');
    }

    public function edit(Indikator $indikator): View
    {
        Gate::authorize('lihat-data');

        return view('indikator.form', $this->dataForm($indikator));
    }

    public function update(IndikatorRequest $request, Indikator $indikator): RedirectResponse
    {
        $user = $request->user();

        $indikator->fill($request->kolomIndikator());

        $berubahPenting = array_intersect(array_keys($indikator->getDirty()), Indikator::KOLOM_PENTING);
        $perluDitetapkanLagi = $indikator->getOriginal('status') === 'ditetapkan'
            && ! $user->adalahKapus()
            && $berubahPenting !== [];

        if ($perluDitetapkanLagi) {
            $indikator->status = 'diusulkan';
            $indikator->ditetapkan_oleh = null;
            $indikator->ditetapkan_pada = null;
            $indikator->catatan_status = 'Status kembali menjadi diusulkan karena '
                .implode(', ', $berubahPenting).' diubah oleh '.$user->username
                .' pada '.now()->format('d-m-Y H:i').'.';
        }

        DB::transaction(function () use ($indikator, $request) {
            $indikator->save();
            $indikator->aturLabel($request->input('label', []));
            $indikator->pj()->sync($request->input('pj', []));
        });

        $pesan = 'Indikator '.$indikator->kode.' berhasil disimpan.';

        return redirect()->route('indikator.edit', $indikator)
            ->with('pesan', $pesan)
            ->with('peringatan', $perluDitetapkanLagi
                ? 'Karena kolom penting diubah, status indikator kembali menjadi "Diusulkan" dan perlu ditetapkan ulang oleh Kepala Puskesmas.'
                : null);
    }

    /** Data yang dibutuhkan form tambah/ubah indikator. */
    private function dataForm(Indikator $indikator): array
    {
        return [
            'indikator' => $indikator,
            'kelompok' => Kelompok::query()->urut()->get(),
            'pegawaiAktif' => Pegawai::query()->aktif()->orderBy('nama')->get(),
            'labelTerpilih' => $indikator->exists ? $indikator->daftarLabel() : [],
            'pjTerpilih' => $indikator->exists ? $indikator->pj()->pluck('pegawai.id')->all() : [],
            'bisaUbah' => $indikator->exists
                ? Gate::allows('ubah', $indikator)
                : Gate::allows('tambah', Indikator::class),
            'riwayat' => $indikator->exists ? $this->riwayat($indikator) : collect(),
        ];
    }

    /** Riwayat perubahan indikator, diambil dari log aktivitas. */
    private function riwayat(Indikator $indikator)
    {
        return LogAktivitas::query()
            ->with('user')
            ->where('objek', 'indikator')
            ->where('objek_id', $indikator->id)
            ->orderByDesc('id')
            ->limit(30)
            ->get();
    }

    /** Tahun yang sudah punya indikator, ditambah tahun aktif. */
    private function daftarTahun(int $tahun): array
    {
        $tahunAda = Indikator::query()->distinct()->orderBy('tahun')->pluck('tahun')->all();

        return collect($tahunAda)
            ->push(Setting::tahunAktif())
            ->push($tahun)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}
