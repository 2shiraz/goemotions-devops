<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\TokenRepository;
use App\Repositories\UserRepository;
use App\Support\Json;
use App\Support\Validator;
use PDOException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class AuthController
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly TokenRepository $tokens,
    ) {
    }

    public function register(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $data = Json::body($request);
        if ($data === null) {
            return Json::write($response, ['error' => 'Expected a JSON object'], 400);
        }
        $errors = Validator::registration($data);
        if ($errors !== []) {
            return Json::write($response, ['error' => 'Validation failed', 'fields' => $errors], 422);
        }

        /** @var array{name: string, email: string, password: string} $data */
        if ($this->users->emailExists($data['email'])) {
            return Json::write($response, ['error' => 'Email is already registered'], 409);
        }
        try {
            $user = $this->users->create($data['name'], $data['email'], $data['password']);
        } catch (PDOException) {
            return Json::write($response, ['error' => 'Email is already registered'], 409);
        }

        return Json::write($response, ['user' => $user, 'token' => $this->tokens->issue($user['id'])], 201);
    }

    public function login(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $data = Json::body($request);
        if ($data === null) {
            return Json::write($response, ['error' => 'Expected a JSON object'], 400);
        }
        $errors = Validator::login($data);
        if ($errors !== []) {
            return Json::write($response, ['error' => 'Validation failed', 'fields' => $errors], 422);
        }

        /** @var array{email: string, password: string} $data */
        $user = $this->users->findByEmail($data['email']);
        if ($user === null || !password_verify($data['password'], $user['password_hash'])) {
            return Json::write($response, ['error' => 'Invalid email or password'], 401);
        }

        return Json::write($response, [
            'user' => UserRepository::toPublic($user),
            'token' => $this->tokens->issue($user['id']),
        ]);
    }

    public function logout(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $token = $request->getAttribute('token');
        if (is_string($token)) {
            $this->tokens->revoke($token);
        }

        return $response->withStatus(204);
    }

    public function me(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $user = $this->users->findById(self::userId($request));
        if ($user === null) {
            return Json::write($response, ['error' => 'User not found'], 404);
        }

        return Json::write($response, ['user' => $user]);
    }

    public static function userId(ServerRequestInterface $request): int
    {
        $userId = $request->getAttribute('user_id');

        return is_int($userId) ? $userId : 0;
    }
}
