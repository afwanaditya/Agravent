<?php

namespace App\Http\Controllers;

use App\Http\Requests\EventPromotionRequest;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventPromotion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class EventPromotionController extends Controller
{
    public function index(): View
    {
        return view('promosi.index', [
            'events' => Event::query()
                ->with('promotion.editor')
                ->where('status_event', Event::STATUS_PUBLISHED)
                ->orHas('promotion')
                ->orderByDesc('tanggal_mulai')
                ->orderByDesc('id_event')
                ->paginate(15),
        ]);
    }

    public function edit(Event $event): View
    {
        return view('promosi.form', [
            'event' => $event,
            'promotion' => $event->promotion ?? new EventPromotion,
        ]);
    }

    public function update(EventPromotionRequest $request, Event $event): RedirectResponse
    {
        $promotion = $event->promotion ?? $event->promotion()->make();
        $previousPosterPath = $promotion->poster_path;
        $attributes = [
            ...$request->safe()->except('poster'),
            'updated_by' => $request->user()->id_user,
        ];

        if ($attributes['status_publikasi'] === EventPromotion::STATUS_LIVE && $promotion->tanggal_publikasi === null) {
            $attributes['tanggal_publikasi'] = now();
        }

        $newPosterPath = null;

        if ($request->hasFile('poster')) {
            $newPosterPath = EventPromotion::storePoster($request->file('poster'))
                ?? throw ValidationException::withMessages(['poster' => 'Gambar poster tidak dapat dibaca. Gunakan berkas lain.']);
            $attributes['poster_path'] = $newPosterPath;
        }

        try {
            AuditLog::saveAndRecord($promotion->exists ? 'edit_promosi' : 'tambah_promosi', $promotion->fill($attributes));
        } catch (Throwable $exception) {
            EventPromotion::deletePoster($newPosterPath);

            throw $exception;
        }

        if ($newPosterPath !== null) {
            EventPromotion::deletePoster($previousPosterPath);
        }

        return redirect()->route('promosi.edit', $event)->with('status', 'Materi promosi berhasil disimpan.');
    }
}
