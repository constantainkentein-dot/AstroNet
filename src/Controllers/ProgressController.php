<?php

declare(strict_types=1);

namespace Astronet\Controllers;

use Astronet\Core\Request;
use Astronet\Core\Response;
use Astronet\Services\LearningService;

final class ProgressController
{
    private LearningService $service;

    public function __construct()
    {
        $this->service = new LearningService();
    }

    public function index(Request $request, array $params = []): void
    {
        $userId = $request->userId();
        if ($userId === null) {
            Response::error('Autentikasi diperlukan.', 401, 'UNAUTHORIZED');
        }

        $progress = $this->service->getOverallProgress($userId);
        Response::success($progress, 'Data progress belajar berhasil diambil.');
    }
}
