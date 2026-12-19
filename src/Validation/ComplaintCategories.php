<?php
declare(strict_types=1);

namespace CivicPortal\Validation;

final class ComplaintCategories
{
    /** @return list<string> */
    public static function values(): array
    {
        return ['Roads', 'Water Supply', 'Sanitation', 'Electricity', 'Street Lighting', 'Drainage', 'Other'];
    }
}
