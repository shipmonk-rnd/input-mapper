<?php declare(strict_types = 1);

namespace ShipMonk\InputMapperTests\Compiler\MapperFactory\Data;

use SensitiveParameterValue;
use ShipMonk\InputMapper\Compiler\Attribute\MapOptional;
use ShipMonk\InputMapper\Compiler\Attribute\MapSensitiveParameterValue;
use ShipMonk\InputMapper\Compiler\Attribute\MapString;

class InputWithMapSensitiveParameterValueOfOptional
{

    public function __construct(
        #[MapSensitiveParameterValue(new MapOptional(new MapString()))]
        public readonly SensitiveParameterValue $token,
    )
    {
    }

}
