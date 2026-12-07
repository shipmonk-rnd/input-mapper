<?php declare(strict_types = 1);

namespace ShipMonk\InputMapperTests\Compiler\Mapper\Wrapper;

use ShipMonk\InputMapper\Compiler\Exception\CannotCreateMapperCompilerException;
use ShipMonk\InputMapper\Compiler\Mapper\Input\DefaultValueInputMapperCompiler;
use ShipMonk\InputMapper\Compiler\Mapper\Input\ListInputMapperCompiler;
use ShipMonk\InputMapper\Compiler\Mapper\Input\OptionalInputMapperCompiler;
use ShipMonk\InputMapper\Compiler\Mapper\Input\SensitiveInputMapperCompiler;
use ShipMonk\InputMapper\Compiler\Mapper\Input\StringInputMapperCompiler;
use ShipMonk\InputMapper\Compiler\Mapper\Input\ValidatedInputMapperCompiler;
use ShipMonk\InputMapper\Compiler\Validator\String\AssertStringNonEmpty;
use ShipMonk\InputMapper\Runtime\Exception\MappingFailedException;
use ShipMonk\InputMapperTests\Compiler\Mapper\MapperCompilerTestCase;

class MapSensitiveTest extends MapperCompilerTestCase
{

    public function testCompile(): void
    {
        $mapperCompiler = new SensitiveInputMapperCompiler(
            new ValidatedInputMapperCompiler(new StringInputMapperCompiler(), [new AssertStringNonEmpty()]),
        );

        $mapper = $this->compileInputMapper('SensitiveNonEmptyString', $mapperCompiler);

        self::assertSame('hunter2', $mapper->map('hunter2'));

        self::assertException(
            MappingFailedException::class,
            'Failed to map data at path /: Expected string, got int (redacted)',
            static fn () => $mapper->map(12_345),
        );

        self::assertException(
            MappingFailedException::class,
            'Failed to map data at path /: Expected non-empty string, got string (redacted)',
            static fn () => $mapper->map(' '),
        );

        self::assertException(
            MappingFailedException::class,
            'Failed to map data at path /: Expected string, got null',
            static fn () => $mapper->map(null),
        );

        self::assertSame(
            'Failed to map data at path /: Expected string, got 12345',
            MappingFailedException::incorrectType(12_345, [], 'string')->getMessage(),
            'The sensitive scope must end also when the mapping fails',
        );
    }

    public function testCompileWithNestedMapper(): void
    {
        $mapperCompiler = new SensitiveInputMapperCompiler(new ListInputMapperCompiler(new StringInputMapperCompiler()));
        $mapper = $this->compileInputMapper('SensitiveStringList', $mapperCompiler);

        self::assertSame(['hunter2'], $mapper->map(['hunter2']));

        self::assertException(
            MappingFailedException::class,
            'Failed to map data at path /: Expected list, got string (redacted)',
            static fn () => $mapper->map('hunter2'),
        );

        self::assertException(
            MappingFailedException::class,
            'Failed to map data at path /1: Expected string, got int (redacted)',
            static fn () => $mapper->map(['hunter2', 12_345]),
        );
    }

    public function testUndefinedAwareInnerMapperIsRefused(): void
    {
        self::assertException(
            CannotCreateMapperCompilerException::class,
            'Cannot use mapper ShipMonk\\InputMapper\\Compiler\\Mapper\\Input\\OptionalInputMapperCompiler inside ShipMonk\\InputMapper\\Compiler\\Mapper\\Input\\SensitiveInputMapperCompiler, because it would make an optional key required, wrap the sensitive mapper in the optional one instead (e.g. Optional<SensitiveParameterValue<T>>)',
            static fn () => new SensitiveInputMapperCompiler(new OptionalInputMapperCompiler(new StringInputMapperCompiler())),
        );

        self::assertException(
            CannotCreateMapperCompilerException::class,
            'Cannot use mapper ShipMonk\\InputMapper\\Compiler\\Mapper\\Input\\DefaultValueInputMapperCompiler inside ShipMonk\\InputMapper\\Compiler\\Mapper\\Input\\SensitiveInputMapperCompiler, because it would make an optional key required, wrap the sensitive mapper in the optional one instead (e.g. Optional<SensitiveParameterValue<T>>)',
            static fn () => new SensitiveInputMapperCompiler(new DefaultValueInputMapperCompiler(new StringInputMapperCompiler(), '')),
        );
    }

}
