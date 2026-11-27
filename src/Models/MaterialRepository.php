<?php

declare(strict_types=1);

namespace Astronet\Models;

use Astronet\Core\Database;
use PDO;

final class MaterialRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findPublished(?string $topicSlug = null, ?string $type = null, ?string $search = null): array
    {
        $sql = 'SELECT m.id, m.topic_id, m.slug, m.title, m.subtitle, m.material_type,
                       m.sort_order, m.summary, m.cover_image_url, m.video_url,
                       m.estimated_read_minutes, m.created_at, m.updated_at,
                       t.slug AS topic_slug, t.name AS topic_name,
                       cp.sector_name, cp.planet_label, cp.distance_label, cp.distance_value,
                       cp.rotation_time, cp.revolution_time, cp.highlight_fact_label, cp.highlight_fact_value,
                       q.slug AS quiz_slug, q.title AS quiz_title
                FROM learning_materials m
                INNER JOIN learning_topics t ON t.id = m.topic_id
                LEFT JOIN celestial_profiles cp ON cp.material_id = m.id
                LEFT JOIN quizzes q ON q.material_id = m.id AND q.status = "published"
                WHERE m.status = "published" AND t.is_active = 1';

        $params = [];

        if ($topicSlug !== null && $topicSlug !== '') {
            $sql .= ' AND t.slug = :topic_slug';
            $params['topic_slug'] = $topicSlug;
        }

        if ($type !== null && $type !== '') {
            $sql .= ' AND m.material_type = :material_type';
            $params['material_type'] = $type;
        }

        if ($search !== null && trim($search) !== '') {
            $sql .= ' AND (m.title LIKE :q1 OR m.subtitle LIKE :q2 OR m.summary LIKE :q3)';
            $term = '%' . trim($search) . '%';
            $params['q1'] = $term;
            $params['q2'] = $term;
            $params['q3'] = $term;
        }

        $sql .= ' ORDER BY t.sort_order ASC, m.sort_order ASC, m.id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findPublishedBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT m.*,
                    t.slug AS topic_slug, t.name AS topic_name,
                    cp.sector_name, cp.planet_label, cp.distance_label, cp.distance_value,
                    cp.rotation_time, cp.revolution_time, cp.temperature_info,
                    cp.atmosphere_info, cp.geography_info, cp.water_info,
                    cp.highlight_fact_label, cp.highlight_fact_value,
                    q.id AS quiz_id, q.slug AS quiz_slug, q.title AS quiz_title,
                    q.passing_score AS quiz_passing_score, q.time_limit_minutes AS quiz_time_limit
             FROM learning_materials m
             INNER JOIN learning_topics t ON t.id = m.topic_id
             LEFT JOIN celestial_profiles cp ON cp.material_id = m.id
             LEFT JOIN quizzes q ON q.material_id = m.id AND q.status = "published"
             WHERE m.slug = :slug AND m.status = "published" AND t.is_active = 1
             LIMIT 1'
        );
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findPublishedById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM learning_materials WHERE id = :id AND status = "published" LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
