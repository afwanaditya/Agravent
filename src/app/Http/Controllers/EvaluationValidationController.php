<?php

namespace App\Http\Controllers;

use App\Http\Requests\ValidateEvaluationRequest;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventEvaluation;
use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EvaluationValidationController extends Controller
{
    public function index(): View
    {
        return view('evaluasi.antrean', [
            'evaluations' => EventEvaluation::query()
                ->with(['event.organizer', 'submitter'])
                ->where('status_validasi', EventEvaluation::STATUS_PENDING)
                ->orderBy('id_evaluasi')
                ->paginate(15),
        ]);
    }

    /**
     * Staf boleh memvalidasi data yang ia isi sendiri. Pengisi ikut dicatat di
     * audit log agar kasus seperti itu dapat ditelusuri.
     */
    public function update(ValidateEvaluationRequest $request, Event $event): RedirectResponse
    {
        $isValidated = $request->validated('status_validasi') === EventEvaluation::STATUS_VALIDATED;

        $changes = $isValidated
            ? [
                'status_validasi' => EventEvaluation::STATUS_VALIDATED,
                'catatan_validasi' => null,
                'validator_id' => $request->user()->id_user,
                'validated_at' => now(),
            ]
            : $request->validated();

        DB::transaction(function () use ($event, $changes, $isValidated): void {
            $evaluation = EventEvaluation::whereKey($event->evaluation->id_evaluasi)->lockForUpdate()->firstOrFail();
            abort_unless($evaluation->isPending(), 409, 'Data evaluasi sudah diproses. Muat ulang halaman.');

            $auditedFields = ['submitted_by', ...array_keys($changes)];
            $before = $evaluation->only($auditedFields);
            $evaluation->update($changes);

            AuditLog::record($isValidated ? 'VALIDATE_EVAL' : 'RETURN_EVAL', $evaluation, $before, $evaluation->only($auditedFields));
            Notification::sendForEvaluation($evaluation);
        });

        return redirect()->route('validasi.index')->with('status', $isValidated
            ? "Data evaluasi {$event->nama_event} berhasil divalidasi."
            : "Data evaluasi {$event->nama_event} dikembalikan untuk revisi.");
    }
}
