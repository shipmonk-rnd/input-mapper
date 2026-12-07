<?php declare(strict_types = 1);

namespace ShipMonk\InputMapperTests\Runtime\Data\Sensitive;

use SensitiveParameterValue;
use ShipMonk\InputMapper\Runtime\Optional;

class SensitiveParameterValueLoginInput
{

    /**
     * @param SensitiveParameterValue<non-empty-string> $password
     * @param Optional<SensitiveParameterValue<string>> $otp
     */
    public function __construct(
        public readonly string $login,
        public readonly SensitiveParameterValue $password,
        public readonly Optional $otp,
    )
    {
    }

}
