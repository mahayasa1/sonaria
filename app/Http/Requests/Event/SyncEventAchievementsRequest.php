<?php

namespace App\Http\Requests\Event;

use App\Support\Event\ConditionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Achievement kustom (maks. 4). Yang kelima, "Selesaikan Event", dibuat
 * otomatis saat event dibuat dan tidak diatur lewat request ini.
 */
class SyncEventAchievementsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $max = (int) config('event.max_achievements', 5) - 1;

        return [
            'achievements' => ['present', 'array', "max:{$max}"],
            'achievements.*.name' => ['required', 'string', 'max:150'],
            'achievements.*.description' => ['nullable', 'string', 'max:255'],
            'achievements.*.condition_type' => [
                'required',
                Rule::enum(ConditionType::class)->except([ConditionType::Completion]),
            ],
            'achievements.*.condition_value' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'achievements.*.event_task_id' => ['nullable', 'integer'],
        ];
    }
}
