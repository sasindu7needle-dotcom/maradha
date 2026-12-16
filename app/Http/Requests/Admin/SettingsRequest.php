<?php

namespace App\Http\Requests\Admin;

use App\Models\Reservation;
use App\Services\EventDetails;
use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    private const SWITCHES = ['sales_open', 'reminders_enabled', 'email_fallback'];

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $url = ['nullable', 'url:https,http', 'max:255'];

        return [
            'name' => ['required', 'string', 'max:60'],
            'hero_text' => ['nullable', 'string', 'max:300'],
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'venue' => ['required', 'string', 'max:255'],
            'dress_code' => ['nullable', 'string', 'max:100'],
            'capacity' => ['nullable', 'integer', 'min:'.max(1, (int) Reservation::forParty(app(EventDetails::class)->party())->takingSeats()->sum('quantity')), 'max:100000'],
            'terms' => ['nullable', 'string', 'max:20000'],
            'banner' => ['nullable', 'string', 'max:200'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'contact_whatsapp' => ['nullable', 'string', 'max:30'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'social_facebook' => $url,
            'social_instagram' => $url,
            'social_tiktok' => $url,
            'reel_url' => $url,
            'otp_channel' => ['nullable', 'in:whatsapp,email'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['capacity.min' => 'At least :min seats are already sold or on hold.'];
    }

    /** @return array<string, string> */
    public function values(): array
    {
        $values = array_map(fn ($value) => trim((string) $value), $this->validated());

        foreach (self::SWITCHES as $key) {
            $values[$key] = $this->boolean($key) ? '1' : '0';
        }

        return $values;
    }
}
