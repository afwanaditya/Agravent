<?php

namespace App\Http\Requests;

use App\Models\Event;
use App\Models\EventPromotion;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class EventPromotionRequest extends IndonesianFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'judul_promosi' => ['required', 'string', 'max:200'],
            'deskripsi_publik' => ['required', 'string', 'max:5000'],
            'info_pelaksanaan' => ['required', 'string', 'max:5000'],
            'poster' => ['bail', 'nullable', ...EventPromotion::posterRules()],
            'status_publikasi' => ['bail', 'required', 'string', Rule::in(array_keys(EventPromotion::STATUS_LABELS))],
        ];
    }

    /**
     * Promosi yang sudah tayang tetap dapat diedit setelah event dibatalkan,
     * karena event yang dibatalkan masih tampil di portal.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $event = $this->route('event');
                $staysLive = $event->status_event === Event::STATUS_CANCELLED && $event->promotion?->isLive();

                if ($this->input('status_publikasi') === EventPromotion::STATUS_LIVE
                    && $event->status_event !== Event::STATUS_PUBLISHED
                    && ! $staysLive) {
                    $label = Event::STATUS_LABELS[$event->status_event];
                    $validator->errors()->add(
                        'status_publikasi',
                        "Promosi hanya dapat ditayangkan jika event berstatus Terpublikasi. Status event saat ini: {$label}.",
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string|array<string, string>>
     */
    public function messages(): array
    {
        $maxPixels = EventPromotion::POSTER_MAX_SOURCE_PIXELS;

        return [
            ...parent::messages(),
            'poster.file' => 'Poster harus berupa berkas gambar.',
            'poster.uploaded' => 'Poster gagal diunggah. Pastikan ukurannya maksimal 5 MB.',
            'poster.mimetypes' => 'Poster harus berupa gambar JPG, PNG, atau WebP.',
            'poster.extensions' => 'Poster harus berekstensi .jpg, .jpeg, .png, atau .webp.',
            'poster.max' => 'Ukuran poster maksimal 5 MB.',
            'poster.dimensions' => "Gambar poster rusak atau dimensinya melebihi {$maxPixels} x {$maxPixels} piksel.",
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'judul_promosi' => 'judul promosi',
            'deskripsi_publik' => 'deskripsi publik',
            'info_pelaksanaan' => 'info pelaksanaan',
            'status_publikasi' => 'status publikasi',
        ];
    }
}
