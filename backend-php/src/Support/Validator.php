<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Input validation rules. Each method returns field => message for every invalid field.
 */
final class Validator
{
    public const MAX_TEXT_LENGTH = 5000;

    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    public static function registration(array $data): array
    {
        $errors = [];

        $name = $data['name'] ?? null;
        if (!is_string($name) || trim($name) === '' || mb_strlen(trim($name)) > 100) {
            $errors['name'] = 'Name is required (at most 100 characters).';
        }

        $email = $data['email'] ?? null;
        if (!is_string($email) || strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'A valid email address is required.';
        }

        $password = $data['password'] ?? null;
        if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72) {
            $errors['password'] = 'Password must be 8 to 72 characters.';
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    public static function login(array $data): array
    {
        $errors = [];
        if (!is_string($data['email'] ?? null) || $data['email'] === '') {
            $errors['email'] = 'Email is required.';
        }
        if (!is_string($data['password'] ?? null) || $data['password'] === '') {
            $errors['password'] = 'Password is required.';
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    public static function prediction(array $data): array
    {
        $extra = array_diff(array_keys($data), ['text']);
        if ($extra !== []) {
            return ['text' => 'Only the "text" field is allowed.'];
        }

        $text = $data['text'] ?? null;
        if (!is_string($text) || trim($text) === '') {
            return ['text' => 'Text must be a non-empty string.'];
        }
        if (mb_strlen($text) > self::MAX_TEXT_LENGTH) {
            return ['text' => 'Text must be at most ' . self::MAX_TEXT_LENGTH . ' characters.'];
        }

        return [];
    }
}
