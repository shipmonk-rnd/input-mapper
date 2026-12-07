<?php declare(strict_types = 1);

namespace ShipMonk\InputMapperTests\Compiler\MapperFactory\Data;

use SensitiveParameter;
use SensitiveParameterValue;
use ShipMonk\InputMapper\Compiler\Validator\String\AssertStringLength;
use ShipMonk\InputMapper\Runtime\Optional;

class InputWithSensitiveParameterValue
{

    /**
     * @param SensitiveParameterValue<non-empty-string> $password
     * @param SensitiveParameterValue<string> $token
     * @param SensitiveParameterValue<string>|null $otp
     * @param Optional<SensitiveParameterValue<string>> $refreshToken
     */
    public function __construct(
        public readonly SensitiveParameterValue $password,
        #[SensitiveParameter]
        #[AssertStringLength(max: 64)]
        public readonly SensitiveParameterValue $token,
        public readonly ?SensitiveParameterValue $otp,
        public readonly Optional $refreshToken,
        public readonly SensitiveParameterValue $anything,
    )
    {
    }

}
