<?php

namespace App\Http\Requests\Event;

use Illuminate\Foundation\Http\FormRequest;

class SubmitGameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * answers = jawaban mentah. Bentuknya tergantung game:
     *  - instrument / pitch / song : [indexPilihanSoal0, indexPilihanSoal1, ...]
     *  - rhythm                    : [ms ketukan, ...]
     *  - melody                    : [[nada ronde1...], [nada ronde2...], ...]
     * Skor dihitung server; klien tidak pernah mengirim skor.
     */
    public function rules(): array
    {
        return [
            'answers' => ['required', 'array', 'max:200'],
        ];
    }
}
