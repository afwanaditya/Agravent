<?php

namespace App\Http\Controllers;

use App\Http\Requests\EventStatusRequest;
use App\Models\AuditLog;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class EventStatusController extends Controller
{
    /**
     * Alasan pembatalan dihapus saat event diaktifkan lagi, agar portal tidak
     * menampilkannya sebagai alasan perubahan jadwal. Nilai lamanya tetap ada
     * di audit log.
     */
    public function update(EventStatusRequest $request, Event $event): RedirectResponse
    {
        $attributes = $request->validated();

        if ($event->isCancelled()) {
            $attributes['alasan_perubahan'] = null;
        }

        $this->changeStatus($event, $attributes, 'ubah_status_event');

        $label = Event::STATUS_LABELS[$event->status_event];

        return redirect()->route('event.show', $event)->with('status', "Status event diubah menjadi {$label}.");
    }

    /**
     * Penyelenggara mengembalikan event yang sudah direvisi ke draft.
     */
    public function resubmit(Event $event): RedirectResponse
    {
        $this->changeStatus($event, ['status_event' => Event::STATUS_DRAFT], 'ajukan_ulang_event');

        return redirect()->route('event.show', $event)
            ->with('status', 'Event berhasil diajukan ulang dan menunggu pemeriksaan staf dinas.');
    }

    /**
     * @param  array<string, string|null>  $attributes
     */
    private function changeStatus(Event $event, array $attributes, string $action): void
    {
        $before = $event->only(array_keys($attributes));

        DB::transaction(function () use ($event, $attributes, $action, $before): void {
            $event->update($attributes);
            AuditLog::record($action, $event, $before, $attributes);
        });
    }
}
