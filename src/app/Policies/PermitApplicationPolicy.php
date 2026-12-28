<?php

namespace App\Policies;

use App\Models\PermitApplication;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PermitApplicationPolicy
{
    /**
     * Berlaku untuk halaman detail dan semua berkas dokumennya.
     */
    public function view(User $user, PermitApplication $permit): Response
    {
        return $user->hasRole('staf_dinas', 'kepala_dinas') || $this->owns($user, $permit)
            ? Response::allow()
            : Response::deny('Anda tidak memiliki hak akses ke pengajuan izin ini.');
    }

    public function verify(User $user, PermitApplication $permit): Response
    {
        return $user->hasRole('staf_dinas') && $permit->isVerifiable()
            ? Response::allow()
            : Response::deny('Pengajuan ini tidak sedang menunggu verifikasi.');
    }

    public function resubmit(User $user, PermitApplication $permit): Response
    {
        return $this->owns($user, $permit) && $permit->needsRevision()
            ? Response::allow()
            : Response::deny('Pengajuan ini tidak dapat diperbaiki.');
    }

    public function decide(User $user, PermitApplication $permit): Response
    {
        return $user->hasRole('kepala_dinas') && $permit->isAwaitingDecision()
            ? Response::allow()
            : Response::deny('Pengajuan ini tidak sedang menunggu keputusan.');
    }

    private function owns(User $user, PermitApplication $permit): bool
    {
        return $user->hasRole('penyelenggara') && $permit->event->organizer->id_user === $user->id_user;
    }
}
