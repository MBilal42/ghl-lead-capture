<?php

declare(strict_types=1);

namespace LeadCapture;

/**
 * Validates and normalizes inbound lead form data before it touches
 * the database or gets pushed to GoHighLevel.
 */
class Validator
{
    /** @var string[] */
    private array $errors = [];

    public function validate(array $input): bool
    {
        $this->errors = [];

        if (empty(trim($input['full_name'] ?? ''))) {
            $this->errors[] = 'Full name is required.';
        }

        $email = trim($input['email'] ?? '');
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->errors[] = 'A valid email address is required.';
        }

        $phone = $this->normalizePhone($input['phone'] ?? '');
        if ($phone === null) {
            $this->errors[] = 'A valid phone number is required (10-15 digits).';
        }

        if (!empty($input['website'] ?? '')) {
            // Honeypot field — bots fill it, humans never see it.
            $this->errors[] = 'Submission rejected.';
        }

        return empty($this->errors);
    }

    public function normalizePhone(string $raw): ?string
    {
        $digits = preg_replace('/[^\d+]/', '', $raw);
        if ($digits === null || strlen(preg_replace('/\D/', '', $digits)) < 10) {
            return null;
        }
        return $digits;
    }

    /** @return string[] */
    public function errors(): array
    {
        return $this->errors;
    }
}
