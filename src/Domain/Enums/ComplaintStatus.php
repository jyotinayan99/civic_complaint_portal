<?php
declare(strict_types=1);

namespace CivicPortal\Domain\Enums;

enum ComplaintStatus: string
{
    case New = 'New';
    case Assigned = 'Assigned';
    case InProgress = 'In Progress';
    case Resolved = 'Resolved';
    case Closed = 'Closed';
    case Rejected = 'Rejected';

    /** @return list<self> */
    public static function values(): array
    {
        return self::cases();
    }
}
