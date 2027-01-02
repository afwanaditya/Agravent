<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $user = $this->route('user');
        $isOwnAccount = $user?->is($this->user()) ?? false;

        return [
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'email' => ['bail', 'required', 'string', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user)],
            'id_role' => [
                'bail', 'required', 'integer', IndonesianFormRequest::ID_RANGE, Rule::exists('roles', 'id_role'),
                Rule::when($isOwnAccount, [Rule::in([$user?->id_role])]),
            ],
            'instansi' => ['nullable', 'string', 'max:120'],
            'no_telepon' => ['bail', 'nullable', 'string', 'max:25', 'regex:/^[0-9+()\-\s]+$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':Attribute wajib diisi.',
            'string' => ':Attribute harus berupa teks.',
            'max' => ':Attribute maksimal :max karakter.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan akun lain.',
            'id_role.required' => 'Peran wajib dipilih.',
            'id_role.integer' => 'Peran yang dipilih tidak valid.',
            'id_role.between' => 'Peran yang dipilih tidak valid.',
            'id_role.exists' => 'Peran yang dipilih tidak valid.',
            'id_role.in' => 'Anda tidak dapat mengubah peran akun Anda sendiri.',
            'no_telepon.regex' => 'No. telepon hanya boleh berisi angka, spasi, dan tanda + - ( ).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama_lengkap' => 'nama lengkap',
            'no_telepon' => 'no. telepon',
            'status_aktif' => 'status akun',
            'password' => 'kata sandi',
        ];
    }
}
