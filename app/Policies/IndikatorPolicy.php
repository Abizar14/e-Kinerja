<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Models\Indikator;
use App\Models\User;
use App\Support\HakAkses;
use Illuminate\Auth\Access\Response;

/**
 * Aturan per indikator, terutama alur penetapan
 * Draf -> Diusulkan -> Ditetapkan.
 */
class IndikatorPolicy
{
    public function lihat(User $user): bool
    {
        return $user->punyaPeran(...HakAkses::peranUntuk('lihat-data'));
    }

    public function tambah(User $user): bool
    {
        return $user->punyaPeran(...HakAkses::peranUntuk('kelola-indikator'));
    }

    public function ubah(User $user, Indikator $indikator): bool
    {
        // Kepala Puskesmas boleh merapikan indikator yang sudah ditetapkan.
        if ($user->adalahKapus()) {
            return true;
        }

        return $user->punyaPeran(...HakAkses::peranUntuk('kelola-indikator'));
    }

    /** Mengusulkan indikator draf agar ditetapkan Kepala Puskesmas. */
    public function usulkan(User $user, Indikator $indikator): Response
    {
        if (! $user->punyaPeran(...HakAkses::peranUntuk('usulkan-indikator'))) {
            return Response::deny('Peran Anda tidak berhak mengusulkan indikator.');
        }

        if ($indikator->status !== 'draf') {
            return Response::deny('Hanya indikator berstatus draf yang dapat diusulkan.');
        }

        return Response::allow();
    }

    /** Menetapkan indikator; hanya Kepala Puskesmas. */
    public function tetapkan(User $user, Indikator $indikator): Response
    {
        if (! $user->punyaPeran(Peran::Kapus->value)) {
            return Response::deny('Hanya Kepala Puskesmas yang dapat menetapkan indikator.');
        }

        if ($indikator->status === 'ditetapkan') {
            return Response::deny('Indikator ini sudah ditetapkan.');
        }

        if ($indikator->targetWajib() && $indikator->target === null) {
            return Response::deny('Target indikator masih kosong, jadi belum dapat ditetapkan.');
        }

        return Response::allow();
    }

    /** Mengembalikan indikator ke status draf. */
    public function kembalikan(User $user, Indikator $indikator): Response
    {
        if (! $user->punyaPeran(...HakAkses::peranUntuk('kembalikan-draf'))) {
            return Response::deny('Peran Anda tidak berhak mengembalikan indikator ke draf.');
        }

        if ($indikator->status === 'draf') {
            return Response::deny('Indikator ini sudah berstatus draf.');
        }

        return Response::allow();
    }
}
