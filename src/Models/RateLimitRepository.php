<?php

declare(strict_types=1);

namespace Astronet\Models;

use Astronet\Core\Database;
use PDO;

final class RateLimitRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function attempt(string $key, int $maxAttempts, int $windowSeconds): array
    {
        $this->cleanupExpired();

        $stmt = $this->db->prepare(
            'SELECT hits, UNIX_TIMESTAMP(expires_at) AS expires_ts
             FROM rate_limits
             WHERE rate_key = :rate_key
             LIMIT 1'
        );
        $stmt->execute(['rate_key' => $key]);
        $row = $stmt->fetch();
        $now = time();

        if (!$row || (int) $row['expires_ts'] <= $now) {
            $upsert = $this->db->prepare(
                'INSERT INTO rate_limits (rate_key, hits, window_start, expires_at)
                 VALUES (:rate_key, 1, NOW(), DATE_ADD(NOW(), INTERVAL :window SECOND))
                 ON DUPLICATE KEY UPDATE
                     hits = 1,
                     window_start = NOW(),
                     expires_at = DATE_ADD(NOW(), INTERVAL :window_upd SECOND)'
            );
            $upsert->execute([
                'rate_key' => $key,
                'window' => $windowSeconds,
                'window_upd' => $windowSeconds,
            ]);

            return [
                'allowed' => true,
                'hits' => 1,
                'remaining' => max(0, $maxAttempts - 1),
                'retry_after' => 0,
            ];
        }

        $currentHits = (int) $row['hits'];
        $retryAfter = max(1, (int) $row['expires_ts'] - $now);

        if ($currentHits >= $maxAttempts) {
            return [
                'allowed' => false,
                'hits' => $currentHits,
                'remaining' => 0,
                'retry_after' => $retryAfter,
            ];
        }

        $inc = $this->db->prepare('UPDATE rate_limits SET hits = hits + 1 WHERE rate_key = :rate_key');
        $inc->execute(['rate_key' => $key]);
        $newHits = $currentHits + 1;

        return [
            'allowed' => true,
            'hits' => $newHits,
            'remaining' => max(0, $maxAttempts - $newHits),
            'retry_after' => 0,
        ];
    }

    private function cleanupExpired(): void
    {
        $this->db->exec('DELETE FROM rate_limits WHERE expires_at < NOW()');
    }
}
