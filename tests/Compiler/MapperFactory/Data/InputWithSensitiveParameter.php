<?php declare(strict_types = 1);

namespace ShipMonk\InputMapperTests\Compiler\MapperFactory\Data;

use SensitiveParameter;
use ShipMonk\InputMapper\Compiler\Attribute\Optional as OptionalAttribute;
use ShipMonk\InputMapper\Compiler\Validator\String\AssertStringNonEmpty;
use ShipMonk\InputMapper\Runtime\Optional;

class InputWithSensitiveParameter
{

    /**
     * @param Optional<string> $refreshToken
     */
    public function __construct(
        public readonly string $login,
        #[SensitiveParameter]
        #[AssertStringNonEmpty]
        public readonly string $password,
        #[SensitiveParameter]
        public readonly ?string $otp,
        #[SensitiveParameter]
        #[OptionalAttribute(default: '')]
        public readonly string $apiKey,
        #[SensitiveParameter]
        public readonly Optional $refreshToken,
    )
    {
    }

}
