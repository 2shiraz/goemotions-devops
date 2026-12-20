<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * Stored prediction results (the application's records).
 *
 * @phpstan-type PredictionRecord array{
 *     id: int,
 *     text: string,
 *     prediction: string,
 *     scores: array<string, float>,
 *     model: string|null,
 *     created_at: string
 * }
 */
final class PredictionRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param array<string, float> $scores
     * @return PredictionRecord
     */
    public function create(int $userId, string $text, string $prediction, array $scores, ?string $model): array
    {
        $now = gmdate('c');
        $this->pdo
            ->prepare(
                'INSERT INTO predictions (user_id, text, prediction, scores, model, created_at)
                 VALUES (?, ?, ?, ?, ?, ?)'
            )
            ->execute([$userId, $text, $prediction, json_encode($scores, JSON_THROW_ON_ERROR), $model, $now]);

        return [
            'id' => (int) $this->pdo->lastInsertId(),
            'text' => $text,
            'prediction' => $prediction,
            'scores' => $scores,
            'model' => $model,
            'created_at' => $now,
        ];
    }

    /**
     * Newest first.
     *
     * @return list<PredictionRecord>
     */
    public function listForUser(int $userId, int $limit = 50): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM predictions WHERE user_id = ? ORDER BY id DESC LIMIT ?');
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();

        $records = [];
        foreach ($stmt->fetchAll() as $row) {
            if (is_array($row)) {
                $records[] = self::hydrate($row);
            }
        }

        return $records;
    }

    /**
     * @return PredictionRecord|null
     */
    public function findForUser(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM predictions WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        $row = $stmt->fetch();

        return is_array($row) ? self::hydrate($row) : null;
    }

    /**
     * @param array<mixed> $row
     * @return PredictionRecord
     */
    private static function hydrate(array $row): array
    {
        $scores = [];
        $decoded = json_decode((string) $row['scores'], true);
        if (is_array($decoded)) {
            foreach ($decoded as $label => $score) {
                $scores[(string) $label] = is_numeric($score) ? (float) $score : 0.0;
            }
        }

        return [
            'id' => (int) $row['id'],
            'text' => (string) $row['text'],
            'prediction' => (string) $row['prediction'],
            'scores' => $scores,
            'model' => $row['model'] === null ? null : (string) $row['model'],
            'created_at' => (string) $row['created_at'],
        ];
    }
}
