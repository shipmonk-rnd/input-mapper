<?php declare(strict_types = 1);

namespace ShipMonk\InputMapper\Compiler\Mapper\Input;

use PhpParser\Node\Expr;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use SensitiveParameterValue;
use ShipMonk\InputMapper\Compiler\CompiledExpr;
use ShipMonk\InputMapper\Compiler\Exception\CannotCreateMapperCompilerException;
use ShipMonk\InputMapper\Compiler\Mapper\MapperCompiler;
use ShipMonk\InputMapper\Compiler\Mapper\UndefinedAwareMapperCompiler;
use ShipMonk\InputMapper\Compiler\Php\PhpCodeBuilder;

/**
 * Same as {@see SensitiveInputMapperCompiler}, and also wraps the mapped value in {@see SensitiveParameterValue}.
 */
class SensitiveParameterValueInputMapperCompiler implements MapperCompiler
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
        $mapper = (new SensitiveInputMapperCompiler($this->mapperCompiler))->compile($value, $path, $builder);
        $mapped = $builder->new($builder->importClass(SensitiveParameterValue::class), [$mapper->expr]);
        return new CompiledExpr($mapped, $mapper->statements);
    }

    public function getInputType(): TypeNode
    {
        return $this->mapperCompiler->getInputType();
    }

    public function getOutputType(): TypeNode
    {
        return new GenericTypeNode(
            new IdentifierTypeNode(SensitiveParameterValue::class),
            [$this->mapperCompiler->getOutputType()],
        );
    }

}
