<?php
declare(strict_types=1);

namespace CivicPortal\Validation;

use CivicPortal\Domain\Enums\Role;

final class InputValidator
{
    /** @return array<string, string> */
    public function registration(array $input): array
    {
        $data = [
            'name' => trim($this->value($input, 'name')),
            'email' => strtolower(trim($this->value($input, 'email'))),
            'password' => $this->value($input, 'password'),
        ];
        $errors = [];
        if ($data['name'] === '' || $this->length($data['name']) > 100) {
            $errors['name'] = 'Enter a name of at most 100 characters.';
        }
        if ($this->length($data['email']) > 254 || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if (strlen($data['password']) < 10 || strlen($data['password']) > 200) {
            $errors['password'] = 'Use a password between 10 and 200 characters.';
        }
        return $errors;
    }

    /** @return array<string, string> */
    public function complaint(array $input): array
    {
        $errors = [];
        foreach (['title' => 150, 'description' => 10000, 'location' => 250, 'submitter_name' => 100] as $field => $limit) {
            $value = trim($this->value($input, $field));
            if ($value === '' || $this->length($value) > $limit) {
                $errors[$field] = sprintf('This field is required and must be at most %d characters.', $limit);
            }
        }
        $email = trim($this->value($input, 'submitter_email'));
        if ($this->length($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['submitter_email'] = 'Enter a valid contact email address.';
        }
        $category = $this->value($input, 'category');
        if (!in_array($category, ComplaintCategories::values(), true)) {
            $errors['category'] = 'Select a valid category.';
        }
        $phone = trim($this->value($input, 'submitter_phone'));
        if ((isset($input['submitter_phone']) && !is_string($input['submitter_phone'])) || $this->length($phone) > 40) {
            $errors['submitter_phone'] = 'Phone number must be at most 40 characters.';
        }
        return $errors;
    }

    /** @return array<string, string> */
    public function privilegedUser(array $input): array
    {
        $errors = [];
        $name = $this->value($input, 'name');
        if (trim($name) === '' || $this->length($name) > 100) {
            $errors['name'] = 'Enter a name of at most 100 characters.';
        }
        $email = trim($this->value($input, 'email'));
        if ($this->length($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if (!in_array($this->value($input, 'role'), [Role::Administrator->value, Role::Engineer->value], true)) {
            $errors['role'] = 'Select Administrator or Engineer.';
        }
        if (strlen($this->value($input, 'password')) < 10) {
            $errors['password'] = 'Use a password of at least 10 characters.';
        }
        return $errors;
    }

    private function length(string $value): int
    {
        $count = preg_match_all('/./us', $value);
        return $count === false ? PHP_INT_MAX : $count;
    }

    private function value(array $input, string $key): string
    {
        return is_string($input[$key] ?? null) ? $input[$key] : '';
    }
}
