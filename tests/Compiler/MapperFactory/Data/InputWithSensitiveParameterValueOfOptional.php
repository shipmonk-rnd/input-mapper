<?php declare(strict_types = 1);

namespace ShipMonk\InputMapperTests\Compiler\MapperFactory\Data;

use SensitiveParameterValue;
use ShipMonk\InputMapper\Runtime\Optional;

class InputWithSensitiveParameterValueOfOptional
{

    /**
     * @param SensitiveParameterValue<Optional<string>> $token
     */
    public function __construct(
        public readonly SensitiveParameterValue $token,
    )
    {
    }

}
