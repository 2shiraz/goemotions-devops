<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Repositories\TokenRepository;
use App\Support\Json;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Requires "Authorization: Bearer <token>" and adds the user_id and token request attributes.
 */
final class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly TokenRepository $tokens,
        private readonly ResponseFactoryInterface $responses,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $token = self::bearerToken($request);
        $userId = $token === null ? null : $this->tokens->userIdFor($token);

        if ($token === null || $userId === null) {
            return Json::write($this->responses->createResponse(), ['error' => 'Authentication required'], 401)
                ->withHeader('WWW-Authenticate', 'Bearer');
        }

        return $handler->handle($request->withAttribute('user_id', $userId)->withAttribute('token', $token));
    }

    public static function bearerToken(ServerRequestInterface $request): ?string
    {
        $header = $request->getHeaderLine('Authorization');

        return preg_match('/^Bearer\s+([a-f0-9]{64})$/i', $header, $match) === 1 ? strtolower($match[1]) : null;
    }
}
