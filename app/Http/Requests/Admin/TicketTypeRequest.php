<?php

namespace App\Http\Requests\Admin;

use App\Models\TicketType;
use App\Services\EventDetails;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class TicketTypeRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $type = $this->route('ticket_type');
        $taken = $type ? (int) $type->reservations()->takingSeats()->sum('quantity') : 0;

        return [
            'name' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:255'],
            'perks' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'decimal:0,2', 'min:1', 'max:10000000'],
            'quota' => ['required', 'integer', "min:{$taken}", 'max:100000'],
            'max_per_booking' => ['required', 'integer', 'min:1', 'max:50'],
            'sale_starts_at' => ['nullable', 'date'],
            'sale_ends_at' => ['nullable', 'date', 'after:sale_starts_at'],
            'is_active' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['quota.min' => 'At least :min seats are already sold or on hold.'];
    }

    /** @return array<string, mixed> ready to save: money in cents, perks as a list */
    public function values(): array
    {
        return [
            ...$this->safe()->except('perks', 'price', 'is_active'),
            'price' => Money::fromRupees($this->validated('price')),
            'perks' => array_values(array_filter(array_map('trim', explode("\n", (string) $this->validated('perks'))))) ?: null,
            'is_active' => $this->boolean('is_active'),
        ];
    }

    /** Used in links, so it is set once and never changes. */
    public function slug(): string
    {
        $types = TicketType::forParty(app(EventDetails::class)->party());
        $base = Str::slug($this->validated('name')) ?: 'ticket';

        for ($slug = $base, $n = 2; (clone $types)->where('slug', $slug)->exists(); $n++) {
            $slug = "{$base}-{$n}";
        }

        return $slug;
    }
}
