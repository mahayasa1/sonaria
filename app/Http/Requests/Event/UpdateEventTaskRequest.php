<?php

namespace App\Http\Requests\Event;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEventTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:200'],
            'config' => ['sometimes', 'array'],
            'required_days' => ['sometimes', 'integer', 'min:7', 'max:365'],
            'xp_reward' => ['sometimes', 'integer', 'min:0', 'max:100000'],
            'point_reward' => ['sometimes', 'integer', 'min:0', 'max:100000'],
            'is_required' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:1000'],
            'max_attempts' => ['sometimes', 'integer', 'min:1', 'max:20'],
        ];
    }
}
