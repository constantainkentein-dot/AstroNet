<?php

declare(strict_types=1);

namespace Astronet\Models;

use Astronet\Core\Database;
use PDO;

final class QuizAttemptRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findById(int $attemptId, bool $forUpdate = false): ?array
    {
        $sql = 'SELECT * FROM quiz_attempts WHERE id = :id LIMIT 1';
        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $attemptId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findActiveAttemptForUser(int $userId, int $quizId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM quiz_attempts
             WHERE user_id = :user_id AND quiz_id = :quiz_id AND status = "in_progress"
             ORDER BY id DESC
             LIMIT 1'
        );
        $stmt->execute(['user_id' => $userId, 'quiz_id' => $quizId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function countUserAttemptsForQuiz(int $userId, int $quizId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM quiz_attempts WHERE user_id = :user_id AND quiz_id = :quiz_id'
        );
        $stmt->execute(['user_id' => $userId, 'quiz_id' => $quizId]);
        return (int) $stmt->fetchColumn();
    }

    public function createAttempt(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO quiz_attempts
             (user_id, quiz_id, status, total_questions, max_possible_xp, started_at, expires_at)
             VALUES (:user_id, :quiz_id, "in_progress", :total_questions, :max_possible_xp, :started_at, :expires_at)'
        );
        $stmt->execute([
            'user_id' => $data['user_id'],
            'quiz_id' => $data['quiz_id'],
            'total_questions' => $data['total_questions'],
            'max_possible_xp' => $data['max_possible_xp'],
            'started_at' => $data['started_at'],
            'expires_at' => $data['expires_at'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function upsertAnswer(array $data): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO quiz_answers
             (attempt_id, question_id, selected_option_id, is_skipped, is_correct, xp_awarded, answered_at)
             VALUES (:attempt_id, :question_id, :selected_option_id, :is_skipped, :is_correct, :xp_awarded, NOW())
             ON DUPLICATE KEY UPDATE
                 selected_option_id = VALUES(selected_option_id),
                 is_skipped = VALUES(is_skipped),
                 is_correct = VALUES(is_correct),
                 xp_awarded = VALUES(xp_awarded),
                 answered_at = NOW()'
        );
        $stmt->execute([
            'attempt_id' => $data['attempt_id'],
            'question_id' => $data['question_id'],
            'selected_option_id' => $data['selected_option_id'],
            'is_skipped' => $data['is_skipped'] ? 1 : 0,
            'is_correct' => $data['is_correct'] ? 1 : 0,
            'xp_awarded' => $data['xp_awarded'],
        ]);
    }

    public function getAnswersMapByAttempt(int $attemptId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM quiz_answers WHERE attempt_id = :attempt_id'
        );
        $stmt->execute(['attempt_id' => $attemptId]);
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['question_id']] = $row;
        }
        return $map;
    }

    public function updateAnsweredCount(int $attemptId, int $answeredCount): void
    {
        $stmt = $this->db->prepare(
            'UPDATE quiz_attempts SET answered_count = :answered_count WHERE id = :id'
        );
        $stmt->execute([
            'answered_count' => $answeredCount,
            'id' => $attemptId,
        ]);
    }

    public function completeAttempt(int $attemptId, array $summary): void
    {
        $stmt = $this->db->prepare(
            'UPDATE quiz_attempts
             SET status = "completed",
                 answered_count = :answered_count,
                 correct_count = :correct_count,
                 wrong_count = :wrong_count,
                 skipped_count = :skipped_count,
                 score_percentage = :score_percentage,
                 xp_earned = :xp_earned,
                 max_possible_xp = :max_possible_xp,
                 max_streak = :max_streak,
                 passed = :passed,
                 duration_seconds = :duration_seconds,
                 completed_at = NOW()
             WHERE id = :id'
        );
        $stmt->execute([
            'answered_count' => $summary['answered_count'],
            'correct_count' => $summary['correct_count'],
            'wrong_count' => $summary['wrong_count'],
            'skipped_count' => $summary['skipped_count'],
            'score_percentage' => $summary['score_percentage'],
            'xp_earned' => $summary['xp_earned'],
            'max_possible_xp' => $summary['max_possible_xp'],
            'max_streak' => $summary['max_streak'],
            'passed' => $summary['passed'] ? 1 : 0,
            'duration_seconds' => $summary['duration_seconds'],
            'id' => $attemptId,
        ]);
    }

    public function markExpired(int $attemptId): void
    {
        $stmt = $this->db->prepare(
            'UPDATE quiz_attempts SET status = "expired" WHERE id = :id AND status = "in_progress"'
        );
        $stmt->execute(['id' => $attemptId]);
    }

    public function getHistoryByUser(int $userId, int $limit = 20, ?int $quizId = null): array
    {
        $sql = 'SELECT a.id AS attempt_id, a.quiz_id, a.status, a.total_questions,
                       a.correct_count, a.wrong_count, a.skipped_count,
                       a.score_percentage, a.xp_earned, a.max_possible_xp,
                       a.max_streak, a.passed, a.duration_seconds,
                       a.started_at, a.completed_at,
                       q.slug AS quiz_slug, q.title AS quiz_title, q.passing_score
                FROM quiz_attempts a
                INNER JOIN quizzes q ON q.id = a.quiz_id
                WHERE a.user_id = :user_id';

        $params = ['user_id' => $userId];
        if ($quizId !== null) {
            $sql .= ' AND a.quiz_id = :quiz_id';
            $params['quiz_id'] = $quizId;
        }

        $sql .= ' ORDER BY a.id DESC LIMIT ' . max(1, min(100, $limit));

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getBestScoresPerQuiz(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT q.id AS quiz_id, q.slug AS quiz_slug, q.title AS quiz_title,
                    COUNT(a.id) AS attempts_count,
                    MAX(a.score_percentage) AS best_score_percentage,
                    MAX(a.xp_earned) AS best_xp,
                    MAX(a.passed) AS passed
             FROM quiz_attempts a
             INNER JOIN quizzes q ON q.id = a.quiz_id
             WHERE a.user_id = :user_id AND a.status = "completed"
             GROUP BY q.id
             ORDER BY q.id ASC'
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function getAverageScorePercentage(int $userId): float
    {
        $stmt = $this->db->prepare(
            'SELECT COALESCE(ROUND(AVG(score_percentage), 2), 0)
             FROM quiz_attempts
             WHERE user_id = :user_id AND status = "completed"'
        );
        $stmt->execute(['user_id' => $userId]);
        return (float) $stmt->fetchColumn();
    }
}
