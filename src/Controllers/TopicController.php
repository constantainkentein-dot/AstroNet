<?php

declare(strict_types=1);

namespace Astronet\Controllers;

use Astronet\Core\Request;
use Astronet\Core\Response;
use Astronet\Services\LearningService;

final class TopicController
{
    private LearningService $service;

    public function __construct()
    {
        $this->service = new LearningService();
    }

    public function index(Request $request, array $params = []): void
    {
        $topics = $this->service->listTopics($request->userId());
        Response::success(['topics' => $topics], 'Daftar topik pembelajaran berhasil diambil.');
    }
}
