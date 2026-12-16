<?php

namespace App\Http\Requests\Booking;

use App\Messaging\ChannelFactory;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PhoneRequest extends FormRequest
{
    public ?string $e164 = null;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'country' => ['required', Rule::in(array_keys(config('booking.countries')))],
            'phone' => ['required', 'string', 'max:30'],
            // Only asked for when codes can't go to WhatsApp.
            'email' => [Rule::requiredIf(app(ChannelFactory::class)->emailOnly()), 'nullable', 'email', 'max:255'],
            'ticket' => ['nullable', 'string', 'max:100'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $this->e164 = PhoneNumber::toE164($this->input('phone'), $this->input('country'));

            if (! $this->e164) {
                $validator->errors()->add('phone', "That doesn't look like a mobile number. Check the country and the digits.");
            }
        }];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['phone' => 'WhatsApp number'];
    }
}
