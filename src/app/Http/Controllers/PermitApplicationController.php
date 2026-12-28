<?php

namespace App\Http\Controllers;

use App\Http\Requests\ResubmitPermitRequest;
use App\Http\Requests\StorePermitRequest;
use App\Models\Event;
use App\Models\PermitApplication;
use App\Models\PermitDocument;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PermitApplicationController extends Controller
{
    public function index(Request $request): View
    {
        return view('izin.index', [
            'permits' => PermitApplication::query()
                ->with('event')
                ->whereHas('event.organizer', fn (Builder $query) => $query->where('id_user', $request->user()->id_user))
                ->orderByDesc('id_izin')
                ->paginate(15),
        ]);
    }

    public function create(Request $request): View
    {
        return view('izin.create', [
            'events' => Event::eligibleForPermit($request->user())
                ->with(['category', 'location', 'organizer'])
                ->orderBy('nama_event')
                ->get(),
        ]);
    }

    public function store(StorePermitRequest $request): RedirectResponse
    {
        $user = $request->user();
        $eventId = $request->integer('id_event');

        $permit = $this->withStoredDocuments(
            $request->validated('dokumen'),
            fn (array $documents): PermitApplication => retry(
                5,
                fn () => DB::transaction(function () use ($user, $eventId, $documents): PermitApplication {
                    Event::whereKey($eventId)->lockForUpdate()->first();

                    if (Event::eligibleForPermit($user)->whereKey($eventId)->doesntExist()) {
                        throw ValidationException::withMessages(['id_event' => 'Event ini sudah memiliki pengajuan izin.']);
                    }

                    $permit = new PermitApplication([
                        'id_event' => $eventId,
                        'submitted_by' => $user->id_user,
                        'nomor_pengajuan' => PermitApplication::nextNumber(),
                        'tanggal_pengajuan' => now(),
                    ]);
                    $permit->transitionTo(PermitApplication::STATUS_SUBMITTED, $user);
                    $permit->documents()->createMany($documents);

                    return $permit;
                }),
                when: fn (Throwable $exception): bool => $exception instanceof UniqueConstraintViolationException,
            ),
        );

        return redirect()->route('izin.show', $permit)
            ->with('status', "Pengajuan izin {$permit->nomor_pengajuan} berhasil dikirim.");
    }

    public function show(Request $request, PermitApplication $izin): View
    {
        $izin->load(['event.organizer', 'event.location', 'event.category', 'documents', 'submitter', 'verifier', 'decisionMaker', 'histories.changer']);

        return view('izin.show', [
            'permit' => $izin,
            'currentDocuments' => $izin->currentDocuments(),
            'conflicts' => $request->user()->can('viewConflicts', $izin->event) ? $izin->event->conflicts() : collect(),
        ]);
    }

    /**
     * Dokumen lama tidak disentuh; perbaikan menjadi baris baru dengan versi berikutnya.
     */
    public function resubmit(ResubmitPermitRequest $request, PermitApplication $izin): RedirectResponse
    {
        $this->withStoredDocuments(
            $request->validated('dokumen'),
            fn (array $documents) => DB::transaction(function () use ($request, $izin, $documents): void {
                $permit = PermitApplication::whereKey($izin->id_izin)->lockForUpdate()->firstOrFail();
                abort_unless($permit->needsRevision(), 409, 'Status pengajuan sudah berubah. Muat ulang halaman.');

                $versions = $permit->currentDocuments()->pluck('versi_unggah', 'jenis_dokumen');

                foreach ($documents as $document) {
                    $permit->documents()->create([
                        ...$document,
                        'versi_unggah' => $versions[$document['jenis_dokumen']] + 1,
                    ]);
                }

                $permit->transitionTo(PermitApplication::STATUS_SUBMITTED, $request->user(), $request->validated('catatan_perbaikan'), [
                    'versi_pengajuan' => $permit->versi_pengajuan + 1,
                ]);
            }),
        );

        return redirect()->route('izin.show', $izin)
            ->with('status', "Perbaikan pengajuan {$izin->nomor_pengajuan} berhasil dikirim.");
    }

    /**
     * Menyimpan berkas lalu menjalankan $save. Jika $save gagal, berkas yang
     * baru disimpan dihapus agar tidak tertinggal tanpa baris database.
     *
     * @template TResult
     *
     * @param  array<string, UploadedFile>  $files
     * @param  Closure(array<int, array<string, mixed>>): TResult  $save
     * @return TResult
     */
    private function withStoredDocuments(array $files, Closure $save): mixed
    {
        $documents = [];

        try {
            foreach ($files as $type => $file) {
                $documents[] = PermitDocument::storeUpload($type, $file);
            }

            return $save($documents);
        } catch (Throwable $exception) {
            rescue(fn () => Storage::disk(PermitDocument::DISK)->delete(array_filter(array_column($documents, 'path_file'))));

            throw $exception;
        }
    }
}
