<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * Opaque bearer tokens (sessions). Only a SHA-256 hash of each token is stored.
 */
final class TokenRepository
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly int $ttlSeconds,
    ) {
    }

    public function issue(int $userId): string
    {
        $this->pdo->prepare('DELETE FROM tokens WHERE expires_at <= ?')->execute([time()]);

        $token = bin2hex(random_bytes(32));
        $this->pdo
            ->prepare('INSERT INTO tokens (token_hash, user_id, expires_at, created_at) VALUES (?, ?, ?, ?)')
            ->execute([hash('sha256', $token), $userId, time() + $this->ttlSeconds, gmdate('c')]);

        return $token;
    }

    public function userIdFor(string $token): ?int
    {
        $stmt = $this->pdo->prepare('SELECT user_id FROM tokens WHERE token_hash = ? AND expires_at > ?');
        $stmt->execute([hash('sha256', $token), time()]);
        $userId = $stmt->fetchColumn();

        return $userId === false ? null : (int) $userId;
    }

    public function revoke(string $token): void
    {
        $this->pdo->prepare('DELETE FROM tokens WHERE token_hash = ?')->execute([hash('sha256', $token)]);
    }
}
