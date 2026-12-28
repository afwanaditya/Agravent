<?php

namespace App\Http\Requests;

use App\Models\Organizer;
use App\Models\Role;
use Illuminate\Validation\Rule;

class OrganizerRequest extends IndonesianFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nama_organisasi' => ['required', 'string', 'max:150'],
            'jenis_penyelenggara' => ['required', 'string', 'max:50'],
            'nama_pic' => ['required', 'string', 'max:120'],
            'kontak_pic' => ['required', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'status_verifikasi' => ['required', Rule::in(array_keys(Organizer::STATUS_LABELS))],
            'id_user' => [
                'bail', 'required', 'integer', self::ID_RANGE,
                Rule::exists('users', 'id_user')->where('id_role', Role::where('nama_role', 'penyelenggara')->value('id_role')),
                Rule::unique('organizers', 'id_user')->ignore($this->route('penyelenggara')),
            ],
        ];
    }

    /**
     * @return array<string, string|array<string, string>>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'id_user.unique' => 'Akun ini sudah menjadi pemilik penyelenggara lain.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama_organisasi' => 'nama organisasi',
            'jenis_penyelenggara' => 'jenis penyelenggara',
            'nama_pic' => 'nama PIC',
            'kontak_pic' => 'kontak PIC',
            'status_verifikasi' => 'status verifikasi',
            'id_user' => 'akun pemilik',
        ];
    }
}
