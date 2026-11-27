<?php

declare(strict_types=1);

namespace Astronet\Models;

use Astronet\Core\Database;
use PDO;

final class TopicRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findAllActive(): array
    {
        $stmt = $this->db->query(
            'SELECT t.id, t.slug, t.name, t.description, t.sort_order,
                    COUNT(m.id) AS materials_count
             FROM learning_topics t
             LEFT JOIN learning_materials m
               ON m.topic_id = t.id AND m.status = "published"
             WHERE t.is_active = 1
             GROUP BY t.id
             ORDER BY t.sort_order ASC, t.id ASC'
        );

        return $stmt->fetchAll();
    }

    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, slug, name, description, sort_order
             FROM learning_topics
             WHERE slug = :slug AND is_active = 1
             LIMIT 1'
        );
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
