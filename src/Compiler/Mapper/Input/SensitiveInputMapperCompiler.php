<?php declare(strict_types = 1);

namespace ShipMonk\InputMapper\Compiler\Mapper\Input;

use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use SensitiveParameter;
use ShipMonk\InputMapper\Compiler\CompiledExpr;
use ShipMonk\InputMapper\Compiler\Exception\CannotCreateMapperCompilerException;
use ShipMonk\InputMapper\Compiler\Mapper\MapperCompiler;
use ShipMonk\InputMapper\Compiler\Mapper\UndefinedAwareMapperCompiler;
use ShipMonk\InputMapper\Compiler\Php\PhpCodeBuilder;
use ShipMonk\InputMapper\Runtime\Exception\MappingFailedException;

/**
 * Runs the inner mapper in {@see MappingFailedException::sensitiveScope()},
 * so that the mapping errors describe only the type of the value, never the value itself.
 */
class SensitiveInputMapperCompiler implements MapperCompiler
{

    public function __construct(
        public readonly MapperCompiler $mapperCompiler,
    )
    {
        if ($mapperCompiler instanceof UndefinedAwareMapperCompiler) {
            throw CannotCreateMapperCompilerException::withUndefinedAwareInnerMapper(self::class, $mapperCompiler);
        }
    }

    public function compile(
        Expr $value,
        Expr $path,
        PhpCodeBuilder $builder,
    ): CompiledExpr
    {
        $methodName = $builder->uniqMethodName('mapSensitive');
        $method = $builder->mapperMethod($methodName, $this->mapperCompiler)->makePrivate()->getNode();
        $method->params[0]->attrGroups[] = new AttributeGroup([new Attribute(new Name($builder->importClass(SensitiveParameter::class)))]);
        $builder->addMethod($method);

        $callback = $builder->arrowFunction($builder->methodCall($builder->var('this'), $methodName, [$value, $path]));
        $mapped = $builder->staticCall($builder->importClass(MappingFailedException::class), 'sensitiveScope', [$callback]);

        return new CompiledExpr($mapped);
    }

    public function getInputType(): TypeNode
    {
        return $this->mapperCompiler->getInputType();
    }

    public function getOutputType(): TypeNode
    {
        return $this->mapperCompiler->getOutputType();
    }

}
