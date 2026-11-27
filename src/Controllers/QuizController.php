<?php

declare(strict_types=1);

namespace Astronet\Controllers;

use Astronet\Core\Request;
use Astronet\Core\Response;
use Astronet\Core\Validator;
use Astronet\Services\QuizService;
use RuntimeException;

final class QuizController
{
    private QuizService $service;
    private Validator $validator;

    public function __construct()
    {
        $this->service = new QuizService();
        $this->validator = new Validator();
    }

    public function index(Request $request, array $params = []): void
    {
        $topic = $request->query('topic');
        $quizzes = $this->service->listQuizzes(
            $request->userId(),
            is_string($topic) ? $topic : null
        );
        Response::success(['quizzes' => $quizzes], 'Daftar quiz berhasil diambil.');
    }

    public function show(Request $request, array $params = []): void
    {
        $slug = trim((string) ($params['slug'] ?? ''));
        $includeQuestions = filter_var($request->query('include_questions', false), FILTER_VALIDATE_BOOLEAN);

        try {
            $quiz = $this->service->getQuizDetail($slug, $request->userId(), $includeQuestions);
            Response::success(['quiz' => $quiz], 'Detail quiz berhasil diambil.');
        } catch (RuntimeException $e) {
            Response::error($e->getMessage(), 404, 'QUIZ_NOT_FOUND');
        }
    }

    public function start(Request $request, array $params = []): void
    {
        $userId = $request->userId();
        if ($userId === null) {
            Response::error('Autentikasi diperlukan.', 401, 'UNAUTHORIZED');
        }

        $slug = trim((string) ($params['slug'] ?? ''));

        try {
            $data = $this->service->startAttempt($slug, $userId);
            Response::success($data, $data['resumed'] ? 'Melanjutkan sesi quiz yang sedang berlangsung.' : 'Sesi quiz dimulai.', $data['resumed'] ? 200 : 201);
        } catch (RuntimeException $e) {
            $code = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 400;
            Response::error($e->getMessage(), $code, 'QUIZ_START_FAILED');
        }
    }

    public function saveAnswer(Request $request, array $params = []): void
    {
        $userId = $request->userId();
        if ($userId === null) {
            Response::error('Autentikasi diperlukan.', 401, 'UNAUTHORIZED');
        }

        $attemptId = (int) ($params['attemptId'] ?? 0);
        $data = $request->all();

        $errors = $this->validator->validate($data, [
            'question_id' => 'required|integer',
            'selected_option_id' => 'nullable|integer',
            'is_skipped' => 'nullable|boolean',
        ]);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        $isSkipped = filter_var($data['is_skipped'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $selectedOptionId = isset($data['selected_option_id']) && $data['selected_option_id'] !== null
            ? (int) $data['selected_option_id']
            : null;

        if (!$isSkipped && $selectedOptionId === null) {
            Response::validationError([
                'selected_option_id' => ['selected_option_id wajib diisi jika soal tidak dilewati.'],
            ]);
        }

        try {
            $result = $this->service->saveSingleAnswer(
                $attemptId,
                $userId,
                (int) $data['question_id'],
                $selectedOptionId,
                $isSkipped
            );
            Response::success($result, 'Jawaban berhasil disimpan.');
        } catch (RuntimeException $e) {
            $code = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 400;
            Response::error($e->getMessage(), $code, 'SAVE_ANSWER_FAILED');
        }
    }

    public function submit(Request $request, array $params = []): void
    {
        $userId = $request->userId();
        if ($userId === null) {
            Response::error('Autentikasi diperlukan.', 401, 'UNAUTHORIZED');
        }

        $attemptId = (int) ($params['attemptId'] ?? 0);
        $data = $request->all();

        $errors = $this->validator->validate($data, [
            'answers' => 'nullable|array',
        ]);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        $answers = is_array($data['answers'] ?? null) ? $data['answers'] : [];

        try {
            $result = $this->service->submitAttempt($attemptId, $userId, $answers);
            Response::success($result, 'Quiz berhasil disubmit dan dinilai.');
        } catch (RuntimeException $e) {
            $code = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 400;
            $errCode = $code === 409 ? 'ALREADY_SUBMITTED' : 'QUIZ_SUBMIT_FAILED';
            Response::error($e->getMessage(), $code, $errCode);
        }
    }

    public function result(Request $request, array $params = []): void
    {
        $userId = $request->userId();
        if ($userId === null) {
            Response::error('Autentikasi diperlukan.', 401, 'UNAUTHORIZED');
        }

        $attemptId = (int) ($params['attemptId'] ?? 0);

        try {
            $result = $this->service->getAttemptResult($attemptId, $userId);
            Response::success($result, 'Hasil quiz berhasil diambil.');
        } catch (RuntimeException $e) {
            $code = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 404;
            Response::error($e->getMessage(), $code, 'QUIZ_RESULT_ERROR');
        }
    }

    public function history(Request $request, array $params = []): void
    {
        $userId = $request->userId();
        if ($userId === null) {
            Response::error('Autentikasi diperlukan.', 401, 'UNAUTHORIZED');
        }

        $limit = (int) $request->query('limit', 20);
        $quizSlug = $request->query('quiz');

        try {
            $history = $this->service->getHistory(
                $userId,
                $limit,
                is_string($quizSlug) ? $quizSlug : null
            );
            Response::success($history, 'Riwayat percobaan quiz berhasil diambil.');
        } catch (RuntimeException $e) {
            $code = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 400;
            Response::error($e->getMessage(), $code, 'QUIZ_HISTORY_ERROR');
        }
    }
}
