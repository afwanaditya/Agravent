<?php

namespace App\Http\Requests;

use App\Models\Event;
use App\Models\Organizer;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;

class EventRequest extends IndonesianFormRequest
{
    /**
     * Penyelenggara event hanya dipilih oleh staf dinas saat membuat event.
     * Untuk peran lain nilainya diabaikan dan diisi oleh server.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $onlyActive = fn (Builder $query) => $query->where('status_aktif', true);
        $isSingleDay = $this->input('tanggal_mulai') === $this->input('tanggal_selesai');

        $rules = [
            'nama_event' => ['required', 'string', 'max:200'],
            'deskripsi' => ['required', 'string', 'max:5000'],
            'id_kategori' => ['bail', 'required', 'integer', self::ID_RANGE, Rule::exists('event_categories', 'id_kategori')->where($onlyActive)],
            'id_lokasi' => ['bail', 'required', 'integer', self::ID_RANGE, Rule::exists('locations', 'id_lokasi')->where($onlyActive)],
            'tanggal_mulai' => ['bail', 'required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'waktu_mulai' => ['bail', 'required', 'date_format:H:i'],
            'waktu_selesai' => ['bail', 'required', 'date_format:H:i', Rule::when($isSingleDay, ['after:waktu_mulai'])],
            'penanggung_jawab' => ['required', 'string', 'max:120'],
        ];

        if ($this->isMethod('POST') && $this->user()->hasRole('staf_dinas')) {
            $rules['id_penyelenggara'] = [
                'bail', 'required', 'integer', self::ID_RANGE,
                Rule::exists('organizers', 'id_penyelenggara')->where('status_verifikasi', Organizer::STATUS_VERIFIED),
            ];
        }

        if ($this->changesPublishedSchedule()) {
            $rules['alasan_perubahan'] = ['required', 'string', 'max:2000'];
        } elseif ($this->isPublished() && $this->filled('alasan_perubahan')) {
            $rules['alasan_perubahan'] = ['string', 'max:2000'];
        }

        return $rules;
    }

    private function isPublished(): bool
    {
        return $this->route('event')?->status_event === Event::STATUS_PUBLISHED;
    }

    private function changesPublishedSchedule(): bool
    {
        if (! $this->isPublished()) {
            return false;
        }

        $event = $this->route('event');

        return $this->only(['tanggal_mulai', 'tanggal_selesai', 'waktu_mulai', 'waktu_selesai']) !== [
            'tanggal_mulai' => $event->tanggal_mulai->toDateString(),
            'tanggal_selesai' => $event->tanggal_selesai->toDateString(),
            'waktu_mulai' => $event->waktu_mulai,
            'waktu_selesai' => $event->waktu_selesai,
        ];
    }

    /**
     * @return array<string, string|array<string, string>>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'alasan_perubahan.required' => 'Alasan perubahan wajib diisi karena tanggal atau waktu event terpublikasi diubah.',
            'waktu_selesai.after' => 'Waktu selesai harus setelah waktu mulai untuk event satu hari.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama_event' => 'nama event',
            'id_kategori' => 'kategori',
            'id_lokasi' => 'lokasi',
            'id_penyelenggara' => 'penyelenggara',
            'tanggal_mulai' => 'tanggal mulai',
            'tanggal_selesai' => 'tanggal selesai',
            'waktu_mulai' => 'waktu mulai',
            'waktu_selesai' => 'waktu selesai',
            'penanggung_jawab' => 'penanggung jawab',
            'alasan_perubahan' => 'alasan perubahan',
        ];
    }
}
