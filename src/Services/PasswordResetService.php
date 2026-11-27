<?php

declare(strict_types=1);

namespace Astronet\Services;

use Astronet\Core\Database;
use Astronet\Helpers\Security;
use Astronet\Models\AuthTokenRepository;
use Astronet\Models\UserRepository;
use Astronet\Models\VerificationCodeRepository;
use RuntimeException;

final class PasswordResetService
{
    private UserRepository $users;
    private VerificationCodeRepository $codes;
    private AuthTokenRepository $tokens;
    private MailService $mail;
    private array $otpConfig;

    public function __construct()
    {
        $this->users = new UserRepository();
        $this->codes = new VerificationCodeRepository();
        $this->tokens = new AuthTokenRepository();
        $this->mail = new MailService();
        $appConfig = require dirname(__DIR__, 2) . '/config/app.php';
        $this->otpConfig = $appConfig['otp'];
    }

    public function requestVerificationCode(string $rawEmail, string $purpose, string $ip): array
    {
        $email = Security::normalizeEmail($rawEmail);
        $user = $this->users->findByEmail($email);

        if ($user === null || $user['status'] !== 'active') {
            // Prevent email enumeration: return identical generic confirmation
            return [
                'email_masked' => Security::maskEmail($email),
                'purpose' => $purpose,
                'expires_in_minutes' => (int) $this->otpConfig['expiry_minutes'],
                'dispatched' => false,
            ];
        }

        $userId = (int) $user['id'];
        $cooldownSeconds = (int) $this->otpConfig['resend_cooldown_seconds'];
        $latest = $this->codes->findLatestCreatedByUser($userId, $purpose);

        if ($latest !== null && $latest['used_at'] === null) {
            $elapsed = time() - strtotime((string) $latest['created_at']);
            if ($elapsed < $cooldownSeconds) {
                $retryAfter = $cooldownSeconds - $elapsed;
                throw new RuntimeException(
                    "Mohon tunggu {$retryAfter} detik sebelum meminta kode verifikasi baru.",
                    429
                );
            }
        }

        $expiryMinutes = max(1, (int) $this->otpConfig['expiry_minutes']);
        $maxAttempts = max(1, (int) $this->otpConfig['max_attempts']);

        $plainCode = Security::generateOtpCode();
        $codeHash = password_hash($plainCode, PASSWORD_DEFAULT);
        $expiresAt = date('Y-m-d H:i:s', time() + ($expiryMinutes * 60));

        $db = Database::getConnection();
        $db->beginTransaction();
        try {
            $this->codes->invalidatePendingForUser($userId, $purpose);
            $this->codes->create([
                'user_id' => $userId,
                'email' => $email,
                'purpose' => $purpose,
                'code_hash' => $codeHash,
                'max_attempts' => $maxAttempts,
                'expires_at' => $expiresAt,
                'request_ip' => $ip,
            ]);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }

        $recipientName = $user['full_name'] ?: $user['username'];
        $mailResult = $this->mail->sendVerificationCode(
            $email,
            (string) $recipientName,
            $plainCode,
            $purpose,
            $expiryMinutes
        );

        return [
            'email_masked' => Security::maskEmail($email),
            'purpose' => $purpose,
            'expires_in_minutes' => $expiryMinutes,
            'delivery_driver' => $mailResult['driver'],
            'dispatched' => true,
        ];
    }

    public function verifyCode(string $rawEmail, string $code, string $purpose): array
    {
        $email = Security::normalizeEmail($rawEmail);
        $record = $this->codes->findLatestUnusedByEmail($email, $purpose);

        if ($record === null) {
            throw new RuntimeException('Kode verifikasi tidak ditemukan atau sudah digunakan.', 422);
        }

        if (strtotime((string) $record['expires_at']) < time()) {
            $this->codes->markUsed((int) $record['id']);
            throw new RuntimeException('Kode verifikasi telah kedaluwarsa. Silakan minta kode baru.', 422);
        }

        if ((int) $record['attempts'] >= (int) $record['max_attempts']) {
            $this->codes->markUsed((int) $record['id']);
            throw new RuntimeException('Batas percobaan kode verifikasi terlampaui. Silakan minta kode baru.', 429);
        }

        if (!password_verify(trim($code), (string) $record['code_hash'])) {
            $attempts = $this->codes->incrementAttempts((int) $record['id']);
            $remaining = max(0, (int) $record['max_attempts'] - $attempts);
            if ($remaining === 0) {
                $this->codes->markUsed((int) $record['id']);
                throw new RuntimeException('Kode verifikasi salah dan batas percobaan habis. Silakan minta kode baru.', 429);
            }
            throw new RuntimeException("Kode verifikasi salah. Sisa percobaan: {$remaining}.", 422);
        }

        if ($purpose === 'email_verification') {
            $db = Database::getConnection();
            $db->beginTransaction();
            try {
                $this->codes->markVerifiedOnly((int) $record['id']);
                $this->users->markEmailVerified((int) $record['user_id']);
                $db->commit();
            } catch (\Throwable $e) {
                $db->rollBack();
                throw $e;
            }

            return [
                'verified' => true,
                'purpose' => $purpose,
                'email' => $email,
            ];
        }

        $resetToken = Security::generateToken(32);
        $resetTokenHash = Security::hashToken($resetToken);
        $resetTtlMinutes = max(1, (int) $this->otpConfig['reset_token_expiry_minutes']);
        $resetExpiresAt = date('Y-m-d H:i:s', time() + ($resetTtlMinutes * 60));

        $this->codes->markVerifiedWithResetToken((int) $record['id'], $resetTokenHash, $resetExpiresAt);

        return [
            'verified' => true,
            'purpose' => $purpose,
            'email' => $email,
            'reset_token' => $resetToken,
            'reset_expires_at' => $resetExpiresAt,
        ];
    }

    public function resetPassword(string $rawEmail, string $resetToken, string $newPassword): void
    {
        $email = Security::normalizeEmail($rawEmail);
        $tokenHash = Security::hashToken(trim($resetToken));
        $record = $this->codes->findValidResetRecord($email, $tokenHash);

        if ($record === null) {
            throw new RuntimeException('Token reset password tidak valid atau sudah digunakan.', 422);
        }

        if ($record['reset_expires_at'] === null || strtotime((string) $record['reset_expires_at']) < time()) {
            $this->codes->markUsed((int) $record['id']);
            throw new RuntimeException('Token reset password telah kedaluwarsa. Silakan ulangi proses verifikasi.', 422);
        }

        $userId = (int) $record['user_id'];
        $user = $this->users->findById($userId);
        if ($user === null) {
            throw new RuntimeException('Pengguna tidak ditemukan.', 404);
        }

        if (password_verify($newPassword, $user['password_hash'])) {
            throw new RuntimeException('Password baru tidak boleh sama dengan password sebelumnya.', 422);
        }

        $db = Database::getConnection();
        $db->beginTransaction();
        try {
            $this->users->updatePassword($userId, password_hash($newPassword, PASSWORD_DEFAULT));
            $this->codes->markUsed((int) $record['id']);
            $this->tokens->revokeAllForUser($userId);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }
}
