<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Seats already taken are checked by the controller, with the ticket types locked. */
class SeatsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'quota' => ['array'],
            'quota.*' => ['required', 'integer', 'min:0', 'max:100000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['capacity' => 'number of seats', 'quota.*' => 'number of seats'];
    }
}
