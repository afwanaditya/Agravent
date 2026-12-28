<?php

namespace App\Http\Controllers;

use App\Http\Requests\EventRequest;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Location;
use App\Models\Organizer;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('event.index', [
            'events' => Event::query()
                ->with(['category', 'location', 'organizer', 'permitApplications'])
                ->when(
                    ! $user->hasRole('staf_dinas'),
                    fn (Builder $query) => $query->whereRelation('organizer', 'id_user', $user->id_user),
                )
                ->orderByDesc('tanggal_mulai')
                ->orderByDesc('id_event')
                ->paginate(15),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if (! $this->canCreate($request->user())) {
            return $this->redirectWithoutActiveOrganizer();
        }

        return $this->form(new Event);
    }

    public function store(EventRequest $request): RedirectResponse
    {
        $user = $request->user();

        if (! $this->canCreate($user)) {
            return $this->redirectWithoutActiveOrganizer();
        }

        $event = new Event([
            'id_penyelenggara' => $user->organizer?->id_penyelenggara,
            ...$request->validated(),
            'created_by' => $user->id_user,
            'status_event' => Event::STATUS_DRAFT,
        ]);
        AuditLog::saveAndRecord('tambah_event', $event);

        return redirect()->route('event.show', $event)->with('status', "Draf event {$event->nama_event} berhasil disimpan.");
    }

    public function show(Request $request, Event $event): View
    {
        $user = $request->user();

        return view('event.show', [
            'event' => $event->load(['category', 'location', 'organizer', 'creator']),
            'conflicts' => $user->can('viewConflicts', $event) ? $event->conflicts() : collect(),
            'editDeniedReason' => $user->hasRole('penyelenggara') ? Gate::inspect('update', $event)->message() : null,
        ]);
    }

    public function edit(Event $event): View
    {
        return $this->form($event);
    }

    public function update(EventRequest $request, Event $event): RedirectResponse
    {
        AuditLog::saveAndRecord('edit_event', $event->fill($request->validated()));

        return redirect()->route('event.show', $event)->with('status', "Event {$event->nama_event} berhasil diperbarui.");
    }

    private function form(Event $event): View
    {
        return view('event.form', [
            'event' => $event,
            'categoryOptions' => EventCategory::active()->orderBy('nama_kategori')->pluck('nama_kategori', 'id_kategori'),
            'locationOptions' => Location::active()->orderBy('nama_lokasi')->pluck('nama_lokasi', 'id_lokasi'),
            'organizerOptions' => Organizer::active()->orderBy('nama_organisasi')->pluck('nama_organisasi', 'id_penyelenggara'),
        ]);
    }

    private function canCreate(User $user): bool
    {
        return $user->hasRole('staf_dinas') || ($user->organizer?->isActive() ?? false);
    }

    private function redirectWithoutActiveOrganizer(): RedirectResponse
    {
        return redirect()->route('event.index')
            ->with('error', 'Akun Anda belum terhubung dengan penyelenggara yang terverifikasi. Hubungi staf dinas.');
    }
}
