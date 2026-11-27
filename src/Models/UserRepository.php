<?php

declare(strict_types=1);

namespace Astronet\Models;

use Astronet\Core\Database;
use PDO;

final class UserRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByUsername(string $username): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $username]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByEmailOrUsername(string $identifier): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM users WHERE email = :email OR username = :username LIMIT 1'
        );
        $stmt->execute([
            'email' => strtolower(trim($identifier)),
            'username' => trim($identifier),
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function existsByEmail(string $email, ?int $excludeUserId = null): bool
    {
        if ($excludeUserId !== null) {
            $stmt = $this->db->prepare(
                'SELECT 1 FROM users WHERE email = :email AND id <> :id LIMIT 1'
            );
            $stmt->execute(['email' => $email, 'id' => $excludeUserId]);
        } else {
            $stmt = $this->db->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
            $stmt->execute(['email' => $email]);
        }

        return (bool) $stmt->fetchColumn();
    }

    public function existsByUsername(string $username, ?int $excludeUserId = null): bool
    {
        if ($excludeUserId !== null) {
            $stmt = $this->db->prepare(
                'SELECT 1 FROM users WHERE username = :username AND id <> :id LIMIT 1'
            );
            $stmt->execute(['username' => $username, 'id' => $excludeUserId]);
        } else {
            $stmt = $this->db->prepare('SELECT 1 FROM users WHERE username = :username LIMIT 1');
            $stmt->execute(['username' => $username]);
        }

        return (bool) $stmt->fetchColumn();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (username, email, full_name, password_hash, status)
             VALUES (:username, :email, :full_name, :password_hash, :status)'
        );
        $stmt->execute([
            'username' => $data['username'],
            'email' => $data['email'],
            'full_name' => $data['full_name'] ?? null,
            'password_hash' => $data['password_hash'],
            'status' => $data['status'] ?? 'active',
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function updateProfile(int $userId, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE users
             SET username = :username,
                 full_name = :full_name,
                 avatar_url = :avatar_url
             WHERE id = :id'
        );

        return $stmt->execute([
            'username' => $data['username'],
            'full_name' => $data['full_name'] ?? null,
            'avatar_url' => $data['avatar_url'] ?? null,
            'id' => $userId,
        ]);
    }

    public function updatePassword(int $userId, string $passwordHash): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        return $stmt->execute([
            'hash' => $passwordHash,
            'id' => $userId,
        ]);
    }

    public function markEmailVerified(int $userId): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id = :id'
        );
        return $stmt->execute(['id' => $userId]);
    }

    public function updateLastLogin(int $userId): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
        return $stmt->execute(['id' => $userId]);
    }

    public function recalculateAndUpdateTotalXp(int $userId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COALESCE(SUM(best_xp), 0) AS total_xp
             FROM (
                 SELECT MAX(xp_earned) AS best_xp
                 FROM quiz_attempts
                 WHERE user_id = :user_id AND status = "completed"
                 GROUP BY quiz_id
             ) AS best_scores'
        );
        $stmt->execute(['user_id' => $userId]);
        $totalXp = (int) $stmt->fetchColumn();

        $upd = $this->db->prepare('UPDATE users SET total_xp = :total_xp WHERE id = :id');
        $upd->execute(['total_xp' => $totalXp, 'id' => $userId]);

        return $totalXp;
    }

    public static function toPublicArray(array $user): array
    {
        return [
            'id' => (int) $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'full_name' => $user['full_name'],
            'avatar_url' => $user['avatar_url'],
            'total_xp' => (int) ($user['total_xp'] ?? 0),
            'email_verified' => $user['email_verified_at'] !== null,
            'email_verified_at' => $user['email_verified_at'],
            'status' => $user['status'],
            'last_login_at' => $user['last_login_at'],
            'created_at' => $user['created_at'],
        ];
    }
}
