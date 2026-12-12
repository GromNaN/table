<?php

namespace MichaelKaefer\Table\Tests;

use MichaelKaefer\Table\ColumnConfig;
use MichaelKaefer\Table\ColumnType\BooleanType;
use MichaelKaefer\Table\ColumnType\DateTimeType;
use MichaelKaefer\Table\ColumnType\TextType;
use MichaelKaefer\Table\ColumnTypeGuesserInterface;
use MichaelKaefer\Table\Exception\ColumnNotFoundException;
use MichaelKaefer\Table\Guess\Guess;
use MichaelKaefer\Table\Guess\TypeGuess;
use MichaelKaefer\Table\Guesser\PropertyTypeGuesser;
use MichaelKaefer\Table\TableBuilder;
use MichaelKaefer\Table\Tests\Fixture\Person;
use PHPUnit\Framework\TestCase;

final class TableBuilderTest extends TestCase
{
    /**
     * The resolved options of TableType, which TableBuilder receives from TableBuilderFactory.
     */
    private const array OPTIONS = [
        'head' => false,
        'foot' => false,
        'attr' => [],
        'head_attr' => [],
        'body_attr' => [],
        'foot_attr' => [],
        'row_attr' => [],
        'empty_message' => null,
        'data_class' => null,
    ];

    public function testAdd(): void
    {
        $table = new TableBuilder(self::OPTIONS)
            ->add('id', TextType::class)
            ->add('name', TextType::class, ['label' => 'Name'])
            ->getTable();

        $this->assertSame(['id', 'name'], \array_keys($table->columns));
        $this->assertEquals(new ColumnConfig('name', TextType::class, ['label' => 'Name']), $table->columns['name']);
    }

    public function testAddReplacesColumnAtItsPosition(): void
    {
        $table = new TableBuilder(self::OPTIONS)
            ->add('id', TextType::class)
            ->add('name', TextType::class)
            ->add('id', BooleanType::class, ['label' => 'ID'])
            ->getTable();

        $this->assertSame(['id', 'name'], \array_keys($table->columns));
        $this->assertEquals(new ColumnConfig('id', BooleanType::class, ['label' => 'ID']), $table->columns['id']);
    }

    public function testHas(): void
    {
        $builder = new TableBuilder(self::OPTIONS)->add('id', TextType::class);

        $this->assertTrue($builder->has('id'));
        $this->assertFalse($builder->has('name'));
    }

    public function testGet(): void
    {
        $builder = new TableBuilder(self::OPTIONS)->add('id', TextType::class, ['label' => 'ID']);

        $this->assertEquals(new ColumnConfig('id', TextType::class, ['label' => 'ID']), $builder->get('id'));
    }

    public function testGetThrowsForUnknownColumn(): void
    {
        $this->expectException(ColumnNotFoundException::class);
        $this->expectExceptionMessageIs('The column "name" does not exist.');

        new TableBuilder(self::OPTIONS)->get('name');
    }

    public function testRemove(): void
    {
        $builder = new TableBuilder(self::OPTIONS)
            ->add('id', TextType::class)
            ->add('name', TextType::class)
            ->remove('id');

        $this->assertFalse($builder->has('id'));
        $this->assertSame(['name'], \array_keys($builder->getTable()->columns));
    }

    public function testRemoveIgnoresUnknownColumn(): void
    {
        $builder = new TableBuilder(self::OPTIONS)
            ->add('id', TextType::class)
            ->remove('name');

        $this->assertSame(['id'], \array_keys($builder->getTable()->columns));
    }

    public function testRemoveAndAddAgainAppendsColumn(): void
    {
        $builder = new TableBuilder(self::OPTIONS)
            ->add('id', TextType::class)
            ->add('name', TextType::class)
            ->remove('id')
            ->add('id', TextType::class);

        $this->assertSame(['name', 'id'], \array_keys($builder->getTable()->columns));
    }

    public function testGetTableReturnsSnapshot(): void
    {
        $builder = new TableBuilder(['head' => true] + self::OPTIONS)
            ->add('id', TextType::class)
            ->add('name', TextType::class);

        $table = $builder->getTable();

        $builder
            ->remove('id')
            ->add('name', BooleanType::class)
            ->add('createdAt', TextType::class);

        $this->assertSame(['head' => true] + self::OPTIONS, $table->options);
        $this->assertSame(['id', 'name'], \array_keys($table->columns));
        $this->assertSame(TextType::class, $table->get('name')->type);
        $this->assertSame(['name', 'createdAt'], \array_keys($builder->getTable()->columns));
    }

    public function testTableConfigGet(): void
    {
        $table = new TableBuilder(self::OPTIONS)->add('id', TextType::class)->getTable();

        $this->assertTrue($table->has('id'));
        $this->assertFalse($table->has('name'));
        $this->assertSame(TextType::class, $table->get('id')->type);

        $this->expectException(ColumnNotFoundException::class);
        $table->get('name');
    }

    public function testNullTypeIsGuessedFromDataClass(): void
    {
        $guesser = new PropertyTypeGuesser();

        $table = new TableBuilder(['data_class' => Person::class] + self::OPTIONS, $guesser)
            ->add('id')
            ->add('active')
            ->add('createdAt', null, ['format' => 'Y'])
            ->add('country')
            ->add('name', BooleanType::class)
            ->getTable();

        $this->assertEquals(new ColumnConfig('id', TextType::class, []), $table->get('id'));
        $this->assertEquals(new ColumnConfig('active', BooleanType::class, []), $table->get('active'));
        $this->assertEquals(new ColumnConfig('createdAt', DateTimeType::class, ['format' => 'Y']), $table->get('createdAt'));
        $this->assertEquals(new ColumnConfig('country', TextType::class, []), $table->get('country'), 'Falls back to TextType if nothing is guessed');
        $this->assertEquals(new ColumnConfig('name', BooleanType::class, []), $table->get('name'), 'An explicit type is not guessed');
    }

    public function testGuessedOptionsAreMergedWithGivenOptions(): void
    {
        $guesser = new class implements ColumnTypeGuesserInterface {
            public function guessType(string $class, string $property): TypeGuess
            {
                return new TypeGuess(DateTimeType::class, ['format' => 'Y', 'timezone' => 'UTC'], Guess::HIGH_CONFIDENCE);
            }
        };

        $column = new TableBuilder(['data_class' => Person::class] + self::OPTIONS, $guesser)
            ->add('createdAt', null, ['format' => 'd.m.Y'])
            ->get('createdAt');

        $this->assertEquals(new ColumnConfig('createdAt', DateTimeType::class, ['format' => 'd.m.Y', 'timezone' => 'UTC']), $column);
    }

    public function testSimplePropertyPathIsGuessed(): void
    {
        $guesser = new PropertyTypeGuesser();

        $builder = new TableBuilder(['data_class' => Person::class] + self::OPTIONS, $guesser)
            ->add('enabled', null, ['property_path' => 'active'])
            ->add('countryName', null, ['property_path' => 'country.name'])
            ->add('createdAtIndex', null, ['property_path' => '[createdAt]']);

        $this->assertSame(BooleanType::class, $builder->get('enabled')->type);
        $this->assertSame(TextType::class, $builder->get('countryName')->type);
        $this->assertSame(TextType::class, $builder->get('createdAtIndex')->type);
    }

    public function testNullTypeWithoutDataClassOrGuesserIsTextType(): void
    {
        $this->assertSame(TextType::class, new TableBuilder(self::OPTIONS, new PropertyTypeGuesser())->add('active')->get('active')->type);
        $this->assertSame(TextType::class, new TableBuilder(['data_class' => Person::class] + self::OPTIONS)->add('active')->get('active')->type);
    }

    public function testColumnWithGetterIsNotGuessed(): void
    {
        $column = new TableBuilder(['data_class' => Person::class] + self::OPTIONS, new PropertyTypeGuesser())
            ->add('active', null, ['getter' => static fn (Person $person): string => 'x'])
            ->get('active');

        $this->assertSame(TextType::class, $column->type);
    }

    public function testColumnsAreGuessedLazily(): void
    {
        $guesser = new class implements ColumnTypeGuesserInterface {
            /**
             * @var array<int, string>
             */
            public array $properties = [];

            public function guessType(string $class, string $property): ?TypeGuess
            {
                $this->properties[] = $property;

                return null;
            }
        };

        $builder = new TableBuilder(['data_class' => Person::class] + self::OPTIONS, $guesser)
            ->add('id')
            ->add('name')
            ->remove('id');

        $this->assertTrue($builder->has('name'));
        $this->assertSame([], $guesser->properties);

        $builder->getTable();
        $builder->getTable();

        $this->assertSame(['name'], $guesser->properties);
    }
}
