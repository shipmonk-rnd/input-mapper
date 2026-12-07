<?php declare(strict_types = 1);

namespace ShipMonk\InputMapper\Compiler\Mapper\Input;

use PhpParser\Node\Expr;
use PhpParser\Node\Stmt\Expression;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use ShipMonk\InputMapper\Compiler\CompiledExpr;
use ShipMonk\InputMapper\Compiler\Exception\CannotCreateMapperCompilerException;
use ShipMonk\InputMapper\Compiler\Mapper\MapperCompiler;
use ShipMonk\InputMapper\Compiler\Mapper\UndefinedAwareMapperCompiler;
use ShipMonk\InputMapper\Compiler\Php\PhpCodeBuilder;
use ShipMonk\InputMapper\Runtime\Exception\MappingFailedException;

/**
 * Runs the inner mapper in the sensitive scope of {@see MappingFailedException},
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
        $exceptionClassName = $builder->importClass(MappingFailedException::class);
        $mapper = $this->mapperCompiler->compile($value, $path, $builder);
        $mapped = $builder->var($builder->uniqVariableName('mapped'));

        $statements = [
            new Expression($builder->staticCall($exceptionClassName, 'enterSensitiveScope')),
            $builder->tryFinally(
                [...$mapper->statements, $builder->assign($mapped, $mapper->expr)],
                [new Expression($builder->staticCall($exceptionClassName, 'leaveSensitiveScope'))],
            ),
        ];

        return new CompiledExpr($mapped, $statements);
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
