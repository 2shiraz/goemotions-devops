<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Ml\MlClientInterface;
use App\Support\Json;
use PDO;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

final class HealthController
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly MlClientInterface $ml,
        private readonly string $version,
    ) {
    }

    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        try {
            $this->pdo->query('SELECT 1');
            $database = 'ok';
        } catch (Throwable) {
            $database = 'unavailable';
        }

        return Json::write($response, [
            'status' => $database === 'ok' ? 'ok' : 'degraded',
            'service' => 'backend-php',
            'version' => $this->version,
            'php' => PHP_VERSION,
            'database' => $database,
            'ml_service' => $this->ml->isHealthy() ? 'ok' : 'unavailable',
        ], $database === 'ok' ? 200 : 503);
    }
}
