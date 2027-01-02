<?php

namespace App\View\Composers;

use App\Models\Event;
use App\Models\PermitApplication;
use App\Models\PermitStatusHistory;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Data tampilan detail pengajuan izin: bentrok yang belum lewat, bulan untuk
 * tautan kalender, dan langkah riwayat. Hanya membaca data.
 */
class PermitDetailComposer
{
    private const VERIFICATION_STEP = 'Verifikasi staf Dinas';

    private const DECISION_STEP = 'Keputusan Kepala Dinas';

    public function compose(View $view): void
    {
        ['permit' => $permit, 'conflicts' => $conflicts] = $view->getData();
        $event = $permit->event;
        $conflicts = $conflicts->filter(fn (Event $other): bool => $event->hasUpcomingConflictWith($other))->values();
        $today = CarbonImmutable::parse(now('Asia/Jakarta')->toDateString());

        $view->with([
            'conflicts' => $conflicts,
            'seesConflicts' => Gate::allows('viewConflicts', $event),
            'conflictMonth' => $conflicts->isEmpty() ? null : $event->tanggal_mulai->max($conflicts->first()->tanggal_mulai)->max($today)->format('Y-m'),
            'timeline' => $this->pastSteps($permit),
            'nextSteps' => $this->nextSteps($permit),
        ]);
    }

    /**
     * Dari log status; bila kosong, disusun dari tanggal yang tersimpan di pengajuan.
     *
     * @return array<int, array{title: string, at: CarbonInterface, by: ?string, note: ?string}>
     */
    private function pastSteps(PermitApplication $permit): array
    {
        if ($permit->histories->isNotEmpty()) {
            return $permit->histories->map(fn (PermitStatusHistory $history): array => $this->step(
                $history->status_sebelum !== null && $history->status_sesudah === PermitApplication::STATUS_SUBMITTED
                    ? 'Diajukan kembali'
                    : $this->stepTitle($history->status_sesudah),
                $history->changed_at,
                $history->changer,
                $history->catatan,
            ))->all();
        }

        $verifiedStatus = $permit->needsRevision() || $permit->isVerifiable()
            ? PermitApplication::STATUS_NEEDS_REVISION
            : PermitApplication::STATUS_AWAITING_DECISION;

        return array_values(array_filter([
            $this->step($this->stepTitle(PermitApplication::STATUS_SUBMITTED), $permit->tanggal_pengajuan, $permit->submitter),
            $permit->tanggal_verifikasi ? $this->step($this->stepTitle($verifiedStatus), $permit->tanggal_verifikasi, $permit->verifier) : null,
            $permit->tanggal_keputusan ? $this->step($this->stepTitle($permit->status_izin), $permit->tanggal_keputusan, $permit->decisionMaker) : null,
        ]));
    }

    /**
     * Langkah menurut alur status; yang pertama sedang berjalan.
     *
     * @return array<int, string>
     */
    private function nextSteps(PermitApplication $permit): array
    {
        return match (true) {
            $permit->isVerifiable() => [self::VERIFICATION_STEP, self::DECISION_STEP],
            $permit->needsRevision() => ['Perbaikan oleh penyelenggara', self::VERIFICATION_STEP, self::DECISION_STEP],
            $permit->isAwaitingDecision() => [self::DECISION_STEP],
            default => [],
        };
    }

    private function stepTitle(string $status): string
    {
        return $status === PermitApplication::STATUS_AWAITING_DECISION
            ? 'Diteruskan ke Kepala Dinas'
            : PermitApplication::STATUS_LABELS[$status];
    }

    /**
     * @return array{title: string, at: CarbonInterface, by: ?string, note: ?string}
     */
    private function step(string $title, CarbonInterface $at, ?User $by, ?string $note = null): array
    {
        return ['title' => $title, 'at' => $at->timezone('Asia/Jakarta'), 'by' => $by?->nama_lengkap, 'note' => $note];
    }
}
