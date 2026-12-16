<?php

namespace App\Enums;

enum GallerySource: string
{
    case PastEvent = 'past_event';
    case Hotel = 'hotel';
    case Upload = 'upload';
}
