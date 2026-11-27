<?php

declare(strict_types=1);

namespace Astronet\Controllers;

use Astronet\Core\Request;
use Astronet\Core\Response;
use Astronet\Core\Validator;
use Astronet\Services\AuthService;
use RuntimeException;

final class ProfileController
{
    private AuthService $auth;
    private Validator $validator;

    public function __construct()
    {
        $this->auth = new AuthService();
        $this->validator = new Validator();
    }

    public function show(Request $request, array $params = []): void
    {
        $userId = $request->userId();
        if ($userId === null) {
            Response::error('Autentikasi diperlukan.', 401, 'UNAUTHORIZED');
        }

        try {
            $overview = $this->auth->getProfileOverview($userId);
            Response::success($overview, 'Profil pengguna berhasil dimuat.');
        } catch (RuntimeException $e) {
            Response::error($e->getMessage(), 404, 'USER_NOT_FOUND');
        }
    }

    public function update(Request $request, array $params = []): void
    {
        $userId = $request->userId();
        if ($userId === null) {
            Response::error('Autentikasi diperlukan.', 401, 'UNAUTHORIZED');
        }

        $data = $request->all();
        $errors = $this->validator->validate($data, [
            'username' => 'nullable|string|username',
            'full_name' => 'nullable|string|min:2|max:100',
            'avatar_url' => 'nullable|string|max:255',
        ]);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        try {
            $updated = $this->auth->updateProfile($userId, $data);
            Response::success(['user' => $updated], 'Profil berhasil diperbarui.');
        } catch (RuntimeException $e) {
            $code = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 400;
            Response::error($e->getMessage(), $code, 'PROFILE_UPDATE_FAILED');
        }
    }

    public function changePassword(Request $request, array $params = []): void
    {
        $userId = $request->userId();
        if ($userId === null) {
            Response::error('Autentikasi diperlukan.', 401, 'UNAUTHORIZED');
        }

        $data = $request->all();
        $errors = $this->validator->validate($data, [
            'current_password' => 'required|string',
            'new_password' => 'required|string|strong_password',
            'confirm_password' => 'required|string|same:new_password',
        ]);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        try {
            $this->auth->changePassword(
                $userId,
                (string) $data['current_password'],
                (string) $data['new_password'],
                $request->getAuthToken()
            );
            Response::success(null, 'Password berhasil diubah. Silakan login ulang dengan password baru Anda.');
        } catch (RuntimeException $e) {
            $code = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 422;
            Response::error($e->getMessage(), $code, 'PASSWORD_CHANGE_FAILED');
        }
    }
}
