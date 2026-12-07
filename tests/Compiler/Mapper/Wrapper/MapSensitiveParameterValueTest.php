<?php declare(strict_types = 1);

namespace ShipMonk\InputMapperTests\Compiler\Mapper\Wrapper;

use PHPUnit\Framework\Attributes\RequiresPhp;
use SensitiveParameterValue;
use ShipMonk\InputMapper\Compiler\Mapper\Input\SensitiveParameterValueInputMapperCompiler;
use ShipMonk\InputMapper\Compiler\Mapper\Input\StringInputMapperCompiler;
use ShipMonk\InputMapper\Compiler\Mapper\Input\ValidatedInputMapperCompiler;
use ShipMonk\InputMapper\Compiler\Validator\String\AssertStringNonEmpty;
use ShipMonk\InputMapper\Runtime\Exception\MappingFailedException;
use ShipMonk\InputMapperTests\Compiler\Mapper\MapperCompilerTestCase;

#[RequiresPhp('>= 8.2')]
class MapSensitiveParameterValueTest extends MapperCompilerTestCase
{

    public function testCompile(): void
    {
        $mapperCompiler = new SensitiveParameterValueInputMapperCompiler(
            new ValidatedInputMapperCompiler(new StringInputMapperCompiler(), [new AssertStringNonEmpty()]),
        );

        $mapper = $this->compileInputMapper('SensitiveParameterValueNonEmptyString', $mapperCompiler);

        $mapped = $mapper->map('hunter2');
        self::assertInstanceOf(SensitiveParameterValue::class, $mapped);
        self::assertSame('hunter2', $mapped->getValue());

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
    }

}
