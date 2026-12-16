<?php

namespace App\Enums;

enum CheckinMethod: string
{
    case Otp = 'otp';
    case Override = 'override';
}
