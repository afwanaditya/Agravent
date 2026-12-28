<?php

namespace App\Http\Controllers;

use App\Http\Requests\EventEvaluationRequest;
use App\Models\Event;
use App\Models\EventEvaluation;
use App\Models\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EventEvaluationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('evaluasi.index', [
            'events' => Event::query()
                ->with(['organizer', 'evaluation'])
                ->where(fn (Builder $query) => $query
                    ->where(fn (Builder $query) => $query->completed()->where('status_event', '!=', Event::STATUS_CANCELLED))
                    ->orHas('evaluation'))
                ->when($user->hasRole('penyelenggara'), fn (Builder $query) => $query
                    ->whereRelation('organizer', 'id_user', $user->id_user)
                    ->where(fn (Builder $query) => $query->where('status_event', Event::STATUS_PUBLISHED)->orHas('evaluation')))
                ->orderByDesc('tanggal_selesai')
                ->orderByDesc('id_event')
                ->paginate(15),
        ]);
    }

    public function show(Event $event): View
    {
        abort_if($event->evaluation === null, 404, 'Event ini belum memiliki data evaluasi.');

        return view('evaluasi.show', [
            'event' => $event->load(['organizer', 'category', 'location']),
            'evaluation' => $event->evaluation->load(['submitter', 'validator']),
        ]);
    }

    public function edit(Event $event): View
    {
        return view('evaluasi.form', [
            'event' => $event,
            'evaluation' => $event->evaluation ?? new EventEvaluation,
        ]);
    }

    /**
     * Baris event dikunci agar dua pengiriman bersamaan tidak membuat dua
     * evaluasi, lalu hak akses diperiksa lagi dengan data terbaru.
     */
    public function update(EventEvaluationRequest $request, Event $event): RedirectResponse
    {
        DB::transaction(function () use ($request, $event): void {
            $lockedEvent = Event::whereKey($event->id_event)->lockForUpdate()->firstOrFail();
            Gate::authorize('fillEvaluation', $lockedEvent);

            $evaluation = $lockedEvent->evaluation ?? new EventEvaluation([
                'id_event' => $lockedEvent->id_event,
                'submitted_by' => $request->user()->id_user,
            ]);

            $evaluation->fill([
                ...$request->safe()->only(['sumber_data', 'periode_pengumpulan']),
                ...$request->indicators(),
            ]);

            if ($request->isSubmission()) {
                $evaluation->status_validasi = EventEvaluation::STATUS_PENDING;
            }

            $evaluation->save();

            if ($request->isSubmission()) {
                Notification::sendForEvaluation($evaluation);
            }
        });

        return redirect()->route('evaluasi.show', $event)->with('status', $request->isSubmission()
            ? 'Data evaluasi berhasil dikirim dan menunggu validasi staf dinas.'
            : 'Draf evaluasi berhasil disimpan.');
    }
}
