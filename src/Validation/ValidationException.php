<?php
declare(strict_types=1);

namespace CivicPortal\Validation;

use RuntimeException;

final class ValidationException extends RuntimeException
{
    /** @param array<string, string> $errors */
    public function __construct(public readonly array $errors)
    {
        parent::__construct('Please correct the highlighted fields.');
    }
}
