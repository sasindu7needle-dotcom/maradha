<?php

namespace App\Payments;

use App\Contracts\PaymentGateway;
use InvalidArgumentException;

class GatewayFactory
{
    public function driver(): string
    {
        return config('payment.driver');
    }

    public function make(?string $name = null): PaymentGateway
    {
        $name ??= $this->driver();
        $class = config('payment.gateways')[$name] ?? throw new InvalidArgumentException("Unknown payment gateway [{$name}].");

        return app($class);
    }
}
