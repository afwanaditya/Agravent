<?php

namespace App\Http\Requests;

use App\Models\EventEvaluation;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class EventEvaluationRequest extends IndonesianFormRequest
{
    public const ACTION_DRAFT = 'draf';

    public const ACTION_SUBMIT = 'kirim';

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'sumber_data' => ['required', 'string', 'max:150'],
            'periode_pengumpulan' => ['required', 'string', 'max:80'],
            'aksi' => ['required', 'string', Rule::in([self::ACTION_DRAFT, self::ACTION_SUBMIT])],
        ];

        foreach (EventEvaluation::INDICATORS as $name => $indicator) {
            $rules[$name] = [
                'bail',
                'nullable',
                $indicator['decimals'] === 0 ? 'integer' : "decimal:0,{$indicator['decimals']}",
                "min:{$indicator['min']}",
                "max:{$indicator['max']}",
            ];
        }

        return $rules;
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $total = $this->indicators()['total_pengunjung'];
                $knownVisitors = (int) $this->input('pengunjung_domestik') + (int) $this->input('pengunjung_mancanegara');

                if ($total !== null && $total < $knownVisitors) {
                    $validator->errors()->add('total_pengunjung', 'Total pengunjung tidak boleh lebih kecil dari jumlah pengunjung yang diisi.');
                }
            },
        ];
    }

    /**
     * Nilai semua indikator. Yang kosong atau tidak dikirim menjadi null, dan
     * total dihitung ulang jika kedua jumlah pengunjung diisi.
     *
     * @return array<string, int|string|null>
     */
    public function indicators(): array
    {
        $values = [];

        foreach (EventEvaluation::INDICATORS as $name => $indicator) {
            $value = $this->input($name);
            $values[$name] = $value !== null && $indicator['decimals'] === 0 ? (int) $value : $value;
        }

        if ($values['pengunjung_domestik'] !== null && $values['pengunjung_mancanegara'] !== null) {
            $values['total_pengunjung'] = $values['pengunjung_domestik'] + $values['pengunjung_mancanegara'];
        }

        return $values;
    }

    public function isSubmission(): bool
    {
        return $this->input('aksi') === self::ACTION_SUBMIT;
    }

    /**
     * @return array<string, string|array<string, string>>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'decimal' => ':Attribute harus berupa angka dengan maksimal 2 angka di belakang koma.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...array_map(fn (array $indicator): string => mb_strtolower($indicator['label']), EventEvaluation::INDICATORS),
            'sumber_data' => 'sumber data',
            'periode_pengumpulan' => 'periode pengumpulan',
        ];
    }
}
