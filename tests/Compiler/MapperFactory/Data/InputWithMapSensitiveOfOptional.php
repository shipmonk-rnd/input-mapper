<?php declare(strict_types = 1);

namespace ShipMonk\InputMapperTests\Compiler\MapperFactory\Data;

use ShipMonk\InputMapper\Compiler\Attribute\MapOptional;
use ShipMonk\InputMapper\Compiler\Attribute\MapSensitive;
use ShipMonk\InputMapper\Compiler\Attribute\MapString;
use ShipMonk\InputMapper\Runtime\Optional;

class InputWithMapSensitiveOfOptional
{

    /**
     * @param Optional<string> $token
     */
    public function __construct(
        #[MapSensitive(new MapOptional(new MapString()))]
        public readonly Optional $token,
    )
    {
    }

}
