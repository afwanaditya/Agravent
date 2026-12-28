<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class EventStatusRequest extends IndonesianFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $availableStatuses = array_diff(Event::CURATION_STATUSES, [$this->route('event')->status_event]);

        return [
            'status_event' => ['bail', 'required', 'string', Rule::in($availableStatuses)],
            'catatan_kelengkapan' => ['exclude_unless:status_event,'.Event::STATUS_REVISION, 'required', 'string', 'max:2000'],
            'alasan_perubahan' => ['exclude_unless:status_event,'.Event::STATUS_CANCELLED, 'required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('status_event') !== Event::STATUS_PUBLISHED) {
                    return;
                }

                foreach ($this->route('event')->publicationBlockers() as $blocker) {
                    $validator->errors()->add('status_event', $blocker);
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status_event' => 'status',
            'catatan_kelengkapan' => 'catatan revisi',
            'alasan_perubahan' => 'alasan pembatalan',
        ];
    }
}
