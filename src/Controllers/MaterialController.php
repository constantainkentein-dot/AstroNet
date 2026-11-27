<?php

declare(strict_types=1);

namespace Astronet\Controllers;

use Astronet\Core\Request;
use Astronet\Core\Response;
use Astronet\Core\Validator;
use Astronet\Services\LearningService;
use RuntimeException;

final class MaterialController
{
    private LearningService $service;
    private Validator $validator;

    public function __construct()
    {
        $this->service = new LearningService();
        $this->validator = new Validator();
    }

    public function index(Request $request, array $params = []): void
    {
        $topic = $request->query('topic');
        $type = $request->query('type');
        $search = $request->query('q');

        if ($type !== null && $type !== '' && !in_array($type, ['planetarium', 'article'], true)) {
            Response::validationError(['type' => ['Tipe materi harus planetarium atau article.']]);
        }

        $materials = $this->service->listMaterials(
            is_string($topic) ? $topic : null,
            is_string($type) ? $type : null,
            is_string($search) ? $search : null,
            $request->userId()
        );

        Response::success(['materials' => $materials], 'Daftar materi pembelajaran berhasil diambil.');
    }

    public function show(Request $request, array $params = []): void
    {
        $slug = trim((string) ($params['slug'] ?? ''));
        if ($slug === '') {
            Response::error('Slug materi wajib disertakan.', 400, 'INVALID_SLUG');
        }

        try {
            $detail = $this->service->getMaterialDetail($slug, $request->userId());
            Response::success(['material' => $detail], 'Detail materi pembelajaran berhasil diambil.');
        } catch (RuntimeException $e) {
            Response::error($e->getMessage(), 404, 'MATERIAL_NOT_FOUND');
        }
    }

    public function updateProgress(Request $request, array $params = []): void
    {
        $userId = $request->userId();
        if ($userId === null) {
            Response::error('Autentikasi diperlukan.', 401, 'UNAUTHORIZED');
        }

        $slug = trim((string) ($params['slug'] ?? ''));
        $data = $request->all();

        $errors = $this->validator->validate($data, [
            'status' => 'nullable|string|in:not_started,in_progress,completed',
            'progress_percent' => 'nullable|integer',
            'video_watched' => 'nullable|boolean',
        ]);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        if (isset($data['progress_percent']) && ((int) $data['progress_percent'] < 0 || (int) $data['progress_percent'] > 100)) {
            Response::validationError(['progress_percent' => ['progress_percent harus antara 0 hingga 100.']]);
        }

        try {
            $result = $this->service->updateMaterialProgress($slug, $userId, $data);
            Response::success($result, 'Progress belajar berhasil diperbarui.');
        } catch (RuntimeException $e) {
            $code = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 400;
            Response::error($e->getMessage(), $code, 'PROGRESS_UPDATE_FAILED');
        }
    }
}
