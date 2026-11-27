<?php

declare(strict_types=1);

namespace Astronet\Models;

use Astronet\Core\Database;
use PDO;

final class AuthTokenRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function create(int $userId, string $tokenHash, string $expiresAt, ?string $ip, ?string $userAgent): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO auth_tokens (user_id, token_hash, ip_address, user_agent, expires_at)
             VALUES (:user_id, :token_hash, :ip_address, :user_agent, :expires_at)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'token_hash' => $tokenHash,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
            'expires_at' => $expiresAt,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function findActiveWithUser(string $tokenHash): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT t.id AS token_id, t.expires_at AS token_expires_at, u.*
             FROM auth_tokens t
             INNER JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = :token_hash
               AND t.revoked_at IS NULL
               AND t.expires_at > NOW()
               AND u.status = "active"
             LIMIT 1'
        );
        $stmt->execute(['token_hash' => $tokenHash]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function touch(int $tokenId): void
    {
        $stmt = $this->db->prepare('UPDATE auth_tokens SET last_used_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $tokenId]);
    }

    public function revokeByHash(string $tokenHash): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE auth_tokens SET revoked_at = NOW() WHERE token_hash = :token_hash AND revoked_at IS NULL'
        );
        $stmt->execute(['token_hash' => $tokenHash]);
        return $stmt->rowCount() > 0;
    }

    public function revokeAllForUser(int $userId): int
    {
        $stmt = $this->db->prepare(
            'UPDATE auth_tokens SET revoked_at = NOW() WHERE user_id = :user_id AND revoked_at IS NULL'
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->rowCount();
    }
}
