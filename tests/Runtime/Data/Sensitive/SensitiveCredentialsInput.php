<?php declare(strict_types = 1);

namespace ShipMonk\InputMapperTests\Runtime\Data\Sensitive;

class SensitiveCredentialsInput
{

    public function __construct(
        public readonly string $apiKey,
    )
    {
    }

}
