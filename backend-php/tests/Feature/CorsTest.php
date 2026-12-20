<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\ApiTestCase;

final class CorsTest extends ApiTestCase
{
    public function testPreflightFromAllowedOrigin(): void
    {
        $response = $this->request('OPTIONS', '/api/predictions', null, null, [
            'Origin' => 'http://localhost:4200',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'authorization, content-type',
        ]);

        self::assertSame(204, $response->getStatusCode());
        self::assertSame('http://localhost:4200', $response->getHeaderLine('Access-Control-Allow-Origin'));
        self::assertStringContainsString('Authorization', $response->getHeaderLine('Access-Control-Allow-Headers'));
        self::assertStringContainsString('POST', $response->getHeaderLine('Access-Control-Allow-Methods'));
    }

    public function testSimpleRequestFromAllowedOriginGetsHeader(): void
    {
        $response = $this->request('GET', '/api/health', null, null, ['Origin' => 'http://localhost:4200']);

        self::assertSame('http://localhost:4200', $response->getHeaderLine('Access-Control-Allow-Origin'));
    }

    public function testErrorResponsesStillCarryCorsHeaders(): void
    {
        $response = $this->request('GET', '/api/predictions', null, null, ['Origin' => 'http://localhost:4200']);

        self::assertSame(401, $response->getStatusCode());
        self::assertSame('http://localhost:4200', $response->getHeaderLine('Access-Control-Allow-Origin'));
    }

    public function testDisallowedOriginGetsNoCorsHeader(): void
    {
        $response = $this->request('GET', '/api/health', null, null, ['Origin' => 'https://evil.example']);

        self::assertFalse($response->hasHeader('Access-Control-Allow-Origin'));
    }
}
