<?php

declare(strict_types=1);

namespace Astronet\Middleware;

use Astronet\Core\Env;
use Astronet\Core\Request;
use Astronet\Helpers\Security;
use Astronet\Models\AuthTokenRepository;

final class OptionalAuthMiddleware
{
    public function handle(Request $request): void
    {
        $plainToken = $request->getBearerToken();
        if ($plainToken === null) {
            $cookieName = (string) Env::get('AUTH_COOKIE_NAME', 'astronet_session');
            $plainToken = $request->cookie($cookieName);
        }

        if ($plainToken === null || trim($plainToken) === '') {
            return;
        }

        $repo = new AuthTokenRepository();
        $record = $repo->findActiveWithUser(Security::hashToken(trim($plainToken)));
        if ($record !== null) {
            $repo->touch((int) $record['token_id']);
            $request->setAuthenticatedUser($record, trim($plainToken));
        }
    }
}
