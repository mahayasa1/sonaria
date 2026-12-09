<?php

namespace App\Http\Requests\Event;

use Illuminate\Foundation\Http\FormRequest;

class StoreEventRequest extends FormRequest
{
    /** Otorisasi dicek di controller lewat CommunityPolicy::manage. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'banner' => ['nullable', 'string', 'max:255'],
            'start_at' => ['required', 'date', 'after:now'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'bonus_xp' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'bonus_point' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ];
    }
}
