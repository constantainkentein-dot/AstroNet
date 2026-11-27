<?php

declare(strict_types=1);

namespace Astronet\Services;

use Astronet\Core\Database;
use Astronet\Models\ProgressRepository;
use Astronet\Models\QuizAttemptRepository;
use Astronet\Models\QuizRepository;
use Astronet\Models\UserRepository;
use RuntimeException;

final class QuizService
{
    private QuizRepository $quizzes;
    private QuizAttemptRepository $attempts;
    private ProgressRepository $progress;
    private UserRepository $users;

    public function __construct()
    {
        $this->quizzes = new QuizRepository();
        $this->attempts = new QuizAttemptRepository();
        $this->progress = new ProgressRepository();
        $this->users = new UserRepository();
    }

    public function listQuizzes(?int $userId, ?string $topicSlug = null): array
    {
        $items = $this->quizzes->findAllPublished($topicSlug);

        $bestByQuiz = [];
        if ($userId !== null) {
            foreach ($this->attempts->getBestScoresPerQuiz($userId) as $row) {
                $bestByQuiz[(int) $row['quiz_id']] = $row;
            }
        }

        return array_map(static function (array $q) use ($bestByQuiz): array {
            $qid = (int) $q['id'];
            $best = $bestByQuiz[$qid] ?? null;

            return [
                'id' => $qid,
                'slug' => $q['slug'],
                'title' => $q['title'],
                'description' => $q['description'],
                'passing_score' => (float) $q['passing_score'],
                'time_limit_minutes' => $q['time_limit_minutes'] !== null ? (int) $q['time_limit_minutes'] : null,
                'max_attempts' => $q['max_attempts'] !== null ? (int) $q['max_attempts'] : null,
                'questions_count' => (int) $q['questions_count'],
                'total_possible_xp' => (int) $q['total_possible_xp'],
                'topic' => [
                    'slug' => $q['topic_slug'],
                    'name' => $q['topic_name'],
                ],
                'material' => $q['material_slug'] !== null ? [
                    'id' => (int) $q['material_id'],
                    'slug' => $q['material_slug'],
                    'title' => $q['material_title'],
                    'cover_image_url' => $q['cover_image_url'],
                    'sector_name' => $q['sector_name'],
                    'planet_label' => $q['planet_label'],
                ] : null,
                'user_best' => $best ? [
                    'attempts_count' => (int) $best['attempts_count'],
                    'best_score_percentage' => (float) $best['best_score_percentage'],
                    'best_xp' => (int) $best['best_xp'],
                    'passed' => (bool) $best['passed'],
                ] : null,
            ];
        }, $items);
    }

    public function getQuizDetail(string $slug, ?int $userId, bool $includeQuestions = false): array
    {
        $quiz = $this->quizzes->findPublishedBySlug($slug);
        if ($quiz === null) {
            throw new RuntimeException('Quiz tidak ditemukan.', 404);
        }

        $safeQuestions = $this->quizzes->getQuestionsForClient((int) $quiz['id']);
        $totalPossibleXp = array_sum(array_column($safeQuestions, 'xp_reward'));

        $payload = [
            'id' => (int) $quiz['id'],
            'slug' => $quiz['slug'],
            'title' => $quiz['title'],
            'description' => $quiz['description'],
            'passing_score' => (float) $quiz['passing_score'],
            'time_limit_minutes' => $quiz['time_limit_minutes'] !== null ? (int) $quiz['time_limit_minutes'] : null,
            'max_attempts' => $quiz['max_attempts'] !== null ? (int) $quiz['max_attempts'] : null,
            'questions_count' => count($safeQuestions),
            'total_possible_xp' => $totalPossibleXp,
            'material' => $quiz['material_slug'] !== null ? [
                'id' => (int) $quiz['material_id'],
                'slug' => $quiz['material_slug'],
                'title' => $quiz['material_title'],
                'cover_image_url' => $quiz['cover_image_url'],
                'sector_name' => $quiz['sector_name'],
                'planet_label' => $quiz['planet_label'],
                'highlight_fact_label' => $quiz['highlight_fact_label'],
                'highlight_fact_value' => $quiz['highlight_fact_value'],
            ] : null,
        ];

        if ($includeQuestions) {
            $payload['questions'] = $safeQuestions;
        }

        if ($userId !== null) {
            $history = $this->attempts->getHistoryByUser($userId, 5, (int) $quiz['id']);
            $payload['recent_attempts'] = $history;
        }

        return $payload;
    }

    public function startAttempt(string $slug, int $userId): array
    {
        $quiz = $this->quizzes->findPublishedBySlug($slug);
        if ($quiz === null) {
            throw new RuntimeException('Quiz tidak ditemukan.', 404);
        }

        $quizId = (int) $quiz['id'];
        $questions = $this->quizzes->getQuestionsForClient($quizId);
        if (empty($questions)) {
            throw new RuntimeException('Quiz belum memiliki pertanyaan aktif.', 422);
        }

        $totalPossibleXp = array_sum(array_column($questions, 'xp_reward'));

        // Check existing in_progress attempt
        $active = $this->attempts->findActiveAttemptForUser($userId, $quizId);
        if ($active !== null) {
            if ($active['expires_at'] !== null && strtotime((string) $active['expires_at']) < time()) {
                $this->attempts->markExpired((int) $active['id']);
            } else {
                $savedMap = $this->attempts->getAnswersMapByAttempt((int) $active['id']);
                $savedAnswers = [];
                foreach ($savedMap as $qid => $ans) {
                    $savedAnswers[] = [
                        'question_id' => $qid,
                        'selected_option_id' => $ans['selected_option_id'] !== null ? (int) $ans['selected_option_id'] : null,
                        'is_skipped' => (bool) $ans['is_skipped'],
                    ];
                }

                return [
                    'resumed' => true,
                    'attempt' => $this->formatAttemptHeader($active),
                    'quiz' => [
                        'id' => $quizId,
                        'slug' => $quiz['slug'],
                        'title' => $quiz['title'],
                        'passing_score' => (float) $quiz['passing_score'],
                        'sector_name' => $quiz['sector_name'],
                        'planet_label' => $quiz['planet_label'],
                        'highlight_fact_label' => $quiz['highlight_fact_label'],
                        'highlight_fact_value' => $quiz['highlight_fact_value'],
                    ],
                    'questions' => $questions,
                    'saved_answers' => $savedAnswers,
                ];
            }
        }

        if ($quiz['max_attempts'] !== null) {
            $usedAttempts = $this->attempts->countUserAttemptsForQuiz($userId, $quizId);
            if ($usedAttempts >= (int) $quiz['max_attempts']) {
                throw new RuntimeException('Anda telah mencapai batas maksimal percobaan untuk quiz ini.', 422);
            }
        }

        $startedAt = date('Y-m-d H:i:s');
        $expiresAt = $quiz['time_limit_minutes'] !== null
            ? date('Y-m-d H:i:s', time() + ((int) $quiz['time_limit_minutes'] * 60))
            : null;

        $attemptId = $this->attempts->createAttempt([
            'user_id' => $userId,
            'quiz_id' => $quizId,
            'total_questions' => count($questions),
            'max_possible_xp' => $totalPossibleXp,
            'started_at' => $startedAt,
            'expires_at' => $expiresAt,
        ]);

        $attempt = $this->attempts->findById($attemptId);

        return [
            'resumed' => false,
            'attempt' => $this->formatAttemptHeader($attempt),
            'quiz' => [
                'id' => $quizId,
                'slug' => $quiz['slug'],
                'title' => $quiz['title'],
                'passing_score' => (float) $quiz['passing_score'],
                'sector_name' => $quiz['sector_name'],
                'planet_label' => $quiz['planet_label'],
                'highlight_fact_label' => $quiz['highlight_fact_label'],
                'highlight_fact_value' => $quiz['highlight_fact_value'],
            ],
            'questions' => $questions,
            'saved_answers' => [],
        ];
    }

    public function saveSingleAnswer(
        int $attemptId,
        int $userId,
        int $questionId,
        ?int $selectedOptionId,
        bool $isSkipped
    ): array {
        $attempt = $this->attempts->findById($attemptId);
        if ($attempt === null) {
            throw new RuntimeException('Attempt quiz tidak ditemukan.', 404);
        }
        if ((int) $attempt['user_id'] !== $userId) {
            throw new RuntimeException('Anda tidak memiliki akses ke attempt quiz ini.', 403);
        }
        if ($attempt['status'] !== 'in_progress') {
            throw new RuntimeException('Attempt quiz ini sudah selesai atau kedaluwarsa.', 409);
        }
        if ($attempt['expires_at'] !== null && strtotime((string) $attempt['expires_at']) + 5 < time()) {
            $this->attempts->markExpired($attemptId);
            throw new RuntimeException('Waktu pengerjaan quiz telah habis.', 422);
        }

        $questions = $this->quizzes->getQuestionsWithAnswersForGrading((int) $attempt['quiz_id']);
        if (!isset($questions[$questionId])) {
            throw new RuntimeException('Pertanyaan tidak valid untuk quiz ini.', 422);
        }

        $question = $questions[$questionId];
        $isCorrect = false;
        $xpAwarded = 0;

        if (!$isSkipped) {
            if ($selectedOptionId === null || !isset($question['options'][$selectedOptionId])) {
                throw new RuntimeException('Pilihan jawaban tidak valid untuk pertanyaan ini.', 422);
            }
            $isCorrect = $question['options'][$selectedOptionId]['is_correct'];
            $xpAwarded = $isCorrect ? $question['xp_reward'] : 0;
        } else {
            $selectedOptionId = null;
        }

        $this->attempts->upsertAnswer([
            'attempt_id' => $attemptId,
            'question_id' => $questionId,
            'selected_option_id' => $selectedOptionId,
            'is_skipped' => $isSkipped,
            'is_correct' => $isCorrect,
            'xp_awarded' => $xpAwarded,
        ]);

        $answersMap = $this->attempts->getAnswersMapByAttempt($attemptId);
        $this->attempts->updateAnsweredCount($attemptId, count($answersMap));

        return [
            'attempt_id' => $attemptId,
            'question_id' => $questionId,
            'saved' => true,
            'is_skipped' => $isSkipped,
            'answered_count' => count($answersMap),
            'total_questions' => (int) $attempt['total_questions'],
        ];
    }

    public function submitAttempt(int $attemptId, int $userId, array $submittedAnswers = []): array
    {
        $db = Database::getConnection();
        $db->beginTransaction();

        try {
            $attempt = $this->attempts->findById($attemptId, true);
            if ($attempt === null) {
                throw new RuntimeException('Attempt quiz tidak ditemukan.', 404);
            }
            if ((int) $attempt['user_id'] !== $userId) {
                throw new RuntimeException('Anda tidak memiliki akses ke attempt quiz ini.', 403);
            }
            if ($attempt['status'] === 'completed') {
                throw new RuntimeException('Quiz ini sudah disubmit sebelumnya.', 409);
            }
            if ($attempt['status'] === 'expired') {
                throw new RuntimeException('Attempt quiz ini sudah kedaluwarsa.', 422);
            }
            if ($attempt['expires_at'] !== null && strtotime((string) $attempt['expires_at']) + 5 < time()) {
                $this->attempts->markExpired($attemptId);
                $db->commit();
                throw new RuntimeException('Waktu pengerjaan quiz telah habis.', 422);
            }

            $quiz = $this->quizzes->findPublishedById((int) $attempt['quiz_id']);
            if ($quiz === null) {
                throw new RuntimeException('Quiz tidak ditemukan.', 404);
            }

            $questions = $this->quizzes->getQuestionsWithAnswersForGrading((int) $attempt['quiz_id']);
            if (empty($questions)) {
                throw new RuntimeException('Quiz tidak memiliki pertanyaan aktif.', 422);
            }

            // Validate and store any batch answers sent during final submit
            foreach ($submittedAnswers as $item) {
                if (!is_array($item) || !isset($item['question_id'])) {
                    throw new RuntimeException('Format jawaban tidak valid.', 422);
                }

                $qid = (int) $item['question_id'];
                if (!isset($questions[$qid])) {
                    throw new RuntimeException("Pertanyaan ID {$qid} tidak termasuk dalam quiz ini.", 422);
                }

                $question = $questions[$qid];
                $isSkipped = !empty($item['is_skipped']) || !isset($item['selected_option_id']) || $item['selected_option_id'] === null;
                $selectedOptionId = $isSkipped ? null : (int) $item['selected_option_id'];
                $isCorrect = false;
                $xpAwarded = 0;

                if (!$isSkipped) {
                    if (!isset($question['options'][$selectedOptionId])) {
                        throw new RuntimeException("Opsi jawaban tidak valid untuk pertanyaan ID {$qid}.", 422);
                    }
                    $isCorrect = $question['options'][$selectedOptionId]['is_correct'];
                    $xpAwarded = $isCorrect ? $question['xp_reward'] : 0;
                }

                $this->attempts->upsertAnswer([
                    'attempt_id' => $attemptId,
                    'question_id' => $qid,
                    'selected_option_id' => $selectedOptionId,
                    'is_skipped' => $isSkipped,
                    'is_correct' => $isCorrect,
                    'xp_awarded' => $xpAwarded,
                ]);
            }

            $savedMap = $this->attempts->getAnswersMapByAttempt($attemptId);

            $totalQuestions = count($questions);
            $correctCount = 0;
            $wrongCount = 0;
            $skippedCount = 0;
            $xpEarned = 0;
            $maxPossibleXp = 0;
            $currentStreak = 0;
            $maxStreak = 0;

            foreach ($questions as $qid => $question) {
                $maxPossibleXp += $question['xp_reward'];
                $ans = $savedMap[$qid] ?? null;

                if ($ans === null) {
                    $this->attempts->upsertAnswer([
                        'attempt_id' => $attemptId,
                        'question_id' => $qid,
                        'selected_option_id' => null,
                        'is_skipped' => true,
                        'is_correct' => false,
                        'xp_awarded' => 0,
                    ]);
                    $skippedCount++;
                    $currentStreak = 0;
                    continue;
                }

                if ((bool) $ans['is_skipped']) {
                    $skippedCount++;
                    $currentStreak = 0;
                } elseif ((bool) $ans['is_correct']) {
                    $correctCount++;
                    $xpEarned += (int) $ans['xp_awarded'];
                    $currentStreak++;
                    if ($currentStreak > $maxStreak) {
                        $maxStreak = $currentStreak;
                    }
                } else {
                    $wrongCount++;
                    $currentStreak = 0;
                }
            }

            $answeredCount = $correctCount + $wrongCount;
            $scorePercentage = $totalQuestions > 0 ? round(($correctCount / $totalQuestions) * 100, 2) : 0.0;
            $passed = $scorePercentage >= (float) $quiz['passing_score'];
            $durationSeconds = max(0, time() - strtotime((string) $attempt['started_at']));

            $this->attempts->completeAttempt($attemptId, [
                'answered_count' => $answeredCount,
                'correct_count' => $correctCount,
                'wrong_count' => $wrongCount,
                'skipped_count' => $skippedCount,
                'score_percentage' => $scorePercentage,
                'xp_earned' => $xpEarned,
                'max_possible_xp' => $maxPossibleXp,
                'max_streak' => $maxStreak,
                'passed' => $passed,
                'duration_seconds' => $durationSeconds,
            ]);

            $userTotalXp = $this->users->recalculateAndUpdateTotalXp($userId);

            if ($quiz['material_id'] !== null) {
                $this->progress->upsertProgress($userId, (int) $quiz['material_id'], [
                    'status' => $passed ? 'completed' : 'in_progress',
                    'progress_percent' => $passed ? 100 : 75,
                    'quiz_passed' => $passed,
                    'quiz_score' => $scorePercentage,
                ]);
            }

            $db->commit();

            $result = $this->getAttemptResult($attemptId, $userId);
            $result['user_total_xp'] = $userTotalXp;
            return $result;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public function getAttemptResult(int $attemptId, int $userId): array
    {
        $attempt = $this->attempts->findById($attemptId);
        if ($attempt === null) {
            throw new RuntimeException('Hasil quiz tidak ditemukan.', 404);
        }
        if ((int) $attempt['user_id'] !== $userId) {
            throw new RuntimeException('Anda tidak berhak melihat hasil quiz pengguna lain.', 403);
        }

        $quiz = $this->quizzes->findPublishedById((int) $attempt['quiz_id']);

        if ($attempt['status'] !== 'completed') {
            return [
                'attempt' => $this->formatAttemptHeader($attempt),
                'quiz' => $quiz ? [
                    'id' => (int) $quiz['id'],
                    'slug' => $quiz['slug'],
                    'title' => $quiz['title'],
                ] : null,
                'review' => [],
            ];
        }

        $questions = $this->quizzes->getQuestionsWithAnswersForGrading((int) $attempt['quiz_id']);
        $answersMap = $this->attempts->getAnswersMapByAttempt($attemptId);

        $review = [];
        foreach ($questions as $qid => $q) {
            $ans = $answersMap[$qid] ?? null;
            $selectedId = $ans && $ans['selected_option_id'] !== null ? (int) $ans['selected_option_id'] : null;
            $selectedOpt = $selectedId !== null && isset($q['options'][$selectedId])
                ? [
                    'id' => $q['options'][$selectedId]['id'],
                    'option_key' => $q['options'][$selectedId]['option_key'],
                    'option_text' => $q['options'][$selectedId]['option_text'],
                ]
                : null;

            $correctOpt = $q['correct_option'] ? [
                'id' => $q['correct_option']['id'],
                'option_key' => $q['correct_option']['option_key'],
                'option_text' => $q['correct_option']['option_text'],
            ] : null;

            $review[] = [
                'question_id' => $qid,
                'sort_order' => $q['sort_order'],
                'question_text' => $q['question_text'],
                'difficulty' => $q['difficulty'],
                'xp_reward' => $q['xp_reward'],
                'selected_option' => $selectedOpt,
                'correct_option' => $correctOpt,
                'is_skipped' => $ans ? (bool) $ans['is_skipped'] : true,
                'is_correct' => $ans ? (bool) $ans['is_correct'] : false,
                'xp_awarded' => $ans ? (int) $ans['xp_awarded'] : 0,
                'explanation' => $q['explanation'],
            ];
        }

        return [
            'attempt' => [
                'attempt_id' => (int) $attempt['id'],
                'status' => $attempt['status'],
                'total_questions' => (int) $attempt['total_questions'],
                'answered_count' => (int) $attempt['answered_count'],
                'correct_count' => (int) $attempt['correct_count'],
                'wrong_count' => (int) $attempt['wrong_count'],
                'skipped_count' => (int) $attempt['skipped_count'],
                'score_percentage' => (float) $attempt['score_percentage'],
                'xp_earned' => (int) $attempt['xp_earned'],
                'max_possible_xp' => (int) $attempt['max_possible_xp'],
                'max_streak' => (int) $attempt['max_streak'],
                'passed' => (bool) $attempt['passed'],
                'duration_seconds' => $attempt['duration_seconds'] !== null ? (int) $attempt['duration_seconds'] : null,
                'started_at' => $attempt['started_at'],
                'completed_at' => $attempt['completed_at'],
            ],
            'quiz' => $quiz ? [
                'id' => (int) $quiz['id'],
                'slug' => $quiz['slug'],
                'title' => $quiz['title'],
                'passing_score' => (float) $quiz['passing_score'],
                'material_slug' => $quiz['material_slug'],
            ] : null,
            'review' => $review,
        ];
    }

    public function getHistory(int $userId, int $limit = 20, ?string $quizSlug = null): array
    {
        $quizId = null;
        if ($quizSlug !== null && $quizSlug !== '') {
            $quiz = $this->quizzes->findPublishedBySlug($quizSlug);
            if ($quiz === null) {
                throw new RuntimeException('Quiz tidak ditemukan.', 404);
            }
            $quizId = (int) $quiz['id'];
        }

        $rows = $this->attempts->getHistoryByUser($userId, $limit, $quizId);
        foreach ($rows as &$row) {
            $row['attempt_id'] = (int) $row['attempt_id'];
            $row['quiz_id'] = (int) $row['quiz_id'];
            $row['total_questions'] = (int) $row['total_questions'];
            $row['correct_count'] = (int) $row['correct_count'];
            $row['wrong_count'] = (int) $row['wrong_count'];
            $row['skipped_count'] = (int) $row['skipped_count'];
            $row['score_percentage'] = (float) $row['score_percentage'];
            $row['xp_earned'] = (int) $row['xp_earned'];
            $row['max_possible_xp'] = (int) $row['max_possible_xp'];
            $row['max_streak'] = (int) $row['max_streak'];
            $row['passed'] = (bool) $row['passed'];
            $row['passing_score'] = (float) $row['passing_score'];
        }

        return [
            'history' => $rows,
            'best_scores' => $this->attempts->getBestScoresPerQuiz($userId),
        ];
    }

    private function formatAttemptHeader(array $attempt): array
    {
        return [
            'attempt_id' => (int) $attempt['id'],
            'quiz_id' => (int) $attempt['quiz_id'],
            'status' => $attempt['status'],
            'total_questions' => (int) $attempt['total_questions'],
            'answered_count' => (int) $attempt['answered_count'],
            'max_possible_xp' => (int) $attempt['max_possible_xp'],
            'started_at' => $attempt['started_at'],
            'expires_at' => $attempt['expires_at'],
        ];
    }
}
