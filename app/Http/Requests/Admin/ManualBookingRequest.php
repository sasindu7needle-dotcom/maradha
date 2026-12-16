<?php

namespace App\Http\Requests\Admin;

use App\Enums\PaymentMethod;
use App\Services\EventDetails;
use Illuminate\Validation\Rule;

class ManualBookingRequest extends GuestRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'ticket_type_id' => ['required', Rule::exists('ticket_types', 'id')->where('event', app(EventDetails::class)->party()->value)],
            'quantity' => ['required', 'integer', 'min:1', 'max:500'],
            'method' => ['required', Rule::in([PaymentMethod::Cash->value, PaymentMethod::Bank->value, PaymentMethod::Complimentary->value])],
            'send' => ['boolean'],
        ];
    }
}
