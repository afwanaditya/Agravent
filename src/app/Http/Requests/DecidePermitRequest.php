<?php

namespace App\Http\Requests;

use App\Models\PermitApplication;
use Illuminate\Validation\Rule;

class DecidePermitRequest extends IndonesianFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'keputusan' => ['bail', 'required', 'string', Rule::in(PermitApplication::DECISION_STATUSES)],
            'alasan_keputusan' => ['required_if:keputusan,'.PermitApplication::STATUS_REJECTED, 'nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string|array<string, string>>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'alasan_keputusan.required_if' => 'Alasan keputusan wajib diisi untuk menolak pengajuan.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['alasan_keputusan' => 'alasan keputusan'];
    }
}
