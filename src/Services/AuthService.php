<?php

declare(strict_types=1);

namespace Astronet\Services;

use Astronet\Core\Database;
use Astronet\Core\Env;
use Astronet\Helpers\Security;
use Astronet\Models\AuthTokenRepository;
use Astronet\Models\ProgressRepository;
use Astronet\Models\QuizAttemptRepository;
use Astronet\Models\UserRepository;
use RuntimeException;

final class AuthService
{
    private UserRepository $users;
    private AuthTokenRepository $tokens;
    private array $appConfig;

    public function __construct()
    {
        $this->users = new UserRepository();
        $this->tokens = new AuthTokenRepository();
        $this->appConfig = require dirname(__DIR__, 2) . '/config/app.php';
    }

    public function register(array $input, string $ip, string $userAgent): array
    {
        $username = Security::normalizeUsername((string) $input['username']);
        $email = Security::normalizeEmail((string) $input['email']);
        $fullName = isset($input['full_name']) && trim((string) $input['full_name']) !== ''
            ? trim((string) $input['full_name'])
            : $username;

        if ($this->users->existsByEmail($email)) {
            throw new RuntimeException('Email sudah terdaftar. Gunakan email lain.', 409);
        }

        if ($this->users->existsByUsername($username)) {
            throw new RuntimeException('Username sudah digunakan. Pilih username lain.', 409);
        }

        $passwordHash = password_hash((string) $input['password'], PASSWORD_DEFAULT);

        $userId = $this->users->create([
            'username' => $username,
            'email' => $email,
            'full_name' => $fullName,
            'password_hash' => $passwordHash,
            'status' => 'active',
        ]);

        $user = $this->users->findById($userId);
        $tokenData = $this->issueTokenForUser($userId, $ip, $userAgent);
        $this->users->updateLastLogin($userId);

        return [
            'user' => UserRepository::toPublicArray($user),
            'token' => $tokenData,
        ];
    }

    public function login(string $identifier, string $password, string $ip, string $userAgent): array
    {
        $user = $this->users->findByEmailOrUsername($identifier);

        if ($user === null || !password_verify($password, $user['password_hash'])) {
            throw new RuntimeException('Username/email atau password salah.', 401);
        }

        if ($user['status'] !== 'active') {
            throw new RuntimeException('Akun Anda sedang dinonaktifkan. Hubungi administrator.', 403);
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $this->users->updatePassword((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        }

        $this->users->updateLastLogin((int) $user['id']);
        $freshUser = $this->users->findById((int) $user['id']);
        $tokenData = $this->issueTokenForUser((int) $user['id'], $ip, $userAgent);

        return [
            'user' => UserRepository::toPublicArray($freshUser),
            'token' => $tokenData,
        ];
    }

    public function logout(?string $plainToken): void
    {
        if ($plainToken !== null && $plainToken !== '') {
            $this->tokens->revokeByHash(Security::hashToken($plainToken));
        }

        $this->clearAuthCookie();
    }

    public function getProfileOverview(int $userId): array
    {
        $user = $this->users->findById($userId);
        if ($user === null) {
            throw new RuntimeException('Pengguna tidak ditemukan.', 404);
        }

        $progressRepo = new ProgressRepository();
        $attemptRepo = new QuizAttemptRepository();

        $summary = $progressRepo->getOverallSummary($userId);
        $recentAttempts = $attemptRepo->getHistoryByUser($userId, 5);
        $bestQuizScores = $attemptRepo->getBestScoresPerQuiz($userId);

        $badges = [
            [
                'code' => 'cosmic_explorer',
                'name' => 'Cosmic Explorer',
                'description' => 'Menyelesaikan minimal 1 materi pembelajaran astronomi.',
                'unlocked' => $summary['completed_materials'] >= 1,
            ],
            [
                'code' => 'quiz_challenger',
                'name' => 'Quiz Challenger',
                'description' => 'Lulus minimal 1 kuis planetarium dengan nilai >= 70%.',
                'unlocked' => $summary['passed_quizzes'] >= 1,
            ],
            [
                'code' => 'solar_master',
                'name' => 'Solar System Master',
                'description' => 'Menyelesaikan seluruh 8 modul Planetarium Tata Surya.',
                'unlocked' => $summary['completed_planetarium'] >= 8,
            ],
        ];

        return [
            'user' => UserRepository::toPublicArray($user),
            'score_akhir' => [
                'total_xp' => (int) $user['total_xp'],
                'quizzes_passed' => $summary['passed_quizzes'],
                'total_quizzes' => $summary['total_quizzes'],
                'average_score_percentage' => $attemptRepo->getAverageScorePercentage($userId),
                'best_scores_per_quiz' => $bestQuizScores,
                'recent_attempts' => $recentAttempts,
            ],
            'learning_summary' => $summary,
            'badges' => $badges,
        ];
    }

    public function updateProfile(int $userId, array $input): array
    {
        $current = $this->users->findById($userId);
        if ($current === null) {
            throw new RuntimeException('Pengguna tidak ditemukan.', 404);
        }

        $username = isset($input['username'])
            ? Security::normalizeUsername((string) $input['username'])
            : $current['username'];

        if ($username !== $current['username'] && $this->users->existsByUsername($username, $userId)) {
            throw new RuntimeException('Username sudah digunakan oleh pengguna lain.', 409);
        }

        $fullName = array_key_exists('full_name', $input)
            ? (trim((string) $input['full_name']) !== '' ? trim((string) $input['full_name']) : null)
            : $current['full_name'];

        $avatarUrl = array_key_exists('avatar_url', $input)
            ? (trim((string) $input['avatar_url']) !== '' ? trim((string) $input['avatar_url']) : null)
            : $current['avatar_url'];

        $this->users->updateProfile($userId, [
            'username' => $username,
            'full_name' => $fullName,
            'avatar_url' => $avatarUrl,
        ]);

        return UserRepository::toPublicArray($this->users->findById($userId));
    }

    public function changePassword(int $userId, string $currentPassword, string $newPassword, ?string $currentToken): void
    {
        $user = $this->users->findById($userId);
        if ($user === null) {
            throw new RuntimeException('Pengguna tidak ditemukan.', 404);
        }

        if (!password_verify($currentPassword, $user['password_hash'])) {
            throw new RuntimeException('Password saat ini tidak sesuai.', 422);
        }

        if (password_verify($newPassword, $user['password_hash'])) {
            throw new RuntimeException('Password baru tidak boleh sama dengan password lama.', 422);
        }

        $db = Database::getConnection();
        $db->beginTransaction();
        try {
            $this->users->updatePassword($userId, password_hash($newPassword, PASSWORD_DEFAULT));
            $this->tokens->revokeAllForUser($userId);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }

        if ($currentToken !== null) {
            $this->clearAuthCookie();
        }
    }

    private function issueTokenForUser(int $userId, string $ip, string $userAgent): array
    {
        $ttlHours = max(1, (int) $this->appConfig['auth']['token_ttl_hours']);
        $plainToken = Security::generateToken(32);
        $tokenHash = Security::hashToken($plainToken);
        $expiresTs = time() + ($ttlHours * 3600);
        $expiresAt = date('Y-m-d H:i:s', $expiresTs);

        $this->tokens->create($userId, $tokenHash, $expiresAt, $ip, $userAgent);
        $this->setAuthCookie($plainToken, $expiresTs);

        return [
            'access_token' => $plainToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt,
            'expires_in_seconds' => $ttlHours * 3600,
        ];
    }

    private function setAuthCookie(string $plainToken, int $expiresTs): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        $cookieName = (string) Env::get('AUTH_COOKIE_NAME', 'astronet_session');
        $secure = (bool) $this->appConfig['auth']['cookie_secure'];

        setcookie($cookieName, $plainToken, [
            'expires' => $expiresTs,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function clearAuthCookie(): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        $cookieName = (string) Env::get('AUTH_COOKIE_NAME', 'astronet_session');
        setcookie($cookieName, '', [
            'expires' => time() - 3600,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
