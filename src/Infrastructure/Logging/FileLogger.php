<?php
declare(strict_types=1);

namespace CivicPortal\Infrastructure\Logging;

use RuntimeException;

final class FileLogger
{
    public function __construct(private readonly string $path)
    {
    }

    public function error(string $message): void
    {
        $directory = dirname($this->path);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Unable to create the log directory.');
        }

        if (file_put_contents($this->path, sprintf("[%s] ERROR %s\n", date(DATE_ATOM), $message), FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException('Unable to write to the application log.');
        }
    }
}
