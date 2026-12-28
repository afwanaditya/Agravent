<?php

namespace App\Http\Requests;

use App\Models\Event;
use App\Models\PermitDocument;
use Illuminate\Validation\Rule;

class StorePermitRequest extends PermitDocumentsRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'id_event' => ['bail', 'required', 'integer', Rule::in(Event::eligibleForPermit($this->user())->pluck('id_event'))],
        ];

        foreach (array_keys(PermitDocument::TYPES) as $type) {
            $presence = in_array($type, PermitDocument::OPTIONAL_TYPES, true) ? 'nullable' : 'required';
            $rules["dokumen.{$type}"] = ['bail', $presence, ...PermitDocument::fileRules()];
        }

        return $rules;
    }
}
