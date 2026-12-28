<?php

namespace App\Http\Controllers;

use App\Models\UserGuide;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Membaca panduan, untuk user yang login maupun pengunjung portal.
 */
class GuideReaderController extends Controller
{
    public function index(Request $request): View
    {
        return view('panduan.index', [
            'guides' => UserGuide::visibleTo($request->user())->with('role')->orderBy('judul_panduan')->orderBy('id_panduan')->get(),
        ]);
    }

    public function show(UserGuide $panduan): View
    {
        return view('panduan.show', ['guide' => $panduan]);
    }

    public function publicIndex(): View
    {
        return view('portal.panduan.index', [
            'guides' => UserGuide::public()->orderBy('judul_panduan')->orderBy('id_panduan')->get(),
        ]);
    }

    public function publicShow(UserGuide $panduan): View
    {
        abort_unless($panduan->isPublic(), 403, 'Panduan ini tidak tersedia untuk publik.');

        return view('portal.panduan.show', ['guide' => $panduan]);
    }

    public function file(UserGuide $panduan): StreamedResponse
    {
        return $this->respond($panduan, 'inline');
    }

    public function download(UserGuide $panduan): StreamedResponse
    {
        return $this->respond($panduan, 'attachment');
    }

    private function respond(UserGuide $guide, string $disposition): StreamedResponse
    {
        $disk = Storage::disk(UserGuide::DISK);
        abort_unless($disk->exists($guide->konten_file), 404, 'Berkas tidak ditemukan.');

        return $disk->response($guide->konten_file, $guide->downloadName(), [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], $disposition);
    }
}
