<?php

namespace App\Enums;

enum OtpChannel: string
{
    case WhatsApp = 'whatsapp';
    case Email = 'email';
    case Log = 'log'; // local development only
}
