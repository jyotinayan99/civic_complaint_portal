<?php
declare(strict_types=1);

namespace CivicPortal\Support;

use RuntimeException;

final class View
{
    public function __construct(private readonly string $directory)
    {
    }

    /** @param array<string, mixed> $data */
    public function render(string $template, array $data = []): void
    {
        $file = $this->directory . DIRECTORY_SEPARATOR . $template . '.php';
        if (!is_file($file)) {
            throw new RuntimeException('Requested page template was not found.');
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        $content = (string) ob_get_clean();
        require $this->directory . DIRECTORY_SEPARATOR . 'layouts' . DIRECTORY_SEPARATOR . 'main.php';
    }
}
