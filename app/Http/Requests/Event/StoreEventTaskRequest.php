<?php

namespace App\Http\Requests\Event;

use App\Support\Event\MiniGameType;
use App\Support\Event\TaskType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEventTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(TaskType::class)],
            'title' => ['required', 'string', 'max:200'],
            // Quiz / Challenge: id item yang dibuat dengan pilihan "Untuk: Event".
            'taskable_id' => ['required_if:type,Quiz,Challenge', 'nullable', 'integer'],
            // MiniGame
            'minigame_type' => ['required_if:type,MiniGame', 'nullable', Rule::enum(MiniGameType::class)],
            'config' => ['required_if:type,MiniGame', 'nullable', 'array'],
            // DailyLogin
            'required_days' => ['nullable', 'integer', 'min:7', 'max:365'],
            'xp_reward' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'point_reward' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_required' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'max_attempts' => ['nullable', 'integer', 'min:1', 'max:20'],
        ];
    }
}
