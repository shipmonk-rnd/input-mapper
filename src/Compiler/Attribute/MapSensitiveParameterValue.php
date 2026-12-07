<?php declare(strict_types = 1);

namespace ShipMonk\InputMapper\Compiler\Attribute;

use Attribute;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use SensitiveParameterValue;
use ShipMonk\InputMapper\Compiler\Exception\CannotCreateMapperCompilerException;
use ShipMonk\InputMapper\Compiler\Mapper\Input\SensitiveParameterValueInputMapperCompiler;
use ShipMonk\InputMapper\Compiler\Mapper\MapperCompiler;
use ShipMonk\InputMapper\Compiler\Mapper\MapperCompilerProvider;

/**
 * Maps the value with the inner mapper and wraps it in {@see SensitiveParameterValue}.
 * Mapping errors of the inner mapper describe only the type of the value, never the value itself.
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
class MapSensitiveParameterValue implements MapperCompilerProvider
{

    public function __construct(
        public readonly MapperCompilerProvider $mapperCompilerProvider,
    )
    {
    }

    public function getInputMapperCompiler(): MapperCompiler
    {
        return new SensitiveParameterValueInputMapperCompiler($this->mapperCompilerProvider->getInputMapperCompiler());
    }

    /**
     * Output mapping would expose the sensitive value, so it is not supported.
     */
    public function getOutputMapperCompiler(): MapperCompiler
    {
        throw CannotCreateMapperCompilerException::fromType(
            new IdentifierTypeNode(SensitiveParameterValue::class),
            'output mapping would expose the sensitive value',
        );
    }

}
