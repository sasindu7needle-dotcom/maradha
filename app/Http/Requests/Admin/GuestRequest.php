<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Booking\DetailsRequest;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Guest details typed by staff. Phone and email are optional: a walk-in may have neither. */
class GuestRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $names = $this->input('additional_guests');

        $this->merge([
            'phone_e164' => filled($this->input('phone')) ? PhoneNumber::toE164((string) $this->input('phone'), config('booking.default_country')) : null,
            'email' => filled($this->input('email')) ? mb_strtolower(trim((string) $this->input('email'))) : null,
            'additional_guests' => array_values(array_filter(array_map('trim', is_string($names) ? explode("\n", $names) : []))),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', DetailsRequest::PRINTABLE_NAME],
            'phone_e164' => ['nullable', 'string'],
            'email' => ['nullable', 'email', 'max:255'],
            'special_requests' => ['nullable', 'string', 'max:500'],
            'additional_guests' => ['array', 'max:50'],
            'additional_guests.*' => ['string', 'max:100'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if (filled($this->input('phone')) && ! $this->input('phone_e164')) {
                $validator->errors()->add('phone', "That isn't a mobile number. Start numbers from other countries with +.");
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['name.regex' => 'Write the name in English letters, so it can be printed on the ticket.'];
    }
}
