<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Support\ApiTestCase;

final class AuthTest extends ApiTestCase
{
    public function testRegisterReturnsUserAndToken(): void
    {
        $response = $this->request('POST', '/api/auth/register', [
            'name' => 'Shiraz',
            'email' => 'Shiraz@Example.com',
            'password' => 'secret123',
        ]);
        $data = $this->json($response);

        self::assertSame(201, $response->getStatusCode());
        self::assertIsArray($data['user']);
        self::assertSame('shiraz@example.com', $data['user']['email']);
        self::assertArrayNotHasKey('password_hash', $data['user']);
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $data['token']);
    }

    public function testDuplicateEmailIsRejected(): void
    {
        $this->registerUser('dup@example.com');
        $response = $this->request('POST', '/api/auth/register', [
            'name' => 'Again',
            'email' => 'DUP@example.com',
            'password' => 'secret123',
        ]);

        self::assertSame(409, $response->getStatusCode());
    }

    public function testInvalidRegistrationReturnsFieldErrors(): void
    {
        $response = $this->request('POST', '/api/auth/register', ['email' => 'bad']);
        $data = $this->json($response);

        self::assertSame(422, $response->getStatusCode());
        self::assertIsArray($data['fields']);
        self::assertArrayHasKey('email', $data['fields']);
    }

    public function testMalformedJsonIsRejected(): void
    {
        self::assertSame(400, $this->request('POST', '/api/auth/register', '{not json')->getStatusCode());
    }

    public function testLoginWithCorrectPassword(): void
    {
        $this->registerUser('login@example.com', 'secret123');
        $response = $this->request('POST', '/api/auth/login', ['email' => 'login@example.com', 'password' => 'secret123']);

        self::assertSame(200, $response->getStatusCode());
        self::assertIsString($this->json($response)['token']);
    }

    public function testLoginWithWrongPasswordFails(): void
    {
        $this->registerUser('login@example.com', 'secret123');
        $response = $this->request('POST', '/api/auth/login', ['email' => 'login@example.com', 'password' => 'wrong-pass']);

        self::assertSame(401, $response->getStatusCode());
    }

    public function testMeRequiresToken(): void
    {
        self::assertSame(401, $this->request('GET', '/api/auth/me')->getStatusCode());
        self::assertSame(401, $this->request('GET', '/api/auth/me', null, str_repeat('a', 64))->getStatusCode());
    }

    public function testMeReturnsCurrentUser(): void
    {
        $token = $this->registerUser('me@example.com');
        $data = $this->json($this->request('GET', '/api/auth/me', null, $token));

        self::assertIsArray($data['user']);
        self::assertSame('me@example.com', $data['user']['email']);
    }

    public function testLogoutRevokesToken(): void
    {
        $token = $this->registerUser();

        self::assertSame(204, $this->request('POST', '/api/auth/logout', null, $token)->getStatusCode());
        self::assertSame(401, $this->request('GET', '/api/auth/me', null, $token)->getStatusCode());
    }
}
