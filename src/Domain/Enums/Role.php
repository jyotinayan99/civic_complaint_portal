<?php
declare(strict_types=1);

namespace CivicPortal\Domain\Enums;

enum Role: string
{
    case Administrator = 'Administrator';
    case Engineer = 'Engineer';
    case Citizen = 'Citizen';
}
