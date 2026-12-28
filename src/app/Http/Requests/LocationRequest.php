<?php

namespace App\Http\Requests;

use App\Models\Location;

class LocationRequest extends IndonesianFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nama_lokasi' => [
                'bail', 'required', 'string', 'max:150',
                $this->uniqueIgnoringCase(Location::class, ['nama_lokasi', 'alamat'], $this->route('lokasi'), 'Lokasi dengan nama dan alamat ini sudah ada.'),
            ],
            'alamat' => ['required', 'string', 'max:1000'],
            'kecamatan' => ['required', 'string', 'max:80'],
            'kapasitas' => ['bail', 'nullable', 'integer', 'min:1', 'max:1000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['nama_lokasi' => 'nama lokasi'];
    }
}
