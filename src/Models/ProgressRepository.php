<?php

declare(strict_types=1);

namespace Astronet\Models;

use Astronet\Core\Database;
use PDO;

final class ProgressRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findByUserAndMaterial(int $userId, int $materialId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM learning_progress
             WHERE user_id = :user_id AND material_id = :material_id
             LIMIT 1'
        );
        $stmt->execute([
            'user_id' => $userId,
            'material_id' => $materialId,
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function upsertProgress(int $userId, int $materialId, array $data): array
    {
        $existing = $this->findByUserAndMaterial($userId, $materialId);

        $status = $data['status'] ?? ($existing['status'] ?? 'in_progress');
        $progressPercent = isset($data['progress_percent'])
            ? max(0, min(100, (int) $data['progress_percent']))
            : (int) ($existing['progress_percent'] ?? 0);

        $videoWatched = isset($data['video_watched'])
            ? ((bool) $data['video_watched'] || (bool) ($existing['video_watched'] ?? false))
            : (bool) ($existing['video_watched'] ?? false);

        $quizPassed = isset($data['quiz_passed'])
            ? ((bool) $data['quiz_passed'] || (bool) ($existing['quiz_passed'] ?? false))
            : (bool) ($existing['quiz_passed'] ?? false);

        $bestQuizScore = $existing['best_quiz_score'] ?? null;
        if (isset($data['quiz_score']) && $data['quiz_score'] !== null) {
            $incomingScore = (float) $data['quiz_score'];
            $bestQuizScore = $bestQuizScore === null ? $incomingScore : max((float) $bestQuizScore, $incomingScore);
        }

        if ($status === 'completed') {
            $progressPercent = 100;
        } elseif ($progressPercent === 100) {
            $status = 'completed';
        } elseif ($existing !== null && $existing['status'] === 'completed') {
            $status = 'completed';
            $progressPercent = 100;
        } elseif ($progressPercent > 0 && $status === 'not_started') {
            $status = 'in_progress';
        }

        $completedAt = $existing['completed_at'] ?? null;
        if ($status === 'completed' && $completedAt === null) {
            $completedAt = date('Y-m-d H:i:s');
        }

        $stmt = $this->db->prepare(
            'INSERT INTO learning_progress
             (user_id, material_id, status, progress_percent, video_watched, quiz_passed, best_quiz_score, last_accessed_at, completed_at)
             VALUES (:user_id, :material_id, :status, :progress_percent, :video_watched, :quiz_passed, :best_quiz_score, NOW(), :completed_at)
             ON DUPLICATE KEY UPDATE
                 status = VALUES(status),
                 progress_percent = VALUES(progress_percent),
                 video_watched = VALUES(video_watched),
                 quiz_passed = VALUES(quiz_passed),
                 best_quiz_score = VALUES(best_quiz_score),
                 last_accessed_at = NOW(),
                 completed_at = COALESCE(completed_at, VALUES(completed_at))'
        );

        $stmt->execute([
            'user_id' => $userId,
            'material_id' => $materialId,
            'status' => $status,
            'progress_percent' => $progressPercent,
            'video_watched' => $videoWatched ? 1 : 0,
            'quiz_passed' => $quizPassed ? 1 : 0,
            'best_quiz_score' => $bestQuizScore,
            'completed_at' => $completedAt,
        ]);

        return $this->findByUserAndMaterial($userId, $materialId) ?? [];
    }

    public function getUserMaterialProgressMap(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT material_id, status, progress_percent, video_watched, quiz_passed, best_quiz_score, last_accessed_at, completed_at
             FROM learning_progress
             WHERE user_id = :user_id'
        );
        $stmt->execute(['user_id' => $userId]);

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['material_id']] = $row;
        }
        return $map;
    }

    public function getTopicProgressBreakdown(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT t.id AS topic_id, t.slug AS topic_slug, t.name AS topic_name,
                    COUNT(m.id) AS total_materials,
                    SUM(CASE WHEN lp.status = "completed" THEN 1 ELSE 0 END) AS completed_materials,
                    SUM(CASE WHEN lp.status = "in_progress" THEN 1 ELSE 0 END) AS in_progress_materials,
                    COALESCE(ROUND(AVG(COALESCE(lp.progress_percent, 0)), 2), 0) AS completion_percentage
             FROM learning_topics t
             LEFT JOIN learning_materials m ON m.topic_id = t.id AND m.status = "published"
             LEFT JOIN learning_progress lp ON lp.material_id = m.id AND lp.user_id = :user_id
             WHERE t.is_active = 1
             GROUP BY t.id
             ORDER BY t.sort_order ASC'
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function getDetailedMaterialsProgress(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT m.id AS material_id, m.slug, m.title, m.material_type, m.sort_order,
                    t.slug AS topic_slug, t.name AS topic_name,
                    COALESCE(lp.status, "not_started") AS status,
                    COALESCE(lp.progress_percent, 0) AS progress_percent,
                    COALESCE(lp.video_watched, 0) AS video_watched,
                    COALESCE(lp.quiz_passed, 0) AS quiz_passed,
                    lp.best_quiz_score,
                    lp.last_accessed_at,
                    lp.completed_at
             FROM learning_materials m
             INNER JOIN learning_topics t ON t.id = m.topic_id
             LEFT JOIN learning_progress lp ON lp.material_id = m.id AND lp.user_id = :user_id
             WHERE m.status = "published" AND t.is_active = 1
             ORDER BY t.sort_order ASC, m.sort_order ASC'
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function getOverallSummary(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT
                (SELECT COUNT(*) FROM learning_materials m INNER JOIN learning_topics t ON t.id = m.topic_id WHERE m.status = "published" AND t.is_active = 1) AS total_materials,
                (SELECT COUNT(*) FROM learning_materials m INNER JOIN learning_topics t ON t.id = m.topic_id WHERE m.status = "published" AND t.is_active = 1 AND m.material_type = "planetarium") AS total_planetarium,
                (SELECT COUNT(*) FROM learning_progress lp INNER JOIN learning_materials m ON m.id = lp.material_id WHERE lp.user_id = :u1 AND lp.status = "completed" AND m.status = "published") AS completed_materials,
                (SELECT COUNT(*) FROM learning_progress lp INNER JOIN learning_materials m ON m.id = lp.material_id WHERE lp.user_id = :u2 AND lp.status = "completed" AND m.status = "published" AND m.material_type = "planetarium") AS completed_planetarium,
                (SELECT COUNT(*) FROM quizzes WHERE status = "published") AS total_quizzes,
                (SELECT COUNT(DISTINCT quiz_id) FROM quiz_attempts WHERE user_id = :u3 AND status = "completed" AND passed = 1) AS passed_quizzes'
        );
        $stmt->execute(['u1' => $userId, 'u2' => $userId, 'u3' => $userId]);
        $row = $stmt->fetch() ?: [];

        $totalMaterials = (int) ($row['total_materials'] ?? 0);
        $completedMaterials = (int) ($row['completed_materials'] ?? 0);

        return [
            'total_materials' => $totalMaterials,
            'completed_materials' => $completedMaterials,
            'remaining_materials' => max(0, $totalMaterials - $completedMaterials),
            'overall_progress_percentage' => $totalMaterials > 0 ? round(($completedMaterials / $totalMaterials) * 100, 2) : 0.0,
            'total_planetarium' => (int) ($row['total_planetarium'] ?? 0),
            'completed_planetarium' => (int) ($row['completed_planetarium'] ?? 0),
            'total_quizzes' => (int) ($row['total_quizzes'] ?? 0),
            'passed_quizzes' => (int) ($row['passed_quizzes'] ?? 0),
        ];
    }
}
