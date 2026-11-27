<?php

declare(strict_types=1);

namespace Astronet\Services;

use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;

final class MailService
{
    private array $config;
    private string $logPath;

    public function __construct()
    {
        $this->config = require dirname(__DIR__, 2) . '/config/mail.php';
        $this->logPath = dirname(__DIR__, 2) . '/storage/logs/mail.log';
    }

    public function sendVerificationCode(
        string $toEmail,
        string $recipientName,
        string $code,
        string $purpose,
        int $expiryMinutes
    ): array {
        $isReset = $purpose === 'password_reset';
        $subject = $isReset
            ? 'ASTRONET - Kode Verifikasi Reset Password'
            : 'ASTRONET - Kode Verifikasi Email Akun';

        $heading = $isReset ? 'Reset Password Akun ASTRONET' : 'Verifikasi Email Akun ASTRONET';
        $intro = $isReset
            ? 'Kami menerima permintaan untuk mengatur ulang password akun ASTRONET Anda. Masukkan 6 digit kode verifikasi berikut pada halaman verifikasi:'
            : 'Terima kasih telah bergabung dengan ASTRONET. Masukkan 6 digit kode verifikasi berikut untuk memverifikasi alamat email Anda:';

        $safeName = htmlspecialchars($recipientName, ENT_QUOTES, 'UTF-8');
        $safeCode = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');

        $htmlBody = <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>{$subject}</title>
</head>
<body style="margin:0;padding:0;background-color:#070b14;font-family:Arial,Helvetica,sans-serif;color:#e5e7eb;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#070b14;padding:32px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="560" cellspacing="0" cellpadding="0" style="max-width:560px;background-color:#111827;border:1px solid #1f2937;border-radius:12px;overflow:hidden;">
          <tr>
            <td style="padding:24px 32px;background:linear-gradient(135deg,#0f172a,#1e1b4b);border-bottom:1px solid #1f2937;">
              <h1 style="margin:0;font-size:24px;letter-spacing:2px;color:#ffffff;">ASTRONET</h1>
              <p style="margin:4px 0 0;font-size:12px;color:#93c5fd;">Astronomy E-Learning Platform</p>
            </td>
          </tr>
          <tr>
            <td style="padding:32px;">
              <h2 style="margin:0 0 12px;font-size:20px;color:#ffffff;">{$heading}</h2>
              <p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#d1d5db;">Halo <strong>{$safeName}</strong>,</p>
              <p style="margin:0 0 24px;font-size:14px;line-height:1.6;color:#d1d5db;">{$intro}</p>
              <div style="text-align:center;margin:24px 0;padding:20px;background-color:#0b1220;border:1px dashed #38bdf8;border-radius:10px;">
                <span style="font-size:34px;font-weight:bold;letter-spacing:8px;color:#38bdf8;">{$safeCode}</span>
              </div>
              <p style="margin:0 0 12px;font-size:13px;line-height:1.6;color:#9ca3af;">
                Kode ini berlaku selama <strong>{$expiryMinutes} menit</strong> dan hanya dapat digunakan satu kali.
              </p>
              <p style="margin:0;font-size:13px;line-height:1.6;color:#9ca3af;">
                Jika Anda tidak melakukan permintaan ini, abaikan email ini dan jangan bagikan kode kepada siapa pun.
              </p>
            </td>
          </tr>
          <tr>
            <td style="padding:16px 32px;background-color:#0b1220;border-top:1px solid #1f2937;font-size:12px;color:#6b7280;text-align:center;">
              &copy; 2026 ASTRONET. Journey Beyond Earth Into the Vast Universe.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;

        $textBody = "ASTRONET - {$heading}\n\n"
            . "Halo {$recipientName},\n\n"
            . "{$intro}\n\n"
            . "Kode Verifikasi Anda: {$code}\n\n"
            . "Kode ini berlaku selama {$expiryMinutes} menit dan bersifat rahasia.\n"
            . "Jika Anda tidak meminta kode ini, silakan abaikan email ini.\n";

        if (!$this->config['enabled']) {
            $this->writeLog(sprintf(
                "[%s] [LOCAL_LOG_MODE] To: %s | Purpose: %s | Subject: %s | Code: %s (Expires in %d min)\n",
                date('Y-m-d H:i:s'),
                $toEmail,
                $purpose,
                $subject,
                $code,
                $expiryMinutes
            ));

            return [
                'sent' => true,
                'driver' => 'local_log',
            ];
        }

        if (empty($this->config['host']) || empty($this->config['username']) || empty($this->config['password'])) {
            $this->writeLog(sprintf(
                "[%s] [SMTP_CONFIG_MISSING] Failed to send email to %s: SMTP credentials are not configured.\n",
                date('Y-m-d H:i:s'),
                $toEmail
            ));
            throw new RuntimeException('Konfigurasi SMTP belum lengkap. Silakan periksa file .env.');
        }

        $mailer = new PHPMailer(true);

        try {
            $mailer->isSMTP();
            $mailer->Host = (string) $this->config['host'];
            $mailer->SMTPAuth = true;
            $mailer->Username = (string) $this->config['username'];
            $mailer->Password = (string) $this->config['password'];
            $mailer->Port = (int) $this->config['port'];
            $mailer->CharSet = 'UTF-8';

            $encryption = strtolower((string) $this->config['encryption']);
            if ($encryption === 'ssl') {
                $mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } elseif ($encryption === 'tls') {
                $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            }

            $mailer->setFrom((string) $this->config['from_address'], (string) $this->config['from_name']);
            $mailer->addAddress($toEmail, $recipientName);

            $mailer->isHTML(true);
            $mailer->Subject = $subject;
            $mailer->Body = $htmlBody;
            $mailer->AltBody = $textBody;

            $mailer->send();

            $this->writeLog(sprintf(
                "[%s] [SMTP_SENT] To: %s | Purpose: %s\n",
                date('Y-m-d H:i:s'),
                $toEmail,
                $purpose
            ));

            return [
                'sent' => true,
                'driver' => 'smtp',
            ];
        } catch (PHPMailerException $e) {
            $this->writeLog(sprintf(
                "[%s] [SMTP_ERROR] To: %s | Error: %s\n",
                date('Y-m-d H:i:s'),
                $toEmail,
                $e->getMessage()
            ));
            throw new RuntimeException('Gagal mengirim email verifikasi melalui SMTP.', 502, $e);
        }
    }

    private function writeLog(string $line): void
    {
        $dir = dirname($this->logPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($this->logPath, $line, FILE_APPEND | LOCK_EX);
    }
}
