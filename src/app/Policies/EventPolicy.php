<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\EventEvaluation;
use App\Models\PermitApplication;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class EventPolicy
{
    public function view(User $user, Event $event): Response
    {
        return $user->hasRole('staf_dinas', 'kepala_dinas') || $this->owns($user, $event)
            ? Response::allow()
            : Response::deny('Anda tidak memiliki hak akses ke event ini.');
    }

    public function update(User $user, Event $event): Response
    {
        if ($user->hasRole('staf_dinas')) {
            return Response::allow();
        }

        if (! $this->owns($user, $event)) {
            return Response::deny('Anda tidak memiliki hak akses ke event ini.');
        }

        if (! $event->isEditableByOrganizer()) {
            return Response::deny('Hanya event berstatus Draf atau Perlu revisi yang dapat diedit.');
        }

        $permit = $event->lockingPermit();

        if ($permit === null) {
            return Response::allow();
        }

        $statusLabel = PermitApplication::STATUS_LABELS[$permit->status_izin];

        return Response::deny(
            "Event tidak dapat diedit karena pengajuan izin {$permit->nomor_pengajuan} berstatus \"{$statusLabel}\". "
            .'Event dapat diedit lagi jika izinnya perlu revisi atau ditolak. Hubungi staf dinas untuk perubahan lain.'
        );
    }

    public function changeStatus(User $user, Event $event): bool
    {
        return $user->hasRole('staf_dinas');
    }

    public function resubmit(User $user, Event $event): bool
    {
        return $this->owns($user, $event) && $event->status_event === Event::STATUS_REVISION;
    }

    public function viewConflicts(User $user, Event $event): bool
    {
        return $user->hasRole('staf_dinas', 'kepala_dinas');
    }

    public function viewEvaluation(User $user, Event $event): Response
    {
        return $user->hasRole('staf_dinas') || $this->owns($user, $event)
            ? Response::allow()
            : Response::deny('Anda tidak memiliki hak akses ke evaluasi event ini.');
    }

    /**
     * Berlaku untuk mengisi evaluasi baru dan memperbaiki yang sudah ada.
     */
    public function fillEvaluation(User $user, Event $event): Response
    {
        $isStaff = $user->hasRole('staf_dinas');

        if (! $isStaff && ! $this->owns($user, $event)) {
            return Response::deny('Anda tidak memiliki hak akses ke evaluasi event ini.');
        }

        if (! $event->isCompleted()) {
            return Response::deny('Evaluasi hanya dapat diisi setelah event selesai dilaksanakan.');
        }

        if ($event->isCancelled()) {
            return Response::deny('Event yang dibatalkan tidak dapat dievaluasi.');
        }

        if (! $isStaff && $event->status_event !== Event::STATUS_PUBLISHED) {
            return Response::deny('Evaluasi hanya dapat diisi untuk event berstatus Terpublikasi.');
        }

        $evaluation = $event->evaluation;

        if ($evaluation === null) {
            return Response::allow();
        }

        if ($evaluation->submitted_by !== $user->id_user) {
            return Response::deny('Evaluasi event ini sudah diisi oleh pengguna lain.');
        }

        return $evaluation->isEditable()
            ? Response::allow()
            : Response::deny('Data evaluasi berstatus "'.EventEvaluation::STATUS_LABELS[$evaluation->status_validasi].'" tidak dapat diedit.');
    }

    public function validateEvaluation(User $user, Event $event): Response
    {
        return $user->hasRole('staf_dinas') && $event->evaluation?->isPending()
            ? Response::allow()
            : Response::deny('Data evaluasi ini tidak sedang menunggu validasi.');
    }

    private function owns(User $user, Event $event): bool
    {
        return $user->hasRole('penyelenggara') && $event->organizer->id_user === $user->id_user;
    }
}
