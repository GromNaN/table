<?php

namespace MichaelKaefer\Table\Tests;

use MichaelKaefer\Table\AbstractColumnType;
use MichaelKaefer\Table\AbstractColumnTypeExtension;
use MichaelKaefer\Table\AbstractTableType;
use MichaelKaefer\Table\AbstractTableTypeExtension;
use MichaelKaefer\Table\ColumnType\BooleanType;
use MichaelKaefer\Table\ColumnType\ColumnType;
use MichaelKaefer\Table\ColumnType\TextType;
use MichaelKaefer\Table\ColumnTypeExtensionInterface;
use MichaelKaefer\Table\Exception\CircularReferenceException;
use MichaelKaefer\Table\Exception\TypeNotFoundException;
use MichaelKaefer\Table\Exception\UnexpectedTypeException;
use MichaelKaefer\Table\Guesser\ColumnTypeGuesserChain;
use MichaelKaefer\Table\Guesser\PropertyTypeGuesser;
use MichaelKaefer\Table\TableRegistry;
use MichaelKaefer\Table\TableType\TableType;
use MichaelKaefer\Table\TableTypeExtensionInterface;
use MichaelKaefer\Table\Tests\Fixture\ColumnType\BooleanTypeExtension;
use MichaelKaefer\Table\Tests\Fixture\Person;
use MichaelKaefer\Table\Tests\Fixture\TableType\EmptyTableType;
use MichaelKaefer\Table\Tests\Fixture\TableType\PersonTableType;
use MichaelKaefer\Table\TypeContainer;
use PHPUnit\Framework\TestCase;

final class TableRegistryTest extends TestCase
{
    public function testUnregisteredColumnTypeIsInstantiated(): void
    {
        $type = $this->createRegistry()->getColumnType(BooleanType::class);

        $this->assertInstanceOf(BooleanType::class, $type->getInnerType());
        $this->assertSame([TextType::class, ColumnType::class], \array_map(static fn ($parent): string => $parent->getInnerType()::class, $type->getParents()));
    }

    public function testRegisteredColumnTypeTakesPrecedence(): void
    {
        $textType = new TextType();

        $type = $this->createRegistry(columnTypes: [TextType::class => $textType])->getColumnType(TextType::class);

        $this->assertSame($textType, $type->getInnerType());
    }

    public function testColumnTypeIsResolvedOnce(): void
    {
        $registry = $this->createRegistry();

        $this->assertSame($registry->getColumnType(TextType::class), $registry->getColumnType(TextType::class));
        $this->assertSame($registry->getColumnType(TextType::class), $registry->getColumnType(BooleanType::class)->getParents()[0]);
    }

    public function testUnknownColumnType(): void
    {
        $this->expectException(TypeNotFoundException::class);
        $this->expectExceptionMessageIs('Column type "Foo" could not be found');

        $this->createRegistry()->getColumnType('Foo');
    }

    public function testClassNotImplementingColumnTypeInterface(): void
    {
        $this->expectException(TypeNotFoundException::class);
        $this->expectExceptionMessageIs('Column type "stdClass" could not be found');

        $this->createRegistry()->getColumnType(\stdClass::class);
    }

    public function testRegisteredColumnTypeMustImplementInterface(): void
    {
        $this->expectException(UnexpectedTypeException::class);
        $this->expectExceptionMessageIs('Column type "foo" must implement "MichaelKaefer\Table\ColumnTypeInterface", got "stdClass".');

        $this->createRegistry(columnTypes: ['foo' => new \stdClass()])->getColumnType('foo');
    }

    public function testCircularColumnType(): void
    {
        $this->expectException(CircularReferenceException::class);
        $this->expectExceptionMessageIs('Circular reference detected for column type "a > b > a".');

        $this->createRegistry(columnTypes: [
            'a' => self::columnTypeWithParent('b'),
            'b' => self::columnTypeWithParent('a'),
        ])->getColumnType('a');
    }

    public function testColumnTypeExtensions(): void
    {
        $extension = new BooleanTypeExtension();
        $otherExtension = new class extends AbstractColumnTypeExtension {
            public function getExtendedTypes(): iterable
            {
                yield TextType::class;
            }
        };

        $registry = $this->createRegistry(columnTypeExtensions: [$extension, $otherExtension]);

        $this->assertSame([$extension], $registry->getColumnType(BooleanType::class)->getExtensions());
        $this->assertSame([$otherExtension], $registry->getColumnType(TextType::class)->getExtensions());
        $this->assertSame([], $registry->getColumnType(ColumnType::class)->getExtensions());
    }

    public function testColumnTypeExtensionsKeepRegistrationOrder(): void
    {
        $first = new BooleanTypeExtension();
        $second = new BooleanTypeExtension();

        $registry = $this->createRegistry(columnTypeExtensions: [$first, $second]);

        $this->assertSame([$first, $second], $registry->getColumnType(BooleanType::class)->getExtensions());
    }

    public function testUnregisteredTableTypeIsInstantiated(): void
    {
        $type = $this->createRegistry()->getTableType(PersonTableType::class);

        $this->assertInstanceOf(PersonTableType::class, $type->getInnerType());
        $this->assertSame([TableType::class], \array_map(static fn ($parent): string => $parent->getInnerType()::class, $type->getParents()));
    }

    public function testRegisteredTableTypeTakesPrecedence(): void
    {
        $tableType = new EmptyTableType();

        $type = $this->createRegistry(tableTypes: ['name' => $tableType])->getTableType('name');

        $this->assertSame($tableType, $type->getInnerType());
    }

    public function testTableTypeIsResolvedOnce(): void
    {
        $registry = $this->createRegistry();

        $this->assertSame($registry->getTableType(PersonTableType::class), $registry->getTableType(PersonTableType::class));
    }

    public function testUnknownTableType(): void
    {
        $this->expectException(TypeNotFoundException::class);
        $this->expectExceptionMessageIs('Table type "Foo" could not be found');

        $this->createRegistry()->getTableType('Foo');
    }

    public function testCircularTableType(): void
    {
        $this->expectException(CircularReferenceException::class);
        $this->expectExceptionMessageIs('Circular reference detected for table type "a > b > a".');

        $this->createRegistry(tableTypes: [
            'a' => self::tableTypeWithParent('b'),
            'b' => self::tableTypeWithParent('a'),
        ])->getTableType('a');
    }

    public function testTableTypeExtensions(): void
    {
        $extension = new class extends AbstractTableTypeExtension {
            public function getExtendedTypes(): iterable
            {
                yield PersonTableType::class;
            }
        };

        $registry = $this->createRegistry(tableTypeExtensions: [$extension]);

        $this->assertSame([$extension], $registry->getTableType(PersonTableType::class)->getExtensions());
        $this->assertSame([], $registry->getTableType(EmptyTableType::class)->getExtensions());
    }

    public function testColumnTypeGuesser(): void
    {
        $guesser = new PropertyTypeGuesser();
        $registry = new TableRegistry(new TypeContainer(), [], new TypeContainer(), [], [$guesser]);

        $this->assertInstanceOf(ColumnTypeGuesserChain::class, $registry->getColumnTypeGuesser());
        $this->assertSame($registry->getColumnTypeGuesser(), $registry->getColumnTypeGuesser());
        $this->assertSame(BooleanType::class, $registry->getColumnTypeGuesser()->guessType(Person::class, 'active')?->getType());
    }

    public function testNoColumnTypeGuesser(): void
    {
        $this->assertNull($this->createRegistry()->getColumnTypeGuesser());
    }

    /**
     * @param array<string, object>                    $tableTypes           Objects that are no types test the error
     * @param array<int, TableTypeExtensionInterface>  $tableTypeExtensions
     * @param array<string, object>                    $columnTypes          Objects that are no types test the error
     * @param array<int, ColumnTypeExtensionInterface> $columnTypeExtensions
     */
    private function createRegistry(array $tableTypes = [], array $tableTypeExtensions = [], array $columnTypes = [], array $columnTypeExtensions = []): TableRegistry
    {
        return new TableRegistry(new TypeContainer($tableTypes), $tableTypeExtensions, new TypeContainer($columnTypes), $columnTypeExtensions);
    }

    private static function columnTypeWithParent(string $parent): AbstractColumnType
    {
        return new class($parent) extends AbstractColumnType {
            public function __construct(private readonly string $parent)
            {
            }

            public function getParent(): string
            {
                return $this->parent;
            }
        };
    }

    private static function tableTypeWithParent(string $parent): AbstractTableType
    {
        return new class($parent) extends AbstractTableType {
            public function __construct(private readonly string $parent)
            {
            }

            public function getParent(): string
            {
                return $this->parent;
            }
        };
    }
}
