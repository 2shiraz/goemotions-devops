<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Support\Json;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Catalog of the sentiment classes the model predicts, with their GoEmotions emotions
 * and their share of the processed dataset (dataset/processed/stats.json).
 */
final class CatalogController
{
    /** @var list<array{name: string, description: string, emotions: list<string>, dataset_rows: int}> */
    public const CLASSES = [
        [
            'name' => 'Positive',
            'description' => 'Comments expressing a positive emotion.',
            'emotions' => ['admiration', 'amusement', 'approval', 'caring', 'desire', 'excitement',
                'gratitude', 'joy', 'love', 'optimism', 'pride', 'relief'],
            'dataset_rows' => 72796,
        ],
        [
            'name' => 'Negative',
            'description' => 'Comments expressing a negative emotion.',
            'emotions' => ['anger', 'annoyance', 'disappointment', 'disapproval', 'disgust', 'embarrassment',
                'fear', 'grief', 'nervousness', 'remorse', 'sadness'],
            'dataset_rows' => 46877,
        ],
        [
            'name' => 'Ambiguous',
            'description' => 'Comments whose emotion could be read either way.',
            'emotions' => ['confusion', 'curiosity', 'realization', 'surprise'],
            'dataset_rows' => 20957,
        ],
        [
            'name' => 'Neutral',
            'description' => 'Comments with no clear emotion.',
            'emotions' => ['neutral'],
            'dataset_rows' => 55298,
        ],
    ];

    public function list(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return Json::write($response, ['classes' => self::CLASSES, 'count' => count(self::CLASSES)]);
    }

    /**
     * @param array<string, string> $args
     */
    public function show(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        foreach (self::CLASSES as $class) {
            if (strcasecmp($class['name'], $args['name']) === 0) {
                return Json::write($response, ['class' => $class]);
            }
        }

        return Json::write($response, ['error' => 'Class not found'], 404);
    }
}
