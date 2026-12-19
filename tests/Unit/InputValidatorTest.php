<?php
declare(strict_types=1);

namespace CivicPortal\Tests\Unit;

use CivicPortal\Validation\InputValidator;
use PHPUnit\Framework\TestCase;

final class InputValidatorTest extends TestCase
{
    public function testRegistrationRequiresValidEmailAndStrongPassword(): void
    {
        $errors = (new InputValidator())->registration([
            'name' => 'Taylor Citizen',
            'email' => 'not-an-email',
            'password' => 'short',
        ]);

        self::assertArrayHasKey('email', $errors);
        self::assertArrayHasKey('password', $errors);
        self::assertArrayNotHasKey('name', $errors);
    }

    public function testComplaintRequiresKnownCategoryAndBoundedText(): void
    {
        $input = [
            'title' => str_repeat('x', 151),
            'description' => 'Water is collecting near the crossing.',
            'category' => 'Unknown service',
            'location' => 'Market Road',
            'submitter_name' => 'Morgan Citizen',
            'submitter_email' => 'morgan@example.test',
        ];

        $errors = (new InputValidator())->complaint($input);

        self::assertArrayHasKey('title', $errors);
        self::assertArrayHasKey('category', $errors);
    }

    public function testNonStringInputIsRejectedWithoutConversionWarnings(): void
    {
        $errors = (new InputValidator())->registration([
            'name' => ['unexpected'],
            'email' => ['unexpected'],
            'password' => ['unexpected'],
        ]);

        self::assertArrayHasKey('name', $errors);
        self::assertArrayHasKey('email', $errors);
        self::assertArrayHasKey('password', $errors);
    }
}
