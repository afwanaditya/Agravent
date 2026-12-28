<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrganizerRequest;
use App\Models\AuditLog;
use App\Models\Organizer;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OrganizerController extends Controller
{
    public function index(): View
    {
        return view('master.penyelenggara.index', [
            'items' => Organizer::with('user')->withCount('events')->orderBy('nama_organisasi')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Organizer);
    }

    public function store(OrganizerRequest $request): RedirectResponse
    {
        $penyelenggara = new Organizer($request->validated());
        AuditLog::saveAndRecord('tambah_penyelenggara', $penyelenggara);

        return redirect()->route('staf_dinas.penyelenggara.index')->with('status', "Penyelenggara {$penyelenggara->nama_organisasi} berhasil ditambahkan.");
    }

    public function edit(Organizer $penyelenggara): View
    {
        return $this->form($penyelenggara);
    }

    public function update(OrganizerRequest $request, Organizer $penyelenggara): RedirectResponse
    {
        AuditLog::saveAndRecord('edit_penyelenggara', $penyelenggara->fill($request->validated()));

        return redirect()->route('staf_dinas.penyelenggara.index')->with('status', "Penyelenggara {$penyelenggara->nama_organisasi} berhasil diperbarui.");
    }

    public function activate(Organizer $penyelenggara): RedirectResponse
    {
        AuditLog::saveAndRecord('aktifkan_penyelenggara', $penyelenggara->fill(['status_verifikasi' => Organizer::STATUS_VERIFIED]));

        return back()->with('status', "Penyelenggara {$penyelenggara->nama_organisasi} berhasil diaktifkan.");
    }

    public function deactivate(Organizer $penyelenggara): RedirectResponse
    {
        AuditLog::saveAndRecord('nonaktifkan_penyelenggara', $penyelenggara->fill(['status_verifikasi' => Organizer::STATUS_INACTIVE]));

        return back()->with('status', "Penyelenggara {$penyelenggara->nama_organisasi} berhasil dinonaktifkan.");
    }

    public function destroy(Organizer $penyelenggara): RedirectResponse
    {
        if ($penyelenggara->events()->exists()) {
            return back()->with('error', "Penyelenggara {$penyelenggara->nama_organisasi} sudah dipakai event sehingga tidak dapat dihapus. Nonaktifkan saja.");
        }

        AuditLog::deleteAndRecord('hapus_penyelenggara', $penyelenggara);

        return back()->with('status', "Penyelenggara {$penyelenggara->nama_organisasi} berhasil dihapus.");
    }

    private function form(Organizer $penyelenggara): View
    {
        $owners = User::query()
            ->whereRelation('role', 'nama_role', 'penyelenggara')
            ->where(fn (Builder $query) => $query
                ->whereDoesntHave('organizer')
                ->when($penyelenggara->exists, fn (Builder $query) => $query->orWhere('id_user', $penyelenggara->id_user)))
            ->orderBy('nama_lengkap')
            ->get();

        return view('master.penyelenggara.form', [
            'penyelenggara' => $penyelenggara,
            'ownerOptions' => $owners->mapWithKeys(fn (User $user): array => [
                $user->id_user => "{$user->nama_lengkap} ({$user->email})",
            ]),
        ]);
    }
}
