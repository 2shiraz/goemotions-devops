<?php

declare(strict_types=1);

namespace App\Support;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class Json
{
    /**
     * @param array<mixed> $data
     */
    public static function write(ResponseInterface $response, array $data, int $status = 200): ResponseInterface
    {
        $response->getBody()->write(
            json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
        );

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($status);
    }

    /**
     * Returns the decoded JSON object body, or null if the body is not a JSON object.
     *
     * @return array<string, mixed>|null
     */
    public static function body(ServerRequestInterface $request): ?array
    {
        $body = $request->getParsedBody();
        if (!is_array($body) || ($body !== [] && array_is_list($body))) {
            return null;
        }

        $result = [];
        foreach ($body as $key => $value) {
            $result[(string) $key] = $value;
        }

        return $result;
    }
}
