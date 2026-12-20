<?php

declare(strict_types=1);

namespace App;

/**
 * Runtime configuration, read from environment variables (see .env.example).
 */
final class Config
{
    /**
     * @param list<string> $corsOrigins
     */
    public function __construct(
        public readonly string $dbPath,
        public readonly string $mlServiceUrl,
        public readonly array $corsOrigins,
        public readonly int $tokenTtlSeconds,
        public readonly string $appVersion,
        public readonly bool $debug,
    ) {
    }

    public static function fromEnv(): self
    {
        $origins = array_map('trim', explode(',', self::env('CORS_ALLOWED_ORIGINS', 'http://localhost:4200')));

        return new self(
            dbPath: self::env('DB_PATH', dirname(__DIR__) . '/var/app.sqlite'),
            mlServiceUrl: self::env('ML_SERVICE_URL', 'http://127.0.0.1:5000'),
            corsOrigins: array_values(array_filter($origins, static fn (string $o): bool => $o !== '')),
            tokenTtlSeconds: max(60, (int) self::env('TOKEN_TTL_SECONDS', '86400')),
            appVersion: self::env('APP_VERSION', 'dev'),
            debug: self::env('APP_DEBUG', 'false') === 'true',
        );
    }

    private static function env(string $key, string $default): string
    {
        $value = getenv($key);

        return ($value === false || $value === '') ? $default : $value;
    }
}
