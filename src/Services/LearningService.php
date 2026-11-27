<?php

declare(strict_types=1);

namespace Astronet\Services;

use Astronet\Models\MaterialRepository;
use Astronet\Models\ProgressRepository;
use Astronet\Models\TopicRepository;
use RuntimeException;

final class LearningService
{
    private TopicRepository $topics;
    private MaterialRepository $materials;
    private ProgressRepository $progress;

    public function __construct()
    {
        $this->topics = new TopicRepository();
        $this->materials = new MaterialRepository();
        $this->progress = new ProgressRepository();
    }

    public function listTopics(?int $userId = null): array
    {
        $topics = $this->topics->findAllActive();
        if ($userId === null) {
            return $topics;
        }

        $breakdown = $this->progress->getTopicProgressBreakdown($userId);
        $bySlug = [];
        foreach ($breakdown as $row) {
            $bySlug[$row['topic_slug']] = $row;
        }

        foreach ($topics as &$topic) {
            $stats = $bySlug[$topic['slug']] ?? null;
            $topic['user_progress'] = $stats ? [
                'completed_materials' => (int) $stats['completed_materials'],
                'in_progress_materials' => (int) $stats['in_progress_materials'],
                'completion_percentage' => (float) $stats['completion_percentage'],
            ] : null;
        }

        return $topics;
    }

    public function listMaterials(?string $topicSlug, ?string $type, ?string $search, ?int $userId = null): array
    {
        $items = $this->materials->findPublished($topicSlug, $type, $search);
        $progressMap = $userId !== null ? $this->progress->getUserMaterialProgressMap($userId) : [];

        return array_map(function (array $row) use ($progressMap): array {
            $id = (int) $row['id'];
            $prog = $progressMap[$id] ?? null;

            return [
                'id' => $id,
                'slug' => $row['slug'],
                'title' => $row['title'],
                'subtitle' => $row['subtitle'],
                'material_type' => $row['material_type'],
                'sort_order' => (int) $row['sort_order'],
                'summary' => $row['summary'],
                'cover_image_url' => $row['cover_image_url'],
                'video_url' => $row['video_url'],
                'estimated_read_minutes' => (int) $row['estimated_read_minutes'],
                'topic' => [
                    'id' => (int) $row['topic_id'],
                    'slug' => $row['topic_slug'],
                    'name' => $row['topic_name'],
                ],
                'celestial_summary' => $row['sector_name'] !== null ? [
                    'sector_name' => $row['sector_name'],
                    'planet_label' => $row['planet_label'],
                    'distance_label' => $row['distance_label'],
                    'distance_value' => $row['distance_value'],
                    'rotation_time' => $row['rotation_time'],
                    'revolution_time' => $row['revolution_time'],
                    'highlight_fact_label' => $row['highlight_fact_label'],
                    'highlight_fact_value' => $row['highlight_fact_value'],
                ] : null,
                'quiz' => $row['quiz_slug'] !== null ? [
                    'slug' => $row['quiz_slug'],
                    'title' => $row['quiz_title'],
                ] : null,
                'user_progress' => $prog ? [
                    'status' => $prog['status'],
                    'progress_percent' => (int) $prog['progress_percent'],
                    'video_watched' => (bool) $prog['video_watched'],
                    'quiz_passed' => (bool) $prog['quiz_passed'],
                    'best_quiz_score' => $prog['best_quiz_score'] !== null ? (float) $prog['best_quiz_score'] : null,
                ] : null,
            ];
        }, $items);
    }

    public function getMaterialDetail(string $slug, ?int $userId = null): array
    {
        $row = $this->materials->findPublishedBySlug($slug);
        if ($row === null) {
            throw new RuntimeException('Materi pembelajaran tidak ditemukan.', 404);
        }

        $materialId = (int) $row['id'];
        $userProgress = null;

        if ($userId !== null) {
            $existing = $this->progress->findByUserAndMaterial($userId, $materialId);
            if ($existing === null) {
                $existing = $this->progress->upsertProgress($userId, $materialId, [
                    'status' => 'in_progress',
                    'progress_percent' => 25,
                ]);
            } else {
                $existing = $this->progress->upsertProgress($userId, $materialId, []);
            }
            $userProgress = $this->formatProgressRow($existing);
        }

        return [
            'id' => $materialId,
            'slug' => $row['slug'],
            'title' => $row['title'],
            'subtitle' => $row['subtitle'],
            'material_type' => $row['material_type'],
            'sort_order' => (int) $row['sort_order'],
            'summary' => $row['summary'],
            'content' => $row['content'],
            'cover_image_url' => $row['cover_image_url'],
            'video_url' => $row['video_url'],
            'estimated_read_minutes' => (int) $row['estimated_read_minutes'],
            'topic' => [
                'id' => (int) $row['topic_id'],
                'slug' => $row['topic_slug'],
                'name' => $row['topic_name'],
            ],
            'celestial_profile' => $row['sector_name'] !== null ? [
                'sector_name' => $row['sector_name'],
                'planet_label' => $row['planet_label'],
                'distance_label' => $row['distance_label'],
                'distance_value' => $row['distance_value'],
                'rotation_time' => $row['rotation_time'],
                'revolution_time' => $row['revolution_time'],
                'temperature_info' => $row['temperature_info'],
                'atmosphere_info' => $row['atmosphere_info'],
                'geography_info' => $row['geography_info'],
                'water_info' => $row['water_info'],
                'highlight_fact_label' => $row['highlight_fact_label'],
                'highlight_fact_value' => $row['highlight_fact_value'],
            ] : null,
            'quiz' => $row['quiz_slug'] !== null ? [
                'id' => (int) $row['quiz_id'],
                'slug' => $row['quiz_slug'],
                'title' => $row['quiz_title'],
                'passing_score' => (float) $row['quiz_passing_score'],
                'time_limit_minutes' => $row['quiz_time_limit'] !== null ? (int) $row['quiz_time_limit'] : null,
            ] : null,
            'user_progress' => $userProgress,
            'updated_at' => $row['updated_at'],
        ];
    }

    public function updateMaterialProgress(string $slug, int $userId, array $input): array
    {
        $material = $this->materials->findPublishedBySlug($slug);
        if ($material === null) {
            throw new RuntimeException('Materi pembelajaran tidak ditemukan.', 404);
        }

        $payload = [];
        if (isset($input['status'])) {
            $payload['status'] = (string) $input['status'];
        }
        if (isset($input['progress_percent'])) {
            $payload['progress_percent'] = (int) $input['progress_percent'];
        }
        if (array_key_exists('video_watched', $input)) {
            $payload['video_watched'] = filter_var($input['video_watched'], FILTER_VALIDATE_BOOLEAN);
        }

        $row = $this->progress->upsertProgress($userId, (int) $material['id'], $payload);

        return [
            'material' => [
                'id' => (int) $material['id'],
                'slug' => $material['slug'],
                'title' => $material['title'],
            ],
            'progress' => $this->formatProgressRow($row),
        ];
    }

    public function getOverallProgress(int $userId): array
    {
        return [
            'summary' => $this->progress->getOverallSummary($userId),
            'by_topic' => $this->progress->getTopicProgressBreakdown($userId),
            'materials' => $this->progress->getDetailedMaterialsProgress($userId),
        ];
    }

    private function formatProgressRow(array $row): array
    {
        return [
            'status' => $row['status'],
            'progress_percent' => (int) $row['progress_percent'],
            'video_watched' => (bool) $row['video_watched'],
            'quiz_passed' => (bool) $row['quiz_passed'],
            'best_quiz_score' => $row['best_quiz_score'] !== null ? (float) $row['best_quiz_score'] : null,
            'last_accessed_at' => $row['last_accessed_at'],
            'completed_at' => $row['completed_at'],
        ];
    }
}
