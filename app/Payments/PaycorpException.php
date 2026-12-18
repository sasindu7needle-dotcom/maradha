<?php

namespace App\Payments;

use RuntimeException;

/** Paycorp answered with {"error": {"code": ..., "text": ...}}. */
class PaycorpException extends RuntimeException
{
    public function __construct(string $text, public readonly string $shortCode = '')
    {
        parent::__construct($shortCode !== '' ? "{$text} ({$shortCode})" : $text);
    }
}
