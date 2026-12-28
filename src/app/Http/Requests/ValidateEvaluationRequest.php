<?php

namespace App\Http\Requests;

use App\Models\EventEvaluation;
use Illuminate\Validation\Rule;

class ValidateEvaluationRequest extends IndonesianFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'status_validasi' => ['bail', 'required', 'string', Rule::in([EventEvaluation::STATUS_VALIDATED, EventEvaluation::STATUS_REVISION])],
            'catatan_validasi' => ['exclude_unless:status_validasi,'.EventEvaluation::STATUS_REVISION, 'required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string|array<string, string>>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'catatan_validasi.required' => 'Catatan validasi wajib diisi jika data dikembalikan untuk revisi.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status_validasi' => 'hasil validasi',
            'catatan_validasi' => 'catatan validasi',
        ];
    }
}
