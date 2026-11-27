<?php

declare(strict_types=1);

namespace Astronet\Models;

use Astronet\Core\Database;
use PDO;

final class VerificationCodeRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function invalidatePendingForUser(int $userId, string $purpose): void
    {
        $stmt = $this->db->prepare(
            'UPDATE email_verification_codes
             SET used_at = NOW()
             WHERE user_id = :user_id AND purpose = :purpose AND used_at IS NULL'
        );
        $stmt->execute([
            'user_id' => $userId,
            'purpose' => $purpose,
        ]);
    }

    public function findLatestCreatedByUser(int $userId, string $purpose): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM email_verification_codes
             WHERE user_id = :user_id AND purpose = :purpose
             ORDER BY id DESC
             LIMIT 1'
        );
        $stmt->execute([
            'user_id' => $userId,
            'purpose' => $purpose,
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findLatestUnusedByEmail(string $email, string $purpose): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM email_verification_codes
             WHERE email = :email AND purpose = :purpose AND used_at IS NULL
             ORDER BY id DESC
             LIMIT 1'
        );
        $stmt->execute([
            'email' => $email,
            'purpose' => $purpose,
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO email_verification_codes
             (user_id, email, purpose, code_hash, max_attempts, expires_at, request_ip)
             VALUES (:user_id, :email, :purpose, :code_hash, :max_attempts, :expires_at, :request_ip)'
        );
        $stmt->execute([
            'user_id' => $data['user_id'],
            'email' => $data['email'],
            'purpose' => $data['purpose'],
            'code_hash' => $data['code_hash'],
            'max_attempts' => $data['max_attempts'],
            'expires_at' => $data['expires_at'],
            'request_ip' => $data['request_ip'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function incrementAttempts(int $id): int
    {
        $stmt = $this->db->prepare(
            'UPDATE email_verification_codes SET attempts = attempts + 1 WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);

        $check = $this->db->prepare('SELECT attempts FROM email_verification_codes WHERE id = :id LIMIT 1');
        $check->execute(['id' => $id]);
        return (int) $check->fetchColumn();
    }

    public function markVerifiedWithResetToken(int $id, string $resetTokenHash, string $resetExpiresAt): void
    {
        $stmt = $this->db->prepare(
            'UPDATE email_verification_codes
             SET verified_at = NOW(),
                 reset_token_hash = :reset_token_hash,
                 reset_expires_at = :reset_expires_at
             WHERE id = :id AND used_at IS NULL'
        );
        $stmt->execute([
            'reset_token_hash' => $resetTokenHash,
            'reset_expires_at' => $resetExpiresAt,
            'id' => $id,
        ]);
    }

    public function markVerifiedOnly(int $id): void
    {
        $stmt = $this->db->prepare(
            'UPDATE email_verification_codes
             SET verified_at = NOW(), used_at = NOW()
             WHERE id = :id AND used_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
    }

    public function findValidResetRecord(string $email, string $resetTokenHash): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM email_verification_codes
             WHERE email = :email
               AND purpose = "password_reset"
               AND reset_token_hash = :reset_token_hash
               AND verified_at IS NOT NULL
               AND used_at IS NULL
             LIMIT 1'
        );
        $stmt->execute([
            'email' => $email,
            'reset_token_hash' => $resetTokenHash,
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function markUsed(int $id): void
    {
        $stmt = $this->db->prepare(
            'UPDATE email_verification_codes SET used_at = NOW() WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
    }
}
