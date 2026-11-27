<?php

declare(strict_types=1);

namespace Astronet\Controllers;

use Astronet\Core\Request;
use Astronet\Core\Response;
use Astronet\Core\Validator;
use Astronet\Models\UserRepository;
use Astronet\Services\AuthService;
use RuntimeException;

final class AuthController
{
    private AuthService $auth;
    private Validator $validator;

    public function __construct()
    {
        $this->auth = new AuthService();
        $this->validator = new Validator();
    }

    public function register(Request $request, array $params = []): void
    {
        $data = $request->all();
        $errors = $this->validator->validate($data, [
            'username' => 'required|string|username',
            'email' => 'required|string|email|max:150',
            'full_name' => 'nullable|string|min:2|max:100',
            'password' => 'required|string|strong_password',
            'confirm_password' => 'required|string|same:password',
        ]);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        try {
            $result = $this->auth->register($data, $request->getIpAddress(), $request->getUserAgent());
            Response::success($result, 'Registrasi akun berhasil.', 201);
        } catch (RuntimeException $e) {
            $code = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 400;
            $errKey = $code === 409 ? 'DUPLICATE_ACCOUNT' : 'REGISTER_FAILED';
            Response::error($e->getMessage(), $code, $errKey);
        }
    }

    public function login(Request $request, array $params = []): void
    {
        $data = $request->all();
        $identifier = $data['identifier'] ?? ($data['username'] ?? ($data['email'] ?? ''));
        $normalized = [
            'identifier' => is_string($identifier) ? trim($identifier) : '',
            'password' => $data['password'] ?? '',
        ];

        $errors = $this->validator->validate($normalized, [
            'identifier' => 'required|string|max:150',
            'password' => 'required|string',
        ]);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        try {
            $result = $this->auth->login(
                $normalized['identifier'],
                (string) $normalized['password'],
                $request->getIpAddress(),
                $request->getUserAgent()
            );
            Response::success($result, 'Login berhasil.');
        } catch (RuntimeException $e) {
            $code = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 401;
            Response::error($e->getMessage(), $code, 'AUTH_FAILED');
        }
    }

    public function logout(Request $request, array $params = []): void
    {
        $this->auth->logout($request->getAuthToken());
        Response::success(null, 'Logout berhasil.');
    }

    public function me(Request $request, array $params = []): void
    {
        $user = $request->user();
        if ($user === null) {
            Response::error('Autentikasi diperlukan.', 401, 'UNAUTHORIZED');
        }

        Response::success([
            'user' => UserRepository::toPublicArray($user),
        ], 'Data pengguna berhasil diambil.');
    }
}
