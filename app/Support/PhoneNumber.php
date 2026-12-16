<?php

namespace App\Support;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;

final class PhoneNumber
{
    /**
     * Turns "077 123 4567", "771234567" or "+94 77 123 4567" into "+94771234567".
     *
     * Returns null for anything that isn't a real mobile number, so that no message
     * is ever paid for to a landline, premium or made-up number.
     */
    public static function toE164(?string $input, string $country): ?string
    {
        $util = PhoneNumberUtil::getInstance();

        try {
            $number = $util->parse(trim((string) $input), $country);
        } catch (NumberParseException) {
            return null;
        }

        $mobile = in_array($util->getNumberType($number), [PhoneNumberType::MOBILE, PhoneNumberType::FIXED_LINE_OR_MOBILE], true);

        return $mobile && $util->isValidNumber($number) ? $util->format($number, PhoneNumberFormat::E164) : null;
    }

    public static function dialCode(string $country): string
    {
        return '+'.PhoneNumberUtil::getInstance()->getCountryCodeForRegion($country);
    }

    /** @return array<string, string> ISO code => "Sri Lanka (+94)" for the country list */
    public static function countryOptions(): array
    {
        return collect(config('booking.countries'))
            ->map(fn (string $name, string $iso) => $name.' ('.self::dialCode($iso).')')
            ->all();
    }

    /** For showing a guest their own number, e.g. "+94 77 123 4567". */
    public static function display(string $e164): string
    {
        $util = PhoneNumberUtil::getInstance();

        return $util->format($util->parse($e164), PhoneNumberFormat::INTERNATIONAL);
    }
}
