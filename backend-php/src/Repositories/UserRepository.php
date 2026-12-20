<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * @phpstan-type PublicUser array{id: int, name: string, email: string, created_at: string}
 * @phpstan-type StoredUser array{id: int, name: string, email: string, created_at: string, password_hash: string}
 */
final class UserRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return PublicUser
     */
    public function create(string $name, string $email, string $password): array
    {
        $now = gmdate('c');
        $email = self::normaliseEmail($email);
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (name, email, password_hash, created_at) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([trim($name), $email, password_hash($password, PASSWORD_DEFAULT), $now]);

        return [
            'id' => (int) $this->pdo->lastInsertId(),
            'name' => trim($name),
            'email' => $email,
            'created_at' => $now,
        ];
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM users WHERE email = ?');
        $stmt->execute([self::normaliseEmail($email)]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * @return StoredUser|null
     */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([self::normaliseEmail($email)]);
        $row = $stmt->fetch();

        return is_array($row) ? self::hydrate($row) : null;
    }

    /**
     * @return PublicUser|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return is_array($row) ? self::toPublic(self::hydrate($row)) : null;
    }

    /**
     * @param StoredUser $user
     * @return PublicUser
     */
    public static function toPublic(array $user): array
    {
        unset($user['password_hash']);

        return $user;
    }

    private static function normaliseEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    /**
     * @param array<mixed> $row
     * @return StoredUser
     */
    private static function hydrate(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'email' => (string) $row['email'],
            'created_at' => (string) $row['created_at'],
            'password_hash' => (string) $row['password_hash'],
        ];
    }
}
