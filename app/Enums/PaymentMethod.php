<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Card = 'card';
    case Cash = 'cash';
    case Bank = 'bank';
    case Complimentary = 'complimentary';
}
