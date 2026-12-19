<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$environmentFile = $root . DIRECTORY_SEPARATOR . '.env';
if (is_file($environmentFile)) {
    foreach (parse_ini_file($environmentFile, false, INI_SCANNER_RAW) ?: [] as $key => $value) {
        if (getenv($key) === false) {
            putenv($key . '=' . $value);
        }
    }
}

$resolvePath = static function (string $path) use ($root): string {
    return str_starts_with($path, DIRECTORY_SEPARATOR) || preg_match('/\A[A-Za-z]:\\\\/', $path) === 1
        ? $path
        : $root . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
};

return [
    'root' => $root,
    'database' => $resolvePath(getenv('DB_PATH') ?: 'storage/database/portal.sqlite'),
    'logs' => $resolvePath(getenv('LOG_PATH') ?: 'storage/logs/app.log'),
    'uploads' => $resolvePath(getenv('UPLOAD_PATH') ?: 'storage/uploads'),
];
