<?php

namespace App\Exceptions;

use RuntimeException;

/** A message the provider refused. Permanent failures must not be retried. */
class MessageFailed extends RuntimeException
{
    public function __construct(string $message, public readonly bool $permanent, public readonly ?string $errorCode = null)
    {
        parent::__construct($message);
    }
}
