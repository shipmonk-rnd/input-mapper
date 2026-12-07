<?php declare(strict_types = 1);

namespace ShipMonk\InputMapperTests\Runtime\Exception;

use DateTimeImmutable;
use DateTimeZone;
use Exception;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;
use SensitiveParameterValue;
use ShipMonk\InputMapper\Runtime\Exception\MappingFailedException;
use ShipMonk\InputMapperTests\InputMapperTestCase;
use stdClass;
use function ini_set;
use function str_repeat;
use const INF;
use const NAN;

class MappingFailedExceptionTest extends InputMapperTestCase
{

    /**
     * @param list<string|int> $path
     */
    #[DataProvider('provideMessagesData')]
    public function testMessages(
        MappingFailedException $exception,
        string $expectedMessage,
        array $path,
    ): void
    {
        self::assertSame($expectedMessage, $exception->getMessage());
        self::assertSame($path, $exception->getPath());
    }

    /**
     * @return iterable<string, array{MappingFailedException, string, list<string|int>}>
     */
    public static function provideMessagesData(): iterable
    {
        yield 'null' => [
            MappingFailedException::incorrectValue(null, ['foo'], 'int'),
            'Failed to map data at path /foo: Expected int, got null',
            ['foo'],
        ];

        yield 'true' => [
            MappingFailedException::incorrectValue(true, ['foo'], 'int'),
            'Failed to map data at path /foo: Expected int, got true',
            ['foo'],
        ];

        yield '123' => [
            MappingFailedException::incorrectValue(123, ['foo'], 'string'),
            'Failed to map data at path /foo: Expected string, got 123',
            ['foo'],
        ];

        yield '1.23' => [
            MappingFailedException::incorrectValue(1.23, ['foo'], 'string'),
            'Failed to map data at path /foo: Expected string, got 1.23',
            ['foo'],
        ];

        yield '1.0' => [
            MappingFailedException::incorrectValue(1.0, ['foo'], 'string'),
            'Failed to map data at path /foo: Expected string, got 1.0',
            ['foo'],
        ];

        yield 'INF' => [
            MappingFailedException::incorrectValue(INF, ['foo'], 'string'),
            'Failed to map data at path /foo: Expected string, got INF',
            ['foo'],
        ];

        yield 'NAN' => [
            MappingFailedException::incorrectValue(NAN, ['foo'], 'string'),
            'Failed to map data at path /foo: Expected string, got NAN',
            ['foo'],
        ];

        yield 'short string' => [
            MappingFailedException::incorrectValue('short string', ['foo'], 'int'),
            'Failed to map data at path /foo: Expected int, got "short string"',
            ['foo'],
        ];

        yield 'long string' => [
            MappingFailedException::incorrectValue(str_repeat('a', 1_000), ['foo'], 'int'),
            'Failed to map data at path /foo: Expected int, got "aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa" (truncated)',
            ['foo'],
        ];

        yield 'string with slash' => [
            MappingFailedException::incorrectValue('foo/bar', ['foo'], 'int'),
            'Failed to map data at path /foo: Expected int, got "foo/bar"',
            ['foo'],
        ];

        yield 'string with control characters' => [
            MappingFailedException::incorrectValue("foo\x00bar", ['foo'], 'int'),
            'Failed to map data at path /foo: Expected int, got string',
            ['foo'],
        ];

        yield 'string with invalid UTF-8' => [
            MappingFailedException::incorrectValue("foo\x80bar", ['foo'], 'int'),
            'Failed to map data at path /foo: Expected int, got string',
            ['foo'],
        ];

        yield 'array' => [
            MappingFailedException::incorrectValue([], ['foo'], 'int'),
            'Failed to map data at path /foo: Expected int, got empty list',
            ['foo'],
        ];

        yield 'list' => [
            MappingFailedException::incorrectValue(['a', 'b', 'c'], ['foo'], 'int'),
            'Failed to map data at path /foo: Expected int, got list with 3 items',
            ['foo'],
        ];

        yield 'list with single item' => [
            MappingFailedException::incorrectValue(['a'], ['foo'], 'int'),
            'Failed to map data at path /foo: Expected int, got list with 1 item',
            ['foo'],
        ];

        yield 'non-list array' => [
            MappingFailedException::incorrectValue(['a' => 1, 'b' => 2], ['foo'], 'int'),
            'Failed to map data at path /foo: Expected int, got array with 2 items',
            ['foo'],
        ];

        yield 'date UTC' => [
            MappingFailedException::incorrectValue(new DateTimeImmutable('2023-05-25'), ['foo'], 'int'),
            'Failed to map data at path /foo: Expected int, got 2023-05-25 (UTC)',
            ['foo'],
        ];

        yield 'date Prague' => [
            MappingFailedException::incorrectValue(new DateTimeImmutable('2023-05-25', new DateTimeZone('Europe/Prague')), ['foo'], 'int'),
            'Failed to map data at path /foo: Expected int, got 2023-05-25 (Europe/Prague)',
            ['foo'],
        ];

        yield 'datetime UTC' => [
            MappingFailedException::incorrectValue(new DateTimeImmutable('2023-05-25T12:14:15'), ['foo'], 'int'),
            'Failed to map data at path /foo: Expected int, got 2023-05-25T12:14:15+00:00',
            ['foo'],
        ];

        yield 'datetime Prague' => [
            MappingFailedException::incorrectValue(new DateTimeImmutable('2023-05-25T12:14:15', new DateTimeZone('Europe/Prague')), ['foo'], 'int'),
            'Failed to map data at path /foo: Expected int, got 2023-05-25T12:14:15+02:00',
            ['foo'],
        ];

        yield 'object' => [
            MappingFailedException::incorrectValue(new stdClass(), ['foo'], 'int'),
            'Failed to map data at path /foo: Expected int, got stdClass',
            ['foo'],
        ];

        yield 'nested path' => [
            MappingFailedException::incorrectValue(null, ['foo', 'bar'], 'int'),
            'Failed to map data at path /foo/bar: Expected int, got null',
            ['foo', 'bar'],
        ];
    }

    public function testSensitiveScope(): void
    {
        $messages = MappingFailedException::sensitiveScope(static fn (): array => [
            MappingFailedException::incorrectType(123, ['password'], 'string')->getMessage(),
            MappingFailedException::incorrectValue(' ', ['password'], 'non-empty string')->getMessage(),
            MappingFailedException::duplicateValue('hunter2', ['codes', 1], 'unique items')->getMessage(),
            MappingFailedException::incorrectType(null, ['password'], 'string')->getMessage(),
            MappingFailedException::missingKey(['credentials'], 'password')->getMessage(),
            MappingFailedException::extraKeys(['credentials'], ['pasword'])->getMessage(),
        ]);

        self::assertSame([
            'Failed to map data at path /password: Expected string, got int (redacted)',
            'Failed to map data at path /password: Expected non-empty string, got string (redacted)',
            'Failed to map data at path /codes/1: Expected unique items, got string (redacted) multiple times',
            'Failed to map data at path /password: Expected string, got null',
            'Failed to map data at path /credentials: Missing required key "password"',
            'Failed to map data at path /credentials: Unrecognized key "pasword"',
        ], $messages);

        self::assertSame(
            'Failed to map data at path /password: Expected string, got 123',
            MappingFailedException::incorrectType(123, ['password'], 'string')->getMessage(),
        );
    }

    public function testNestedSensitiveScope(): void
    {
        $message = MappingFailedException::sensitiveScope(static function (): string {
            MappingFailedException::sensitiveScope(static fn () => null);
            return MappingFailedException::incorrectType(123, ['password'], 'string')->getMessage();
        });

        self::assertSame('Failed to map data at path /password: Expected string, got int (redacted)', $message, 'The outer scope must stay active after the nested scope ends');
    }

    public function testSensitiveScopeEndsWhenCallbackThrows(): void
    {
        self::assertException(
            MappingFailedException::class,
            'Failed to map data at path /password: Expected string, got int (redacted)',
            static fn () => MappingFailedException::sensitiveScope(static function (): never {
                throw MappingFailedException::incorrectType(123, ['password'], 'string');
            }),
        );

        self::assertSame(
            'Failed to map data at path /password: Expected string, got 123',
            MappingFailedException::incorrectType(123, ['password'], 'string')->getMessage(),
        );
    }

    public function testSensitiveScopeDropsPreviousException(): void
    {
        $previous = new Exception('Failed to parse time string (hunter2)');
        $notSensitive = MappingFailedException::incorrectValue(' ', ['date'], 'date', $previous);
        $sensitive = MappingFailedException::sensitiveScope(static fn () => MappingFailedException::incorrectValue(' ', ['date'], 'date', $previous));

        self::assertSame($previous, $notSensitive->getPrevious());
        self::assertStringContainsString('hunter2', (string) $notSensitive);

        self::assertNull($sensitive->getPrevious());
        self::assertStringNotContainsString('hunter2', (string) $sensitive);
    }

    #[RequiresPhp('>= 8.2')]
    public function testValueIsHiddenInStackTrace(): void
    {
        $previousIgnoreArgs = ini_set('zend.exception_ignore_args', '0');

        try {
            $exception = MappingFailedException::incorrectType('hunter2', ['password'], 'int');
        } finally {
            ini_set('zend.exception_ignore_args', (string) $previousIgnoreArgs);
        }

        self::assertSame('incorrectType', $exception->getTrace()[0]['function']);
        self::assertInstanceOf(SensitiveParameterValue::class, $exception->getTrace()[0]['args'][0] ?? null);
    }

}
