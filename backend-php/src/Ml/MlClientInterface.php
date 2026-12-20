<?php

declare(strict_types=1);

namespace App\Ml;

/**
 * Client for the internal Python ML inference service.
 */
interface MlClientInterface
{
    /**
     * @return array{prediction: string, scores: array<string, float>, model: string|null}
     *
     * @throws MlServiceException when the service is unreachable or returns an error
     */
    public function predict(string $text): array;

    public function isHealthy(): bool;
}
