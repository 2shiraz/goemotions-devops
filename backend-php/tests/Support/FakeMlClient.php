<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Ml\MlClientInterface;
use App\Ml\MlServiceException;

/**
 * Stands in for the Python ML service so PHP tests run without it.
 */
final class FakeMlClient implements MlClientInterface
{
    public bool $available = true;

    /** @var list<string> */
    public array $received = [];

    public function predict(string $text): array
    {
        if (!$this->available) {
            throw new MlServiceException('down');
        }
        $this->received[] = $text;
        $positive = str_contains(strtolower($text), 'happy');

        return [
            'prediction' => $positive ? 'Positive' : 'Negative',
            'scores' => ['Ambiguous' => -1.0, 'Negative' => $positive ? -0.5 : 1.2, 'Neutral' => -0.9, 'Positive' => $positive ? 1.1 : -1.1],
            'model' => 'Linear SVM',
        ];
    }

    public function isHealthy(): bool
    {
        return $this->available;
    }
}
