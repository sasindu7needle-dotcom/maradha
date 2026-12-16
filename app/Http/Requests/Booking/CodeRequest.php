<?php

namespace App\Http\Requests\Booking;

use Illuminate\Foundation\Http\FormRequest;

class CodeRequest extends FormRequest
{
    /** The form sends one digit per box. */
    protected function prepareForValidation(): void
    {
        $digits = $this->input('digits');
        $code = is_array($digits) ? implode('', array_filter($digits, is_scalar(...))) : (string) $this->input('code');

        $this->merge(['code' => preg_replace('/\D/', '', $code)]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['code' => ['required', 'digits:6']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['code.*' => 'Enter all 6 digits of the code.'];
    }
}
