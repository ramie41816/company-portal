<?php

namespace App\Enums;

enum InquiryStatus: string
{
    case Pending = 'pending';
    case Facilitated = 'facilitated';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
