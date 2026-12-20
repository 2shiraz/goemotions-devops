<?php

declare(strict_types=1);

namespace Tests\Support;

use App\AppBuilder;
use App\Config;
use App\Database;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Slim\App;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Factory\StreamFactory;

/**
 * Boots the real Slim app on an in-memory SQLite database with a fake ML client.
 */
abstract class ApiTestCase extends TestCase
{
    /** @var App<\Psr\Container\ContainerInterface|null> */
    protected App $app;

    protected FakeMlClient $ml;

    protected function setUp(): void
    {
        $config = new Config(
            dbPath: ':memory:',
            mlServiceUrl: 'http://ml.invalid',
            corsOrigins: ['http://localhost:4200'],
            tokenTtlSeconds: 3600,
            appVersion: 'test',
            debug: false,
        );
        $this->ml = new FakeMlClient();
        $this->app = AppBuilder::create($config, Database::connect(':memory:'), $this->ml);
    }

    /**
     * @param array<mixed>|string|null $body array is sent as JSON, string is sent raw
     * @param array<string, string> $headers
     */
    protected function request(
        string $method,
        string $path,
        array|string|null $body = null,
        ?string $token = null,
        array $headers = [],
    ): ResponseInterface {
        $request = (new ServerRequestFactory())->createServerRequest($method, $path);
        if ($body !== null) {
            $raw = is_string($body) ? $body : json_encode($body, JSON_THROW_ON_ERROR);
            $request = $request
                ->withHeader('Content-Type', 'application/json')
                ->withBody((new StreamFactory())->createStream($raw));
        }
        if ($token !== null) {
            $request = $request->withHeader('Authorization', 'Bearer ' . $token);
        }
        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        return $this->app->handle($request);
    }

    /**
     * @return array<mixed>
     */
    protected function json(ResponseInterface $response): array
    {
        $data = json_decode((string) $response->getBody(), true);
        self::assertIsArray($data, 'Response body is not a JSON object');

        return $data;
    }

    /**
     * Registers a user and returns its bearer token.
     */
    protected function registerUser(string $email = 'ali@example.com', string $password = 'secret123'): string
    {
        $response = $this->request('POST', '/api/auth/register', [
            'name' => 'Test User',
            'email' => $email,
            'password' => $password,
        ]);
        self::assertSame(201, $response->getStatusCode());
        $token = $this->json($response)['token'];
        self::assertIsString($token);

        return $token;
    }
}
