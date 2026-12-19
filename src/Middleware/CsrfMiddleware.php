<?php
declare(strict_types=1);

namespace CivicPortal\Middleware;

use CivicPortal\Support\Csrf;

final class CsrfMiddleware
{
    public function verify(array $request): void
    {
        Csrf::verify($request['_csrf'] ?? null);
    }
}
