<?php

declare(strict_types=1);

namespace Astronet\Middleware;

use Astronet\Core\Env;
use Astronet\Core\Request;
use Astronet\Core\Response;
use Astronet\Helpers\Security;
use Astronet\Models\AuthTokenRepository;

final class AuthMiddleware
{
    public function handle(Request $request): void
    {
        $plainToken = $this->extractToken($request);

        if ($plainToken === null || $plainToken === '') {
            Response::error('Autentikasi diperlukan. Silakan login terlebih dahulu.', 401, 'UNAUTHORIZED');
        }

        $tokenHash = Security::hashToken($plainToken);
        $repo = new AuthTokenRepository();
        $record = $repo->findActiveWithUser($tokenHash);

        if ($record === null) {
            Response::error('Sesi tidak valid atau telah berakhir. Silakan login kembali.', 401, 'INVALID_TOKEN');
        }

        $repo->touch((int) $record['token_id']);
        $request->setAuthenticatedUser($record, $plainToken);
    }

    private function extractToken(Request $request): ?string
    {
        $bearer = $request->getBearerToken();
        if ($bearer !== null) {
            return $bearer;
        }

        $cookieName = (string) Env::get('AUTH_COOKIE_NAME', 'astronet_session');
        $cookieToken = $request->cookie($cookieName);
        return $cookieToken !== null ? trim($cookieToken) : null;
    }
}
