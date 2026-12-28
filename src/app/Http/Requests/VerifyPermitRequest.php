<?php

namespace App\Http\Requests;

use App\Models\PermitDocument;
use Illuminate\Validation\Rule;

class VerifyPermitRequest extends IndonesianFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'catatan_verifikasi' => [Rule::requiredIf($this->hasDocumentNeedingRevision()), 'nullable', 'string', 'max:2000'],
        ];

        foreach ($this->route('izin')->currentDocuments() as $document) {
            $key = "dokumen.{$document->id_dokumen}";
            $rules["{$key}.status"] = ['bail', 'required', 'string', Rule::in([PermitDocument::STATUS_VALID, PermitDocument::STATUS_NEEDS_REVISION])];
            $rules["{$key}.catatan"] = ["required_if:{$key}.status,".PermitDocument::STATUS_NEEDS_REVISION, 'nullable', 'string', 'max:2000'];
        }

        return $rules;
    }

    public function hasDocumentNeedingRevision(): bool
    {
        return $this->route('izin')->currentDocuments()->contains(
            fn (PermitDocument $document): bool => $this->input("dokumen.{$document->id_dokumen}.status") === PermitDocument::STATUS_NEEDS_REVISION
        );
    }

    /**
     * @return array<string, string|array<string, string>>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'dokumen.*.status.required' => 'Pilih hasil pemeriksaan :attribute.',
            'dokumen.*.catatan.required_if' => ':Attribute wajib diisi karena dokumen perlu revisi.',
            'catatan_verifikasi.required' => 'Catatan verifikasi wajib diisi karena ada dokumen yang perlu revisi.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = ['catatan_verifikasi' => 'catatan verifikasi'];

        foreach ($this->route('izin')->currentDocuments() as $document) {
            $label = PermitDocument::TYPES[$document->jenis_dokumen];
            $attributes["dokumen.{$document->id_dokumen}.status"] = $label;
            $attributes["dokumen.{$document->id_dokumen}.catatan"] = "catatan {$label}";
        }

        return $attributes;
    }
}
