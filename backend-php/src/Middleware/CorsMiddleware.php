<?php

declare(strict_types=1);

namespace App\Middleware;

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Cross-Origin Resource Sharing for the Angular UI.
 *
 * Allowed origins come from CORS_ALLOWED_ORIGINS (comma separated, "*" allows any).
 * Preflight (OPTIONS) requests are answered here with 204 and never reach a route.
 */
final class CorsMiddleware implements MiddlewareInterface
{
    /**
     * @param list<string> $allowedOrigins
     */
    public function __construct(
        private readonly array $allowedOrigins,
        private readonly ResponseFactoryInterface $responses,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $request->getMethod() === 'OPTIONS'
            ? $this->responses->createResponse(204)
            : $handler->handle($request);

        $response = $response->withAddedHeader('Vary', 'Origin');
        $origin = $request->getHeaderLine('Origin');
        if ($origin === '' || !$this->allows($origin)) {
            return $response;
        }

        return $response
            ->withHeader('Access-Control-Allow-Origin', $origin)
            ->withHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS')
            ->withHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization')
            ->withHeader('Access-Control-Max-Age', '600');
    }

    private function allows(string $origin): bool
    {
        return in_array('*', $this->allowedOrigins, true) || in_array($origin, $this->allowedOrigins, true);
    }
}
