<?php

namespace MichaelKaefer\Table\Tests;

use MichaelKaefer\Table\AbstractColumnType;
use MichaelKaefer\Table\AccessorInterface;
use MichaelKaefer\Table\CellContext;
use MichaelKaefer\Table\ColumnType\BooleanType;
use MichaelKaefer\Table\ColumnType\DateTimeType;
use MichaelKaefer\Table\ColumnType\TextType;
use MichaelKaefer\Table\ColumnTypeGuesserInterface;
use MichaelKaefer\Table\Guess\Guess;
use MichaelKaefer\Table\Guess\TypeGuess;
use MichaelKaefer\Table\Tables;
use MichaelKaefer\Table\TableType\DataClassType;
use MichaelKaefer\Table\TableType\TableType;
use MichaelKaefer\Table\Tests\Fixture\ColumnType\BooleanTypeExtension;
use MichaelKaefer\Table\Tests\Fixture\Person;
use MichaelKaefer\Table\Tests\Fixture\TableType\PersonTableType;
use MichaelKaefer\Table\Tests\Fixture\TranslatableLabel;
use MichaelKaefer\Table\Tests\Fixture\Translator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PropertyAccess\PropertyPathInterface;

final class TableFactoryBuilderTest extends TestCase
{
    public function testTypesWithoutConstructorArgumentsNeedNoRegistration(): void
    {
        $builder = Tables::createTableFactoryBuilder();

        $view = $builder->getTableViewFactory()->create($builder->getTableFactory()->create(PersonTableType::class), [new Person(1, 'Person 1')]);

        $this->assertSame('Person 1', $view->vars['body'][0][1]->vars['value']);
    }

    public function testNamedTableType(): void
    {
        $table = Tables::createTableFactoryBuilder()
            ->addTableType(new DataClassType(Person::class, ['name' => [TextType::class, []]], []), 'person')
            ->getTableFactory()
            ->create('person');

        $this->assertSame(Person::class, $table->options['data_class']);
    }

    public function testStringKeysOfAddTableTypesAreNames(): void
    {
        $table = Tables::createTableFactoryBuilder()
            ->addTableTypes(['person' => new DataClassType(Person::class, [], [])])
            ->getTableFactory()
            ->create('person');

        $this->assertSame(Person::class, $table->options['data_class']);
    }

    public function testColumnTypeWithConstructorArguments(): void
    {
        $columnType = new class('!') extends AbstractColumnType {
            public function __construct(private readonly string $suffix)
            {
            }

            public function transformData(mixed $data, array $options, CellContext $context): string
            {
                \assert(\is_string($data));

                return $data.$this->suffix;
            }
        };

        $builder = Tables::createTableFactoryBuilder()->addColumnType($columnType);

        $table = $builder->getTableFactory()->createBuilder(PersonTableType::class)->add('[name]', $columnType::class, [])->getTable();

        $this->assertSame('foo!', $builder->getTableViewFactory()->create($table, [['name' => 'foo']])->vars['body'][0][2]->vars['value']);
    }

    public function testFactoriesAreBuiltOnce(): void
    {
        $builder = Tables::createTableFactoryBuilder();

        $this->assertSame($builder->getTableFactory(), $builder->getTableFactory());
        $this->assertSame($builder->getTableViewFactory(), $builder->getTableViewFactory());
    }

    public function testAddingAfterBuildRebuilds(): void
    {
        $builder = Tables::createTableFactoryBuilder();
        $tableFactory = $builder->getTableFactory();

        $builder->addColumnTypeExtension(new BooleanTypeExtension());

        $this->assertNotSame($tableFactory, $builder->getTableFactory());

        $table = $builder->getTableFactory()->createBuilder(PersonTableType::class)->add('active', BooleanType::class, [])->getTable();

        $this->assertSame('Yes', $builder->getTableViewFactory()->create($table, [new Person(active: true)])->vars['body'][0][2]->vars['value']);
    }

    public function testCustomAccessor(): void
    {
        $builder = Tables::createTableFactoryBuilder()->setAccessor(new class implements AccessorInterface {
            public function getValue(object|array $objectOrArray, ?PropertyPathInterface $propertyPath, ?callable $getter): mixed
            {
                return 'custom';
            }

            public function isReadable(object|array $objectOrArray, ?PropertyPathInterface $propertyPath, ?callable $getter): bool
            {
                return true;
            }
        });

        $view = $builder->getTableViewFactory()->create($builder->getTableFactory()->create(PersonTableType::class), [new Person(1)]);

        $this->assertSame('custom', $view->vars['body'][0][0]->vars['value']);
    }

    public function testTranslator(): void
    {
        $builder = Tables::createTableFactoryBuilder()->setTranslator(new Translator());

        $table = $builder->getTableFactory()->createBuilder(TableType::class, ['foot' => true])
            ->add('name', TextType::class, ['label' => new TranslatableLabel('label.name')])
            ->getTable();

        $view = $builder->getTableViewFactory()->create($table, []);

        $this->assertSame('label.name (messages, en)', $view->vars['head'][0][0]->vars['value']);
        $this->assertSame('label.name (messages, en)', $view->vars['foot'][0][0]->vars['value']);
    }

    public function testPropertyTypeGuesserIsRegisteredByDefault(): void
    {
        $table = Tables::createTableFactoryBuilder()->getTableFactory()
            ->createBuilder(TableType::class, ['data_class' => Person::class])
            ->add('active')
            ->getTable();

        $this->assertSame(BooleanType::class, $table->get('active')->type);
    }

    public function testColumnTypeGuesser(): void
    {
        $guesser = new class implements ColumnTypeGuesserInterface {
            public function guessType(string $class, string $property): TypeGuess
            {
                return new TypeGuess(DateTimeType::class, ['format' => 'Y'], Guess::VERY_HIGH_CONFIDENCE);
            }
        };

        $table = Tables::createTableFactoryBuilder()
            ->addColumnTypeGuessers([$guesser])
            ->getTableFactory()
            ->createBuilder(TableType::class, ['data_class' => Person::class])
            ->add('active')
            ->getTable();

        $this->assertSame(DateTimeType::class, $table->get('active')->type);
        $this->assertSame(['format' => 'Y'], $table->get('active')->options);
    }
}
