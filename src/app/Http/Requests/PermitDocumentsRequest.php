<?php

namespace App\Http\Requests;

use App\Models\PermitDocument;

abstract class PermitDocumentsRequest extends IndonesianFormRequest
{
    /**
     * @return array<string, string|array<string, string>>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'dokumen.*.required' => ':Attribute wajib diunggah.',
            'dokumen.*.file' => ':Attribute harus berupa berkas.',
            'dokumen.*.uploaded' => ':Attribute gagal diunggah. Pastikan ukurannya maksimal 5 MB.',
            'dokumen.*.mimetypes' => ':Attribute harus berupa berkas PDF, JPG, atau PNG.',
            'dokumen.*.extensions' => ':Attribute harus berupa berkas PDF, JPG, atau PNG.',
            'dokumen.*.max' => 'Ukuran :attribute maksimal 5 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = ['id_event' => 'event'];

        foreach (PermitDocument::TYPES as $type => $label) {
            $attributes["dokumen.{$type}"] = $label;
        }

        return $attributes;
    }
}
