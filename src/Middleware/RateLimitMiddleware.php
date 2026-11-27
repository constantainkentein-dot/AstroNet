<?php

declare(strict_types=1);

namespace Astronet\Middleware;

use Astronet\Core\Request;
use Astronet\Core\Response;
use Astronet\Models\RateLimitRepository;

final class RateLimitMiddleware
{
    public function __construct(
        private readonly string $action,
        private readonly int $maxAttempts = 10,
        private readonly int $windowSeconds = 60
    ) {
    }

    public function handle(Request $request): void
    {
        $ip = $request->getIpAddress();
        $key = sprintf('%s:%s', $this->action, sha1($ip));

        $repo = new RateLimitRepository();
        $result = $repo->attempt($key, $this->maxAttempts, $this->windowSeconds);

        if (!$result['allowed']) {
            Response::error(
                'Terlalu banyak percobaan. Silakan coba lagi beberapa saat lagi.',
                429,
                'RATE_LIMIT_EXCEEDED',
                ['retry_after_seconds' => $result['retry_after']]
            );
        }
    }
}
