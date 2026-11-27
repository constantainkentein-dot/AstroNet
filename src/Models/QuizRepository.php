<?php

declare(strict_types=1);

namespace Astronet\Models;

use Astronet\Core\Database;
use PDO;

final class QuizRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findAllPublished(?string $topicSlug = null): array
    {
        $sql = 'SELECT q.id, q.material_id, q.topic_id, q.slug, q.title, q.description,
                       q.passing_score, q.time_limit_minutes, q.max_attempts,
                       t.slug AS topic_slug, t.name AS topic_name,
                       m.slug AS material_slug, m.title AS material_title, m.cover_image_url,
                       cp.sector_name, cp.planet_label,
                       COUNT(qs.id) AS questions_count,
                       COALESCE(SUM(qs.xp_reward), 0) AS total_possible_xp
                FROM quizzes q
                INNER JOIN learning_topics t ON t.id = q.topic_id
                LEFT JOIN learning_materials m ON m.id = q.material_id
                LEFT JOIN celestial_profiles cp ON cp.material_id = m.id
                LEFT JOIN questions qs ON qs.quiz_id = q.id AND qs.is_active = 1
                WHERE q.status = "published" AND t.is_active = 1';

        $params = [];
        if ($topicSlug !== null && $topicSlug !== '') {
            $sql .= ' AND t.slug = :topic_slug';
            $params['topic_slug'] = $topicSlug;
        }

        $sql .= ' GROUP BY q.id ORDER BY m.sort_order ASC, q.id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findPublishedBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT q.*,
                    t.slug AS topic_slug, t.name AS topic_name,
                    m.slug AS material_slug, m.title AS material_title, m.cover_image_url,
                    cp.sector_name, cp.planet_label, cp.highlight_fact_label, cp.highlight_fact_value
             FROM quizzes q
             INNER JOIN learning_topics t ON t.id = q.topic_id
             LEFT JOIN learning_materials m ON m.id = q.material_id
             LEFT JOIN celestial_profiles cp ON cp.material_id = m.id
             WHERE q.slug = :slug AND q.status = "published" AND t.is_active = 1
             LIMIT 1'
        );
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findPublishedById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT q.*, m.slug AS material_slug, m.title AS material_title
             FROM quizzes q
             LEFT JOIN learning_materials m ON m.id = q.material_id
             WHERE q.id = :id AND q.status = "published"
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Safe question payload for quiz-taking endpoints (never exposes is_correct or explanation).
     */
    public function getQuestionsForClient(int $quizId): array
    {
        $qStmt = $this->db->prepare(
            'SELECT id, quiz_id, question_text, difficulty, xp_reward, sort_order
             FROM questions
             WHERE quiz_id = :quiz_id AND is_active = 1
             ORDER BY sort_order ASC, id ASC'
        );
        $qStmt->execute(['quiz_id' => $quizId]);
        $questions = $qStmt->fetchAll();

        if (empty($questions)) {
            return [];
        }

        $questionIds = array_column($questions, 'id');
        $placeholders = implode(',', array_fill(0, count($questionIds), '?'));

        $oStmt = $this->db->prepare(
            "SELECT id, question_id, option_key, option_text, sort_order
             FROM question_options
             WHERE question_id IN ({$placeholders})
             ORDER BY question_id ASC, sort_order ASC, id ASC"
        );
        $oStmt->execute($questionIds);
        $optionsByQuestion = [];
        foreach ($oStmt->fetchAll() as $opt) {
            $qid = (int) $opt['question_id'];
            $optionsByQuestion[$qid][] = [
                'id' => (int) $opt['id'],
                'option_key' => $opt['option_key'],
                'option_text' => $opt['option_text'],
            ];
        }

        foreach ($questions as &$q) {
            $qid = (int) $q['id'];
            $q['id'] = $qid;
            $q['quiz_id'] = (int) $q['quiz_id'];
            $q['xp_reward'] = (int) $q['xp_reward'];
            $q['sort_order'] = (int) $q['sort_order'];
            $q['options'] = $optionsByQuestion[$qid] ?? [];
        }

        return $questions;
    }

    /**
     * Server-only grading payload including is_correct and explanation.
     */
    public function getQuestionsWithAnswersForGrading(int $quizId): array
    {
        $qStmt = $this->db->prepare(
            'SELECT id, quiz_id, question_text, difficulty, xp_reward, explanation, sort_order
             FROM questions
             WHERE quiz_id = :quiz_id AND is_active = 1
             ORDER BY sort_order ASC, id ASC'
        );
        $qStmt->execute(['quiz_id' => $quizId]);
        $questions = $qStmt->fetchAll();

        if (empty($questions)) {
            return [];
        }

        $questionIds = array_column($questions, 'id');
        $placeholders = implode(',', array_fill(0, count($questionIds), '?'));

        $oStmt = $this->db->prepare(
            "SELECT id, question_id, option_key, option_text, is_correct
             FROM question_options
             WHERE question_id IN ({$placeholders})
             ORDER BY question_id ASC, sort_order ASC, id ASC"
        );
        $oStmt->execute($questionIds);

        $optionsByQuestion = [];
        foreach ($oStmt->fetchAll() as $opt) {
            $qid = (int) $opt['question_id'];
            $optionsByQuestion[$qid][(int) $opt['id']] = [
                'id' => (int) $opt['id'],
                'option_key' => $opt['option_key'],
                'option_text' => $opt['option_text'],
                'is_correct' => (bool) $opt['is_correct'],
            ];
        }

        $indexed = [];
        foreach ($questions as $q) {
            $qid = (int) $q['id'];
            $opts = $optionsByQuestion[$qid] ?? [];
            $correctOpt = null;
            foreach ($opts as $opt) {
                if ($opt['is_correct']) {
                    $correctOpt = $opt;
                    break;
                }
            }
            $indexed[$qid] = [
                'id' => $qid,
                'question_text' => $q['question_text'],
                'difficulty' => $q['difficulty'],
                'xp_reward' => (int) $q['xp_reward'],
                'explanation' => $q['explanation'],
                'sort_order' => (int) $q['sort_order'],
                'options' => $opts,
                'correct_option' => $correctOpt,
            ];
        }

        return $indexed;
    }
}
