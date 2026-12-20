<?php

declare(strict_types=1);

namespace App\Ml;

/**
 * Calls the Flask ml-service over the Docker network with cURL.
 */
final class HttpMlClient implements MlClientInterface
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly int $timeoutSeconds = 10,
    ) {
    }

    public function predict(string $text): array
    {
        $data = $this->request('POST', '/predict', ['text' => $text]);

        if (!is_string($data['prediction'] ?? null)) {
            throw new MlServiceException('Unexpected response from the ML service');
        }

        $scores = [];
        if (is_array($data['scores'] ?? null)) {
            foreach ($data['scores'] as $label => $score) {
                if (is_numeric($score)) {
                    $scores[(string) $label] = (float) $score;
                }
            }
        }

        return [
            'prediction' => $data['prediction'],
            'scores' => $scores,
            'model' => is_string($data['model'] ?? null) ? $data['model'] : null,
        ];
    }

    public function isHealthy(): bool
    {
        try {
            return ($this->request('GET', '/health')['status'] ?? null) === 'ok';
        } catch (MlServiceException) {
            return false;
        }
    }

    /**
     * @param 'GET'|'POST' $method
     * @param array<string, mixed>|null $payload
     * @return array<mixed>
     */
    private function request(string $method, string $path, ?array $payload = null): array
    {
        $handle = curl_init(rtrim($this->baseUrl, '/') . $path);
        if ($handle === false) {
            throw new MlServiceException('Could not initialise the HTTP client');
        }

        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/json'],
        ]);
        if ($payload !== null) {
            curl_setopt($handle, CURLOPT_POSTFIELDS, json_encode($payload, JSON_THROW_ON_ERROR));
        }

        $raw = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $error = curl_error($handle);

        if (!is_string($raw)) {
            throw new MlServiceException('ML service unreachable: ' . $error);
        }
        if ($status >= 400) {
            throw new MlServiceException('ML service returned HTTP ' . $status);
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            throw new MlServiceException('ML service returned invalid JSON');
        }

        return $data;
    }
}
