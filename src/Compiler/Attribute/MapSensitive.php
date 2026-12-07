<?php declare(strict_types = 1);

namespace ShipMonk\InputMapper\Compiler\Attribute;

use Attribute;
use ShipMonk\InputMapper\Compiler\Mapper\Input\SensitiveInputMapperCompiler;
use ShipMonk\InputMapper\Compiler\Mapper\MapperCompiler;
use ShipMonk\InputMapper\Compiler\Mapper\MapperCompilerProvider;

/**
 * Mapping errors of the inner mapper describe only the type of the value, never the value itself.
 * The default mapper compiler factory uses it for parameters with the #[SensitiveParameter] attribute.
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
class MapSensitive implements MapperCompilerProvider
{

    public function __construct(
        public readonly MapperCompilerProvider $mapperCompilerProvider,
    )
    {
    }

    public function getInputMapperCompiler(): MapperCompiler
    {
        return new SensitiveInputMapperCompiler($this->mapperCompilerProvider->getInputMapperCompiler());
    }

    /**
     * Output mapping starts from a valid object, so there are no mapping errors to redact.
     */
    public function getOutputMapperCompiler(): MapperCompiler
    {
        return $this->mapperCompilerProvider->getOutputMapperCompiler();
    }

}
