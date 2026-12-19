<?php
declare(strict_types=1);

namespace CivicPortal\Services;

use RuntimeException;

final class AttachmentStorage
{
    public function __construct(private readonly string $directory)
    {
    }

    /** @return array{original_name: string, stored_name: string, mime_type: string, size_bytes: int}|null */
    public function store(?array $upload): ?array
    {
        if ($upload === null || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $upload['tmp_name'])) {
            throw new RuntimeException('The attachment upload failed. Please try again.');
        }
        $temporaryPath = (string) $upload['tmp_name'];
        $size = filesize($temporaryPath);
        if ($size === false || $size < 1 || $size > 5 * 1024 * 1024) {
            throw new RuntimeException('Attachments must be no larger than 5 MB.');
        }
        $signature = file_get_contents($temporaryPath, false, null, 0, 8);
        $mime = match (true) {
            is_string($signature) && str_starts_with($signature, "\xFF\xD8\xFF") => 'image/jpeg',
            is_string($signature) && str_starts_with($signature, "\x89PNG\r\n\x1A\n") => 'image/png',
            is_string($signature) && str_starts_with($signature, '%PDF-') => 'application/pdf',
            default => '',
        };
        if ($mime === '' || (new \finfo(FILEINFO_MIME_TYPE))->file($temporaryPath) !== $mime) {
            throw new RuntimeException('Only JPG, PNG, and PDF attachments are accepted.');
        }

        if (!is_dir($this->directory) && !mkdir($this->directory, 0775, true) && !is_dir($this->directory)) {
            throw new RuntimeException('Attachment storage is unavailable.');
        }
        $extension = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            default => 'pdf',
        };
        $storedName = bin2hex(random_bytes(24)) . '.' . $extension;
        if (!move_uploaded_file($temporaryPath, $this->directory . DIRECTORY_SEPARATOR . $storedName)) {
            throw new RuntimeException('The attachment could not be saved.');
        }

        return [
            'original_name' => basename((string) ($upload['name'] ?? 'attachment')),
            'stored_name' => $storedName,
            'mime_type' => $mime,
            'size_bytes' => $size,
        ];
    }

    public function path(string $storedName): string
    {
        if (!preg_match('/\A[a-f0-9]{48}\.(?:jpg|png|pdf)\z/', $storedName)) {
            throw new RuntimeException('Invalid attachment path.');
        }
        return $this->directory . DIRECTORY_SEPARATOR . $storedName;
    }
}
