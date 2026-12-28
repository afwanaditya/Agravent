<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;

abstract class IndonesianFormRequest extends FormRequest
{
    /**
     * Rentang kolom integer PostgreSQL. Angka di luar rentang membuat kueri exists gagal.
     */
    public const ID_RANGE = 'between:1,2147483647';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, string|array<string, string>>
     */
    public function messages(): array
    {
        return [
            'required' => ':Attribute wajib diisi.',
            'string' => ':Attribute harus berupa teks.',
            'integer' => ':Attribute harus berupa angka bulat.',
            'max' => [
                'string' => ':Attribute maksimal :max karakter.',
                'numeric' => ':Attribute maksimal :max.',
            ],
            'min' => ['numeric' => ':Attribute minimal :min.'],
            'unique' => ':Attribute sudah digunakan.',
            'between' => ':Attribute yang dipilih tidak valid.',
            'exists' => ':Attribute yang dipilih tidak tersedia.',
            'in' => ':Attribute yang dipilih tidak valid.',
            'date_format' => 'Format :attribute tidak valid.',
        ];
    }

    /**
     * Menolak data yang semua kolomnya sama dengan data lain, tanpa membedakan
     * huruf besar dan kecil.
     *
     * @param  class-string<Model>  $model
     * @param  array<int, string>  $columns
     */
    protected function uniqueIgnoringCase(string $model, array $columns, ?Model $ignored, string $message): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($model, $columns, $ignored, $message): void {
            $query = $model::query()->when($ignored, fn ($query) => $query->whereKeyNot($ignored->getKey()));

            foreach ($columns as $column) {
                if (! is_string($this->input($column))) {
                    return;
                }

                $query->whereRaw("LOWER({$column}) = LOWER(?)", [$this->input($column)]);
            }

            if ($query->exists()) {
                $fail($message);
            }
        };
    }
}
