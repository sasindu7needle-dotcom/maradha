<?php

namespace App\Http\Requests;

use App\Http\Requests\Booking\PhoneRequest;
use Illuminate\Support\Arr;

/** The same phone number check as a booking, without the rest. */
class MyTicketRequest extends PhoneRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return Arr::only(parent::rules(), ['country', 'phone']);
    }
}
