<?php

namespace App\Http\Controllers;

use App\Http\Requests\DecidePermitRequest;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\PermitApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PermitDecisionController extends Controller
{
    public function index(Request $request): View
    {
        $showsDecided = $request->query('tampilan') === 'diputus';
        $query = PermitApplication::with(['event.organizer', 'event.category', 'event.location']);

        if ($showsDecided) {
            $query->whereIn('status_izin', PermitApplication::DECISION_STATUSES)->orderByDesc('tanggal_keputusan');
        } else {
            $query->where('status_izin', PermitApplication::STATUS_AWAITING_DECISION)->orderBy('tanggal_verifikasi');
        }

        $permits = $query->paginate(15)->withQueryString();

        return view('izin.antrean', [
            'title' => 'Persetujuan Izin',
            'permits' => $permits,
            'conflictsByEvent' => Event::conflictsFor($permits->pluck('event')),
            'tabs' => [
                ['label' => 'Menunggu keputusan', 'url' => route('persetujuan.index'), 'active' => ! $showsDecided],
                ['label' => 'Sudah diputus', 'url' => route('persetujuan.index', ['tampilan' => 'diputus']), 'active' => $showsDecided],
            ],
            'emptyText' => $showsDecided ? 'Belum ada pengajuan yang diputus.' : 'Tidak ada pengajuan yang menunggu keputusan.',
        ]);
    }

    public function update(DecidePermitRequest $request, PermitApplication $izin): RedirectResponse
    {
        $decision = $request->validated('keputusan');
        $reason = $request->validated('alasan_keputusan');
        $isApproved = $decision === PermitApplication::STATUS_APPROVED;

        DB::transaction(function () use ($request, $izin, $decision, $reason, $isApproved): void {
            $permit = PermitApplication::whereKey($izin->id_izin)->lockForUpdate()->firstOrFail();
            abort_unless($permit->isAwaitingDecision(), 409, 'Pengajuan sudah diputus. Muat ulang halaman.');

            $auditedFields = ['status_izin', 'pengambil_keputusan_id', 'alasan_keputusan'];
            $before = $permit->only($auditedFields);

            $permit->transitionTo($decision, $request->user(), $reason, [
                'pengambil_keputusan_id' => $request->user()->id_user,
                'alasan_keputusan' => $reason,
                'tanggal_keputusan' => now(),
            ]);

            AuditLog::record($isApproved ? 'APPROVE_PERMIT' : 'REJECT_PERMIT', $permit, $before, $permit->only($auditedFields));
        });

        return redirect()->route('persetujuan.index')
            ->with('status', "Pengajuan {$izin->nomor_pengajuan} ".($isApproved ? 'disetujui.' : 'ditolak.'));
    }
}
