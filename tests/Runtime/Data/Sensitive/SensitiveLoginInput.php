<?php declare(strict_types = 1);

namespace ShipMonk\InputMapperTests\Runtime\Data\Sensitive;

use SensitiveParameter;
use ShipMonk\InputMapper\Compiler\Validator\String\AssertStringNonEmpty;

class SensitiveLoginInput
{

    public function __construct(
        public readonly string $login,
        #[SensitiveParameter]
        #[AssertStringNonEmpty]
        public readonly string $password,
        #[SensitiveParameter]
        public readonly SensitiveCredentialsInput $credentials,
    )
    {
    }

}
