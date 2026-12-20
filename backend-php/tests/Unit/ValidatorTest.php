<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function testValidRegistrationHasNoErrors(): void
    {
        self::assertSame([], Validator::registration([
            'name' => 'Shiraz',
            'email' => 'user@example.com',
            'password' => 'longenough',
        ]));
    }

    public function testRegistrationReportsEveryInvalidField(): void
    {
        $errors = Validator::registration(['name' => '  ', 'email' => 'not-an-email', 'password' => 'short']);

        self::assertSame(['name', 'email', 'password'], array_keys($errors));
    }

    public function testLoginRequiresEmailAndPassword(): void
    {
        self::assertSame(['email', 'password'], array_keys(Validator::login([])));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, bool}>
     */
    public static function predictionInputs(): iterable
    {
        yield 'valid text' => [['text' => 'I love this'], true];
        yield 'max length text' => [['text' => str_repeat('a', Validator::MAX_TEXT_LENGTH)], true];
        yield 'missing text' => [[], false];
        yield 'empty text' => [['text' => '   '], false];
        yield 'non-string text' => [['text' => 42], false];
        yield 'too long text' => [['text' => str_repeat('a', Validator::MAX_TEXT_LENGTH + 1)], false];
        yield 'extra field' => [['text' => 'hi', 'admin' => true], false];
    }

    /**
     * @param array<string, mixed> $data
     */
    #[DataProvider('predictionInputs')]
    public function testPredictionInput(array $data, bool $valid): void
    {
        self::assertSame($valid, Validator::prediction($data) === []);
    }

    public function testMultibyteTextIsCountedInCharacters(): void
    {
        self::assertSame([], Validator::prediction(['text' => str_repeat('é', Validator::MAX_TEXT_LENGTH)]));
    }
}
