<?php declare(strict_types = 1);

namespace ShipMonk\InputMapperTests\Runtime\Data\Sensitive;

use SensitiveParameterValue;

class BareSensitiveParameterValueInput
{

    public function __construct(
        public readonly SensitiveParameterValue $password,
    )
    {
    }

}
