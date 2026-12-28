<?php

namespace App\Http\Controllers;

use App\Http\Requests\VerifyPermitRequest;
use App\Models\Event;
use App\Models\PermitApplication;
use App\Models\PermitDocument;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PermitVerificationController extends Controller
{
    public function index(Request $request): View
    {
        $showsAll = $request->query('tampilan') === 'semua';

        $permits = PermitApplication::query()
            ->with(['event.organizer', 'event.category', 'event.location'])
            ->when(
                $showsAll,
                fn (Builder $query) => $query->orderByDesc('id_izin'),
                fn (Builder $query) => $query->whereIn('status_izin', PermitApplication::VERIFIABLE_STATUSES)->orderBy('id_izin'),
            )
            ->paginate(15)
            ->withQueryString();

        return view('izin.antrean', [
            'title' => 'Verifikasi Izin',
            'tabs' => [
                ['label' => 'Perlu diverifikasi', 'url' => route('verifikasi.index'), 'active' => ! $showsAll],
                ['label' => 'Semua pengajuan', 'url' => route('verifikasi.index', ['tampilan' => 'semua']), 'active' => $showsAll],
            ],
            'emptyText' => $showsAll ? 'Belum ada pengajuan izin.' : 'Tidak ada pengajuan yang perlu diverifikasi.',
            'permits' => $permits,
            'conflictsByEvent' => Event::conflictsFor($permits->pluck('event')),
        ]);
    }

    /**
     * Status akhir ditentukan oleh hasil dokumen: satu saja perlu revisi,
     * pengajuan kembali ke penyelenggara.
     */
    public function update(VerifyPermitRequest $request, PermitApplication $izin): RedirectResponse
    {
        $results = $request->validated('dokumen');
        $note = $request->validated('catatan_verifikasi');
        $status = $request->hasDocumentNeedingRevision()
            ? PermitApplication::STATUS_NEEDS_REVISION
            : PermitApplication::STATUS_AWAITING_DECISION;

        DB::transaction(function () use ($request, $izin, $results, $note, $status): void {
            $permit = PermitApplication::whereKey($izin->id_izin)->lockForUpdate()->firstOrFail();
            $documents = $permit->currentDocuments();
            $isUnchanged = $documents->modelKeys() === $izin->currentDocuments()->modelKeys();
            abort_unless($permit->isVerifiable() && $isUnchanged, 409, 'Pengajuan sudah berubah. Muat ulang halaman.');

            foreach ($documents as $document) {
                $result = $results[$document->id_dokumen];
                $document->update([
                    'status_dokumen' => $result['status'],
                    'catatan_revisi' => $result['status'] === PermitDocument::STATUS_NEEDS_REVISION ? $result['catatan'] : null,
                ]);
            }

            $permit->transitionTo($status, $request->user(), $note, [
                'verifikator_id' => $request->user()->id_user,
                'tanggal_verifikasi' => now(),
                'catatan_verifikasi' => $note,
            ]);
        });

        return redirect()->route('verifikasi.index')->with('status', $status === PermitApplication::STATUS_NEEDS_REVISION
            ? "Pengajuan {$izin->nomor_pengajuan} dikembalikan ke penyelenggara untuk direvisi."
            : "Pengajuan {$izin->nomor_pengajuan} diteruskan ke Kepala Dinas.");
    }
}
