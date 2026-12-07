<?php declare(strict_types = 1);

namespace ShipMonk\InputMapperTests\Runtime\Data\Sensitive;

use SensitiveParameterValue;
use ShipMonk\InputMapper\Runtime\Mapper;

/**
 * @implements Mapper<mixed, SensitiveParameterValue<array{custom: mixed}>>
 */
class CustomSensitiveParameterValueMapper implements Mapper
{

    /**
     * @param list<string | int> $path
     * @return SensitiveParameterValue<array{custom: mixed}>
     */
    public function map(mixed $data, array $path = []): SensitiveParameterValue
    {
        return new SensitiveParameterValue(['custom' => $data]);
    }

}
