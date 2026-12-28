<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserGuideRequest;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\UserGuide;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

/**
 * Pengelolaan panduan oleh admin.
 */
class UserGuideController extends Controller
{
    private const AUDITED_FIELDS = ['judul_panduan', 'id_role', 'versi', 'konten_file', 'updated_by'];

    public function index(): View
    {
        return view('admin.panduan.index', [
            'guides' => UserGuide::with(['role', 'editor'])->orderBy('judul_panduan')->orderBy('id_panduan')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return $this->form(new UserGuide);
    }

    public function store(UserGuideRequest $request): RedirectResponse
    {
        $guide = $this->save($request, new UserGuide);

        return redirect()->route('admin.panduan.index')->with('status', "{$guide->judul_panduan} berhasil ditambahkan.");
    }

    public function edit(UserGuide $panduan): View
    {
        return $this->form($panduan);
    }

    public function update(UserGuideRequest $request, UserGuide $panduan): RedirectResponse
    {
        $previousPath = $panduan->konten_file;
        $this->save($request, $panduan);

        if (! $panduan->wasChanged()) {
            return redirect()->route('admin.panduan.index')->with('status', 'Tidak ada data yang diubah.');
        }

        if ($panduan->konten_file !== $previousPath) {
            UserGuide::deleteFile($previousPath);
        }

        return redirect()->route('admin.panduan.index')->with('status', "{$panduan->judul_panduan} berhasil diperbarui.");
    }

    public function destroy(UserGuide $panduan): RedirectResponse
    {
        DB::transaction(function () use ($panduan): void {
            $panduan->delete();
            AuditLog::record('hapus_panduan', $panduan, before: $panduan->only(self::AUDITED_FIELDS));
        });
        UserGuide::deleteFile($panduan->konten_file);

        return redirect()->route('admin.panduan.index')->with('status', "{$panduan->judul_panduan} berhasil dihapus.");
    }

    /**
     * Berkas baru dihapus lagi jika data gagal disimpan.
     */
    private function save(UserGuideRequest $request, UserGuide $guide): UserGuide
    {
        $guide->fill($request->guideAttributes());
        $newPath = $request->hasFile('berkas') ? UserGuide::storeFile($request->file('berkas')) : null;

        if ($newPath !== null) {
            $guide->konten_file = $newPath;
        }

        if (! $guide->isDirty()) {
            return $guide;
        }

        $guide->updated_by = $request->user()->id_user;
        $isNew = ! $guide->exists;
        $before = $isNew ? null : array_intersect_key($guide->getOriginal(), array_flip(self::AUDITED_FIELDS));

        try {
            DB::transaction(function () use ($guide, $isNew, $before): void {
                $guide->save();
                AuditLog::record($isNew ? 'tambah_panduan' : 'edit_panduan', $guide, $before, $guide->only(self::AUDITED_FIELDS));
            });
        } catch (Throwable $exception) {
            UserGuide::deleteFile($newPath);

            throw $exception;
        }

        return $guide;
    }

    private function form(UserGuide $guide): View
    {
        return view('admin.panduan.form', [
            'guide' => $guide,
            'audienceOptions' => [
                UserGuideRequest::PUBLIC_AUDIENCE => UserGuide::PUBLIC_LABEL.' (tanpa login)',
            ] + UserGuide::audienceRoles()->mapWithKeys(fn (Role $role): array => [$role->id_role => $role->label()])->all(),
        ]);
    }
}
