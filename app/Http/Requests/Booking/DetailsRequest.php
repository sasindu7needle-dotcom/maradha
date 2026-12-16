<?php

namespace App\Http\Requests\Booking;

use App\Services\EventDetails;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Seats and per-ticket limits are checked by BookingService, with the rows locked. */
class DetailsRequest extends FormRequest
{
    /** The PDF ticket can't print Sinhala, Tamil and other scripts, and the gate reads this name. */
    public const PRINTABLE_NAME = 'regex:/^(?=.*\p{Latin})[\p{Latin}\p{M}\s.,\'’()\/-]+$/u';

    protected function prepareForValidation(): void
    {
        $names = array_map(
            fn ($name) => is_string($name) ? trim($name) : $name,
            array_slice((array) $this->input('additional_guests', []), 0, max(0, $this->integer('quantity') - 1)),
        );

        $this->merge([
            'additional_guests' => array_values(array_filter($names)),
            'whatsapp_opt_in' => $this->boolean('whatsapp_opt_in'),
            'email' => is_string($this->input('email')) ? mb_strtolower(trim($this->input('email'))) : $this->input('email'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', self::PRINTABLE_NAME],
            'email' => ['required', 'email', 'max:255'],
            'nic' => ['nullable', 'string', 'max:30'],
            'ticket' => ['required', 'string', Rule::exists('ticket_types', 'slug')->where('event', app(EventDetails::class)->party()->value)],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'additional_guests' => ['array'],
            'additional_guests.*' => ['string', 'max:100'],
            'special_requests' => ['nullable', 'string', 'max:500'],
            'promo_code' => ['nullable', 'string', 'max:40'],
            'whatsapp_opt_in' => ['boolean'],
            'terms' => ['accepted'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'terms.accepted' => 'Please accept the terms to continue.',
            'ticket.*' => 'Choose a ticket.',
            'name.regex' => 'Write your name in English letters, so it can be printed on your ticket.',
        ];
    }
}
