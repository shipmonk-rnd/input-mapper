<?php declare(strict_types = 1);

namespace ShipMonk\InputMapper\Runtime\Exception;

use DateTimeInterface;
use LogicException;
use SensitiveParameter;
use Throwable;
use function array_is_list;
use function array_map;
use function array_slice;
use function count;
use function extension_loaded;
use function get_debug_type;
use function implode;
use function is_array;
use function is_bool;
use function is_finite;
use function is_float;
use function is_int;
use function is_nan;
use function is_string;
use function json_encode;
use function mb_strlen;
use function mb_substr;
use function preg_match;
use function strlen;
use function substr;
use const JSON_PRESERVE_ZERO_FRACTION;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;

class MappingFailedException extends RuntimeException
{

    private const JSON_ENCODE_OPTIONS = JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;
    private const MAX_STRING_LENGTH = 40;

    /**
     * Global counter of the active sensitive scopes, see enterSensitiveScope().
     * When a fiber suspends inside a sensitive scope, the errors of other fibers are redacted too.
     * Thus the counter can redact too much, but never too little.
     */
    private static int $sensitiveScopeDepth = 0;

    /**
     * @param list<string|int> $path
     */
    private function __construct(
        private readonly array $path,
        string $reason,
        ?Throwable $previous = null,
    )
    {
        if (self::$sensitiveScopeDepth > 0) {
            $previous = null; // the message of the previous exception can contain the sensitive value (e.g. a parser error)
        }

        $jsonPointer = self::toJsonPointer($path);
        parent::__construct("Failed to map data at path {$jsonPointer}: {$reason}", $previous);
    }

    /**
     * @return list<string|int>
     */
    public function getPath(): array
    {
        return $this->path;
    }

    /**
     * Starts a part of the mapping where the input is sensitive (e.g. a password).
     * Until the matching leaveSensitiveScope() call, the exceptions describe only the type of the value, never the value itself,
     * and they do not keep the previous exception.
     * This is a counter, so the scopes can be nested.
     *
     * Generated mappers call this method, you do not need to call it.
     */
    public static function enterSensitiveScope(): void
    {
        self::$sensitiveScopeDepth++;
    }

    /**
     * Ends the part of the mapping started by enterSensitiveScope().
     *
     * Generated mappers call this method, you do not need to call it.
     */
    public static function leaveSensitiveScope(): void
    {
        if (self::$sensitiveScopeDepth === 0) {
            throw new LogicException('Cannot leave the sensitive scope, because no sensitive scope is active.');
        }

        self::$sensitiveScopeDepth--;
    }

    /**
     * @param list<string|int> $path
     */
    public static function incorrectType(
        #[SensitiveParameter]
        mixed $data,
        array $path,
        string $expectedType,
        ?Throwable $previous = null,
    ): self
    {
        $describedValue = self::describeDataValue($data);
        $reason = "Expected {$expectedType}, got {$describedValue}";
        return new self($path, $reason, $previous);
    }

    /**
     * @param list<string|int> $path
     */
    public static function incorrectValue(
        #[SensitiveParameter]
        mixed $data,
        array $path,
        string $expectedValueDescription,
        ?Throwable $previous = null,
    ): self
    {
        $describedValue = self::describeDataValue($data);
        $reason = "Expected {$expectedValueDescription}, got {$describedValue}";
        return new self($path, $reason, $previous);
    }

    /**
     * @param list<string|int> $path
     */
    public static function duplicateValue(
        #[SensitiveParameter]
        mixed $data,
        array $path,
        string $expectedValueDescription,
        ?Throwable $previous = null,
    ): self
    {
        $describedValue = self::describeDataValue($data);
        $reason = "Expected {$expectedValueDescription}, got {$describedValue} multiple times";
        return new self($path, $reason, $previous);
    }

    /**
     * @param list<string|int> $path
     */
    public static function missingKey(
        array $path,
        string $missingKey,
        ?Throwable $previous = null,
    ): self
    {
        $missingKeyDescription = self::describeValue($missingKey);
        $reason = "Missing required key {$missingKeyDescription}";
        return new self($path, $reason, $previous);
    }

    /**
     * @param list<string|int> $path
     * @param non-empty-list<string|int> $extraKeys
     */
    public static function extraKeys(
        array $path,
        array $extraKeys,
        ?Throwable $previous = null,
    ): self
    {
        $keyLabel = count($extraKeys) > 1 ? 'keys' : 'key';
        $reason = "Unrecognized {$keyLabel} " . self::humanImplode(array_map(self::describeValue(...), $extraKeys));
        return new self($path, $reason, $previous);
    }

    /**
     * @param non-empty-list<string> $items
     */
    private static function humanImplode(array $items): string
    {
        return count($items) > 1
            ? implode(', ', array_slice($items, 0, -1)) . ' and ' . $items[count($items) - 1]
            : $items[0];
    }

    /**
     * @param list<string|int> $path
     */
    private static function toJsonPointer(array $path): string
    {
        return '/' . implode('/', $path);
    }

    private static function describeDataValue(mixed $value): string
    {
        if (self::$sensitiveScopeDepth > 0 && $value !== null) {
            return get_debug_type($value) . ' (redacted)';
        }

        return self::describeValue($value);
    }

    private static function describeValue(mixed $value): string
    {
        if ($value === null || is_bool($value) || is_int($value)) {
            return json_encode($value, self::JSON_ENCODE_OPTIONS);
        }

        if (is_float($value)) {
            if (is_finite($value)) {
                return json_encode($value, self::JSON_ENCODE_OPTIONS);
            }

            if (is_nan($value)) {
                return 'NAN';
            }

            return $value > 0 ? 'INF' : '-INF';
        }

        if (is_string($value)) {
            $printable = false;
            $truncated = false;

            if (extension_loaded('mbstring')) {
                if (preg_match('#^[^\p{C}]*+$#u', $value) === 1) {
                    $printable = true;
                    $truncated = mb_strlen($value, 'UTF-8') > self::MAX_STRING_LENGTH;
                    $value = $truncated ? mb_substr($value, 0, self::MAX_STRING_LENGTH, 'UTF-8') : $value;
                }
            } else {
                if (preg_match('#^[\x20-\x7F]*+$#', $value) === 1) {
                    $printable = true;
                    $truncated = strlen($value) > self::MAX_STRING_LENGTH;
                    $value = $truncated ? substr($value, 0, self::MAX_STRING_LENGTH) : $value;
                }
            }

            if ($printable) {
                return json_encode($value, self::JSON_ENCODE_OPTIONS) . ($truncated ? ' (truncated)' : '');
            }
        }

        if (is_array($value)) {
            $count = count($value);

            if ($count === 0) {
                return 'empty list';
            }

            $kind = array_is_list($value) ? 'list' : 'array';
            $unit = $count === 1 ? 'item' : 'items';
            return "{$kind} with {$count} {$unit}";
        }

        if ($value instanceof DateTimeInterface) {
            if ($value->format('H:i:s') === '00:00:00') {
                return $value->format('Y-m-d (e)');
            }

            return $value->format(DateTimeInterface::RFC3339);
        }

        return get_debug_type($value);
    }

}
