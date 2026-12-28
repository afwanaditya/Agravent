<?php

namespace App\Http\Requests;

use App\Models\UserGuide;
use Illuminate\Validation\Rule;

class UserGuideRequest extends IndonesianFormRequest
{
    public const PUBLIC_AUDIENCE = 'publik';

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'judul_panduan' => ['required', 'string', 'max:150'],
            'sasaran' => ['bail', 'required', 'string', Rule::in([self::PUBLIC_AUDIENCE, ...UserGuide::audienceRoles()->modelKeys()])],
            'versi' => ['required', 'string', 'max:20'],
            'berkas' => [
                'bail',
                $this->route('panduan') === null ? 'required' : 'nullable',
                'file', 'mimetypes:application/pdf', 'extensions:pdf', 'max:'.UserGuide::MAX_KILOBYTES,
            ],
        ];
    }

    /**
     * Kolom panduan selain berkas; sasaran publik disimpan sebagai id_role null.
     *
     * @return array<string, mixed>
     */
    public function guideAttributes(): array
    {
        $audience = $this->validated('sasaran');

        return [
            'judul_panduan' => $this->validated('judul_panduan'),
            'versi' => $this->validated('versi'),
            'id_role' => $audience === self::PUBLIC_AUDIENCE ? null : (int) $audience,
        ];
    }

    /**
     * @return array<string, string|array<string, string>>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'berkas.required' => 'Berkas PDF wajib diunggah.',
            'berkas.file' => 'Berkas panduan harus berupa berkas PDF.',
            'berkas.uploaded' => 'Berkas gagal diunggah. Pastikan ukurannya maksimal 10 MB.',
            'berkas.mimetypes' => 'Berkas panduan harus berupa berkas PDF.',
            'berkas.extensions' => 'Berkas panduan harus berekstensi .pdf.',
            'berkas.max' => 'Ukuran berkas panduan maksimal 10 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['judul_panduan' => 'judul panduan', 'sasaran' => 'peran sasaran'];
    }
}
