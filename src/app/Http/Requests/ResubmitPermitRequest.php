<?php

namespace App\Http\Requests;

use App\Models\PermitDocument;

class ResubmitPermitRequest extends PermitDocumentsRequest
{
    /**
     * Hanya dokumen yang perlu revisi yang divalidasi; unggahan lain diabaikan.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return $this->route('izin')->currentDocuments()
            ->where('status_dokumen', PermitDocument::STATUS_NEEDS_REVISION)
            ->mapWithKeys(fn (PermitDocument $document): array => [
                "dokumen.{$document->jenis_dokumen}" => ['bail', 'required', ...PermitDocument::fileRules()],
            ])
            ->put('catatan_perbaikan', ['nullable', 'string', 'max:2000'])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [...parent::attributes(), 'catatan_perbaikan' => 'catatan perbaikan'];
    }
}
