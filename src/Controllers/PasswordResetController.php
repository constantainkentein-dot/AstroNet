<?php

declare(strict_types=1);

namespace Astronet\Controllers;

use Astronet\Core\Request;
use Astronet\Core\Response;
use Astronet\Core\Validator;
use Astronet\Services\PasswordResetService;
use RuntimeException;

final class PasswordResetController
{
    private PasswordResetService $service;
    private Validator $validator;

    public function __construct()
    {
        $this->service = new PasswordResetService();
        $this->validator = new Validator();
    }

    public function forgotPassword(Request $request, array $params = []): void
    {
        $data = $request->all();
        $errors = $this->validator->validate($data, [
            'email' => 'required|string|email|max:150',
        ]);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        try {
            $result = $this->service->requestVerificationCode(
                (string) $data['email'],
                'password_reset',
                $request->getIpAddress()
            );

            // Never leak whether email is registered
            unset($result['dispatched'], $result['delivery_driver']);

            Response::success(
                $result,
                'Jika email terdaftar di sistem kami, kode verifikasi telah dikirimkan ke email Anda.'
            );
        } catch (RuntimeException $e) {
            $code = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 400;
            $errCode = $code === 429 ? 'OTP_COOLDOWN' : 'EMAIL_SEND_FAILED';
            Response::error($e->getMessage(), $code, $errCode);
        }
    }

    public function requestVerificationCode(Request $request, array $params = []): void
    {
        $data = $request->all();
        if (!isset($data['purpose'])) {
            $data['purpose'] = 'password_reset';
        }

        $errors = $this->validator->validate($data, [
            'email' => 'required|string|email|max:150',
            'purpose' => 'required|string|in:password_reset,email_verification',
        ]);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        try {
            $result = $this->service->requestVerificationCode(
                (string) $data['email'],
                (string) $data['purpose'],
                $request->getIpAddress()
            );

            unset($result['dispatched'], $result['delivery_driver']);

            Response::success(
                $result,
                'Jika email terdaftar di sistem kami, kode verifikasi telah dikirimkan ke email Anda.'
            );
        } catch (RuntimeException $e) {
            $code = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 400;
            $errCode = $code === 429 ? 'OTP_COOLDOWN' : 'EMAIL_SEND_FAILED';
            Response::error($e->getMessage(), $code, $errCode);
        }
    }

    public function verifyCode(Request $request, array $params = []): void
    {
        $data = $request->all();
        if (!isset($data['purpose'])) {
            $data['purpose'] = 'password_reset';
        }

        $errors = $this->validator->validate($data, [
            'email' => 'required|string|email|max:150',
            'code' => 'required|string|otp',
            'purpose' => 'required|string|in:password_reset,email_verification',
        ]);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        try {
            $result = $this->service->verifyCode(
                (string) $data['email'],
                (string) $data['code'],
                (string) $data['purpose']
            );
            Response::success($result, 'Kode verifikasi berhasil diverifikasi.');
        } catch (RuntimeException $e) {
            $code = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 422;
            $errCode = $code === 429 ? 'OTP_LOCKED' : 'OTP_INVALID';
            Response::error($e->getMessage(), $code, $errCode);
        }
    }

    public function resetPassword(Request $request, array $params = []): void
    {
        $data = $request->all();
        $errors = $this->validator->validate($data, [
            'email' => 'required|string|email|max:150',
            'reset_token' => 'required|string|min:32|max:128',
            'new_password' => 'required|string|strong_password',
            'confirm_password' => 'required|string|same:new_password',
        ]);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        try {
            $this->service->resetPassword(
                (string) $data['email'],
                (string) $data['reset_token'],
                (string) $data['new_password']
            );
            Response::success(null, 'Password berhasil direset. Silakan login menggunakan password baru Anda.');
        } catch (RuntimeException $e) {
            $code = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 422;
            Response::error($e->getMessage(), $code, 'PASSWORD_RESET_FAILED');
        }
    }
}
