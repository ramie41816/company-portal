<?php

namespace App\Enums;

enum ScheduleStatus: string
{
    case Scheduled = 'scheduled';
    case Ongoing = 'ongoing';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /**
     * The quotation status a linked quotation should take when a schedule is in this status.
     */
    public function quotationStatus(): string
    {
        return match ($this) {
            self::Completed => 'completed',
            self::Cancelled => 'cancelled',
            default => 'ongoing',
        };
    }
}
