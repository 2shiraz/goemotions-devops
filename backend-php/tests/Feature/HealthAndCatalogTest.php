<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\ApiTestCase;

final class HealthAndCatalogTest extends ApiTestCase
{
    public function testHealthReportsDatabaseAndMlService(): void
    {
        $response = $this->request('GET', '/api/health');
        $data = $this->json($response);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('ok', $data['status']);
        self::assertSame('backend-php', $data['service']);
        self::assertSame('ok', $data['ml_service']);
    }

    public function testHealthShowsMlServiceOutage(): void
    {
        $this->ml->available = false;

        self::assertSame('unavailable', $this->json($this->request('GET', '/api/health'))['ml_service']);
    }

    public function testCatalogListsFourClasses(): void
    {
        $data = $this->json($this->request('GET', '/api/catalog/classes'));

        self::assertSame(4, $data['count']);
        self::assertIsArray($data['classes']);
        self::assertSame(['Positive', 'Negative', 'Ambiguous', 'Neutral'], array_column($data['classes'], 'name'));
    }

    public function testCatalogClassDetail(): void
    {
        $response = $this->request('GET', '/api/catalog/classes/ambiguous');
        $class = $this->json($response)['class'];

        self::assertSame(200, $response->getStatusCode());
        self::assertIsArray($class);
        self::assertSame('Ambiguous', $class['name']);
        self::assertContains('curiosity', $class['emotions']);
    }

    public function testUnknownCatalogClassIs404(): void
    {
        self::assertSame(404, $this->request('GET', '/api/catalog/classes/angry')->getStatusCode());
    }

    public function testUnknownRouteReturnsJson404(): void
    {
        $response = $this->request('GET', '/api/does-not-exist');

        self::assertSame(404, $response->getStatusCode());
        self::assertStringContainsString('application/json', $response->getHeaderLine('Content-Type'));
    }
}
