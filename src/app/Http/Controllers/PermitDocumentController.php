<?php

namespace App\Http\Controllers;

use App\Models\PermitDocument;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PermitDocumentController extends Controller
{
    public function show(PermitDocument $dokumen): StreamedResponse
    {
        return $this->respond($dokumen, 'inline');
    }

    public function download(PermitDocument $dokumen): StreamedResponse
    {
        return $this->respond($dokumen, 'attachment');
    }

    private function respond(PermitDocument $document, string $disposition): StreamedResponse
    {
        Gate::authorize('view', $document->application);

        $disk = Storage::disk(PermitDocument::DISK);
        abort_unless($disk->exists($document->path_file), 404, 'Berkas tidak ditemukan.');

        return $disk->response($document->path_file, $document->nama_file, [
            'Content-Type' => $document->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], $disposition);
    }
}
