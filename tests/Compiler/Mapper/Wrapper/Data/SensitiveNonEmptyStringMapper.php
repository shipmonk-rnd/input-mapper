<?php declare (strict_types=1);

namespace ShipMonk\InputMapperTests\Compiler\Mapper\Wrapper\Data;

use SensitiveParameter;
use ShipMonk\InputMapper\Compiler\Mapper\Input\SensitiveInputMapperCompiler;
use ShipMonk\InputMapper\Runtime\Exception\MappingFailedException;
use ShipMonk\InputMapper\Runtime\Mapper;
use ShipMonk\InputMapper\Runtime\MapperProvider;
use function is_string;
use function preg_match;

/**
 * Generated mapper by {@see SensitiveInputMapperCompiler}. Do not edit directly.
 *
 * @implements Mapper<mixed, non-empty-string>
 */
class SensitiveNonEmptyStringMapper implements Mapper
{
    public function __construct(private readonly MapperProvider $provider)
    {
    }

    /**
     * @param  list<string|int> $path
     * @return non-empty-string
     * @throws MappingFailedException
     */
    public function map(mixed $data, array $path = []): string
    {
        return MappingFailedException::sensitiveScope(fn() => $this->mapSensitive($data, $path));
    }

    /**
     * @param  list<string|int> $path
     * @return non-empty-string
     * @throws MappingFailedException
     */
    private function mapSensitive(
        #[SensitiveParameter]
        mixed $data,
        array $path = []
    ): string
    {
        if (!is_string($data)) {
            throw MappingFailedException::incorrectType($data, $path, 'string');
        }

        if ($data === '' || preg_match('#\S#', $data) !== 1) {
            throw MappingFailedException::incorrectValue($data, $path, 'non-empty string');
        }

        return $data;
    }
}
