<?php

namespace App\Http\Requests;

use App\Models\Indikator;
use App\Support\Angka;
use App\Support\BacaPkp;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class IndikatorRequest extends FormRequest
{
    public function authorize(): bool
    {
        $indikator = $this->route('indikator');

        return $indikator
            ? Gate::allows('ubah', $indikator)
            : Gate::allows('tambah', Indikator::class);
    }

    public function rules(): array
    {
        $indikator = $this->route('indikator');

        return [
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'kode' => [
                'required', 'string', 'max:30',
                Rule::unique('indikator', 'kode')
                    ->where(fn ($q) => $q->where('tahun', (int) $this->input('tahun')))
                    ->ignore($indikator?->id),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'definisi' => ['nullable', 'string', 'max:5000'],
            'kelompok_id' => ['nullable', 'integer', 'exists:kelompok,id'],
            'jenis_pelayanan' => ['nullable', 'string', 'max:150'],
            'tipe_input' => ['required', Rule::in(Indikator::TIPE)],
            'satuan' => ['nullable', 'string', 'max:30'],
            'pembilang_ket' => ['nullable', 'string', 'max:255'],
            'penyebut_ket' => ['nullable', 'string', 'max:255'],
            'penyebut_tetap' => ['nullable', 'numeric', 'gt:0', 'max:999999999'],
            'target' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'operator' => ['required', Rule::in(['>=', '<='])],
            'sifat' => ['nullable', Rule::in(Indikator::SIFAT)],
            'sasaran_riil' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'sasaran_dkk' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'profil' => ['boolean'],
            'boleh_lebih_100' => ['boolean'],
            'ya_tidak' => ['boolean'],
            'tingkat_mutu' => ['nullable', Rule::in(['program', 'puskesmas'])],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'pkp_jalur_teks' => ['nullable', 'string', 'max:1000'],
            'pkp_sasaran' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'pkp_target' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'pkp_target_abs' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'pkp_hitung' => ['nullable', Rule::in(Indikator::PKP_HITUNG)],
            'aktif' => ['boolean'],
            'label' => ['required', 'array', 'min:1'],
            'label.*' => [Rule::in(Indikator::LABEL)],
            'pj' => ['array'],
            'pj.*' => ['integer', 'exists:pegawai,id'],
        ];
    }

    public function attributes(): array
    {
        return [
            'kode' => 'kode indikator',
            'tipe_input' => 'tipe input',
            'kelompok_id' => 'klaster/kelompok',
            'sasaran_riil' => 'sasaran riil',
            'sasaran_dkk' => 'sasaran DKK',
            'penyebut_tetap' => 'penyebut tetap',
            'tingkat_mutu' => 'tingkat mutu',
            'pkp_jalur_teks' => 'letak di PKP',
            'pkp_sasaran' => 'sasaran PKP',
            'pkp_target' => 'target PKP',
            'pkp_target_abs' => 'target sasaran (T)',
            'pkp_hitung' => 'capaian setahun (H)',
            'label' => 'label',
        ];
    }

    public function messages(): array
    {
        return [
            'kode.unique' => 'Kode indikator ini sudah dipakai pada tahun yang sama.',
            'label.required' => 'Pilih minimal satu label (SPM, PKP, MUTU, atau INM).',
            'label.min' => 'Pilih minimal satu label (SPM, PKP, MUTU, atau INM).',
            'target.numeric' => 'Target harus berupa angka, mis. 85,5.',
            'sasaran_riil.numeric' => 'Sasaran riil harus berupa angka, mis. 19.800.',
            'sasaran_dkk.numeric' => 'Sasaran DKK harus berupa angka, mis. 20.195.',
        ];
    }

    /** Tulisan asli kolom angka, dipakai untuk memeriksa salah tulis. */
    private array $tulisanAngka = [];

    /** Angka gaya Indonesia dibaca dulu sebelum divalidasi. */
    protected function prepareForValidation(): void
    {
        foreach (['target', 'sasaran_riil', 'sasaran_dkk', 'penyebut_tetap', 'pkp_sasaran', 'pkp_target', 'pkp_target_abs'] as $kolom) {
            $this->tulisanAngka[$kolom] = trim((string) $this->input($kolom));
        }

        $this->merge([
            'kode' => trim((string) $this->input('kode')),
            'nama' => trim((string) $this->input('nama')),
            'kelompok_id' => $this->input('kelompok_id') ?: null,
            'target' => Angka::parse($this->input('target')),
            'sasaran_riil' => Angka::parse($this->input('sasaran_riil')),
            'sasaran_dkk' => Angka::parse($this->input('sasaran_dkk')),
            // Penyebut tetap hanya berlaku untuk indikator rasio.
            'penyebut_tetap' => $this->input('tipe_input') === 'rasio_bulanan' ? Angka::parse($this->input('penyebut_tetap')) : null,
            'tingkat_mutu' => $this->input('tingkat_mutu') ?: null,
            'profil' => $this->boolean('profil'),
            'boleh_lebih_100' => $this->boolean('boleh_lebih_100'),
            // Jawaban Ya/Tidak hanya untuk indikator rasio.
            'ya_tidak' => $this->input('tipe_input') === 'rasio_bulanan' && $this->boolean('ya_tidak'),
            'aktif' => $this->boolean('aktif'),
            'label' => array_values(array_filter((array) $this->input('label', []))),
            'pj' => array_values(array_filter((array) $this->input('pj', []))),
        ]);

        // Isian PKP hanya diubah bila dikirim formulir, supaya data impor
        // Excel PKP tidak terhapus oleh formulir lain.
        foreach (['pkp_sasaran', 'pkp_target', 'pkp_target_abs'] as $kolom) {
            if ($this->has($kolom)) {
                $this->merge([$kolom => Angka::parse($this->input($kolom))]);
            }
        }
        if ($this->has('pkp_hitung')) {
            $this->merge(['pkp_hitung' => $this->input('pkp_hitung') ?: null]);
        }
    }

    /**
     * Tolak kolom angka yang ditulis tetapi tidak terbaca sebagai angka,
     * supaya isinya tidak diam-diam menjadi kosong.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $nama = [
                    'target' => 'Target',
                    'sasaran_riil' => 'Sasaran riil',
                    'sasaran_dkk' => 'Sasaran DKK',
                    'penyebut_tetap' => 'Penyebut tetap',
                    'pkp_sasaran' => 'Sasaran PKP',
                    'pkp_target' => 'Target PKP',
                    'pkp_target_abs' => 'Target sasaran (T)',
                ];

                $jalur = trim((string) $this->input('pkp_jalur_teks'));
                if ($jalur !== '') {
                    $klaster = mb_strtoupper(trim(explode('>', $jalur)[0]));
                    if (! in_array($klaster, ['K1', ...array_values(BacaPkp::LEMBAR)], true)) {
                        $validator->errors()->add('pkp_jalur_teks', 'Letak di PKP harus diawali kode klaster: K1, K2, K3, K4, K5, atau UKMP.');
                    }
                }

                foreach ($this->tulisanAngka as $kolom => $tulisan) {
                    if ($tulisan !== '' && Angka::parse($tulisan) === null) {
                        $validator->errors()->add(
                            $kolom,
                            $nama[$kolom].' tidak terbaca sebagai angka. Tulis seperti 85,5 atau 19.800.'
                        );
                    }
                }
            },
        ];
    }

    /** Hanya kolom milik tabel indikator. */
    public function kolomIndikator(): array
    {
        $kolom = collect($this->validated())->except(['label', 'pj', 'pkp_jalur_teks'])->all();
        $kolom['sifat'] = $kolom['sifat'] ?? 'bulanan';

        // "K2 > Variabel > Sub" menjadi ["K2", "Variabel", "Sub"].
        $jalur = array_values(array_filter(array_map('trim', explode('>', (string) $this->validated('pkp_jalur_teks'))), fn ($b) => $b !== ''));
        if ($jalur !== []) {
            $jalur[0] = mb_strtoupper($jalur[0]);
        }
        if ($this->has('pkp_jalur_teks')) {
            $kolom['pkp_jalur'] = $jalur === [] ? null : $jalur;
        }

        return $kolom;
    }
}
