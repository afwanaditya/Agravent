<?php

namespace App\Http\Requests;

use App\Models\EventCategory;

class EventCategoryRequest extends IndonesianFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nama_kategori' => [
                'bail', 'required', 'string', 'max:80',
                $this->uniqueIgnoringCase(EventCategory::class, ['nama_kategori'], $this->route('kategori'), 'Nama kategori sudah digunakan.'),
            ],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['nama_kategori' => 'nama kategori'];
    }
}
