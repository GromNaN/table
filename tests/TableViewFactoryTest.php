<?php

namespace MichaelKaefer\Table\Tests;

use MichaelKaefer\Table\AbstractColumnType;
use MichaelKaefer\Table\AbstractTableType;
use MichaelKaefer\Table\CellContext;
use MichaelKaefer\Table\CellViewFactory;
use MichaelKaefer\Table\ColumnType\CollectionType;
use MichaelKaefer\Table\ColumnType\DateTimeType;
use MichaelKaefer\Table\ColumnType\TableType as TableColumnType;
use MichaelKaefer\Table\ColumnType\TextType;
use MichaelKaefer\Table\Exception\CellException;
use MichaelKaefer\Table\Exception\LogicException;
use MichaelKaefer\Table\Exception\UnexpectedTypeException;
use MichaelKaefer\Table\RowView;
use MichaelKaefer\Table\TableBuilder;
use MichaelKaefer\Table\TableFactoryBuilder;
use MichaelKaefer\Table\Tables;
use MichaelKaefer\Table\TableType\TableType;
use MichaelKaefer\Table\TableView;
use MichaelKaefer\Table\TableViewFactoryInterface;
use MichaelKaefer\Table\Test\TableIntegrationTestCase;
use MichaelKaefer\Table\Tests\Fixture\TranslatableLabel;
use MichaelKaefer\Table\Tests\Fixture\Translator;
use Symfony\Component\OptionsResolver\Exception\UndefinedOptionsException;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class TableViewFactoryTest extends TableIntegrationTestCase
{
    public function testBodyCellErrorNamesColumnAndRow(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class)
            ->add('[date]', DateTimeType::class)
            ->getTable();

        try {
            $this->tableViewFactory->create($table, [['date' => null], ['date' => 'foo']]);
            $this->fail('No exception thrown.');
        } catch (CellException $e) {
            $this->assertSame('[date]', $e->column);
            $this->assertSame(DateTimeType::class, $e->columnType);
            $this->assertSame(1, $e->row);
            $this->assertInstanceOf(UnexpectedTypeException::class, $e->getPrevious());
            $this->assertSame(\sprintf('Could not build the cell of column "[date]" (%s) in row "1": Could not build cell view for value of type "string". Expected value of type "DateTimeInterface".', DateTimeType::class), $e->getMessage());
        }
    }

    public function testRowIsTheKeyOfTheIterable(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class)
            ->add('[date]', DateTimeType::class)
            ->getTable();

        try {
            $this->tableViewFactory->create($table, ['first' => ['date' => 'foo']]);
            $this->fail('No exception thrown.');
        } catch (CellException $e) {
            $this->assertSame('first', $e->row);
        }
    }

    public function testRowKeyThatIsNoStringOrIntIsNamedByItsType(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class)
            ->add('[date]', DateTimeType::class)
            ->getTable();

        $rows = static function (): \Generator {
            yield new \stdClass() => ['date' => 'foo'];
        };

        try {
            $this->tableViewFactory->create($table, $rows());
            $this->fail('No exception thrown.');
        } catch (CellException $e) {
            $this->assertSame('stdClass', $e->row);
            $this->assertInstanceOf(UnexpectedTypeException::class, $e->getPrevious());
        }
    }

    public function testHeadCellError(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class)
            ->add('name', TextType::class, ['foo' => 'bar'])
            ->getTable();

        try {
            $this->tableViewFactory->create($table, []);
            $this->fail('No exception thrown.');
        } catch (CellException $e) {
            $this->assertSame('name', $e->column);
            $this->assertNull($e->row);
            $this->assertInstanceOf(UndefinedOptionsException::class, $e->getPrevious());
            $this->assertStringStartsWith(\sprintf('Could not build the cell of column "name" (%s) in the head or foot: ', TextType::class), $e->getMessage());
        }
    }

    public function testNestedTableErrorShowsWholePath(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class)
            ->add('[children]', TableColumnType::class, ['table_type' => TableType::class])
            ->getTable();

        try {
            $this->tableViewFactory->create($table, [['children' => 'foo']]);
            $this->fail('No exception thrown.');
        } catch (CellException $e) {
            $this->assertInstanceOf(UnexpectedTypeException::class, $e->getPrevious());
            $this->assertStringStartsWith(\sprintf('Could not build the cell of column "[children]" (%s) in row "0": ', TableColumnType::class), $e->getMessage());
        }
    }

    public function testNestedTableCellErrorIsWrappedTwice(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class)
            ->add('[children]', TableColumnType::class, ['table_type' => 'dates'])
            ->getTable();

        try {
            $this->tableViewFactory->create($table, [['children' => [['date' => 'foo']]]]);
            $this->fail('No exception thrown.');
        } catch (CellException $e) {
            $this->assertSame('[children]', $e->column);
            $this->assertSame(0, $e->row);

            $inner = $e->getPrevious();
            $this->assertInstanceOf(CellException::class, $inner);
            $this->assertSame('[date]', $inner->column);
            $this->assertInstanceOf(\InvalidArgumentException::class, $inner->getPrevious());

            $this->assertSame(\sprintf('Could not build the cell of column "[children]" (%s) in row "0": Could not build the cell of column "[date]" (%s) in row "0": Could not build cell view for value of type "string". Expected value of type "DateTimeInterface".', TableColumnType::class, DateTimeType::class), $e->getMessage());
        }
    }

    public function testOptionsAreResolvedOncePerColumn(): void
    {
        $columnType = new class extends AbstractColumnType {
            public int $resolved = 0;

            public function configureOptions(OptionsResolver $resolver): void
            {
                $resolver->setNormalizer('label', function (Options $options, mixed $value): mixed {
                    ++$this->resolved;

                    return $value;
                });
            }
        };

        $table = $this->tableFactory->createBuilder(TableType::class, ['foot' => true])
            ->add('[name]', $columnType::class)
            ->getTable();

        $view = $this->createTableViewFactory($columnType)->create($table, [['name' => 'a'], ['name' => 'b'], ['name' => 'c']]);

        $this->assertSame([['a'], ['b'], ['c']], self::rowValues($view->vars['body']));
        $this->assertSame(1, $columnType->resolved);
    }

    public function testOptionsResolverIsBuiltOncePerColumnType(): void
    {
        $parentType = new class extends AbstractColumnType {
            public int $configured = 0;

            public function configureOptions(OptionsResolver $resolver): void
            {
                ++$this->configured;
                $resolver->setDefault('suffix', '!');
            }
        };

        $childType = new class extends AbstractColumnType {
            public string $parent = '';

            public int $configured = 0;

            public function configureOptions(OptionsResolver $resolver): void
            {
                ++$this->configured;
            }

            public function getParent(): string
            {
                return $this->parent;
            }

            /**
             * @param array{suffix: string, ...<string, mixed>} $options
             */
            public function transformData(mixed $data, array $options, CellContext $context): string
            {
                \assert(\is_string($data));

                return $data.$options['suffix'];
            }
        };
        $childType->parent = $parentType::class;

        $tableViewFactory = Tables::createTableFactoryBuilder()
            ->addColumnTypes([$parentType, $childType])
            ->getTableViewFactory();

        $table = $this->tableFactory->createBuilder(TableType::class, ['foot' => true])
            ->add('[name]', $childType::class)
            ->add('[tags]', CollectionType::class, ['entry_type' => $childType::class])
            ->getTable();

        $rows = [['name' => 'a', 'tags' => ['x', 'y']], ['name' => 'b', 'tags' => ['z']]];

        // Two tables share the registry and thereby the resolver
        $tableViewFactory->create($table, $rows);
        $view = $tableViewFactory->create($table, $rows);

        $this->assertSame([['a!', ['x!', 'y!']], ['b!', ['z!']]], \array_map(
            static fn (RowView $row): array => [$row[0]->vars['value'], self::cellValues($row[1]->vars['value'])],
            $view->vars['body'],
        ));
        $this->assertSame(1, $parentType->configured);
        $this->assertSame(1, $childType->configured);
    }

    public function testBlockPrefixIsComputedOncePerColumnType(): void
    {
        $columnType = new class extends AbstractColumnType {
            public int $calls = 0;

            public function getBlockPrefix(): string
            {
                ++$this->calls;

                return 'counted';
            }
        };

        $table = $this->tableFactory->createBuilder(TableType::class)
            ->add('[name]', $columnType::class)
            ->add('[tags]', CollectionType::class, ['entry_type' => $columnType::class])
            ->getTable();

        $view = $this->createTableViewFactory($columnType)->create($table, [
            ['name' => 'a', 'tags' => ['x', 'y']],
            ['name' => 'b', 'tags' => ['z']],
        ]);

        $rows = $view->vars['body'];
        $this->assertSame(['counted', 'column'], $rows[1][0]->vars['block_prefixes']);
        $this->assertSame(['counted', 'column'], self::cells($rows[1][1]->vars['value'])[0]->vars['block_prefixes']);
        $this->assertSame(1, $columnType->calls);
    }

    public function testInvalidOptionsThrowWithoutRows(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['head' => false])
            ->add('name', TextType::class, ['foo' => 'bar'])
            ->getTable();

        try {
            $this->tableViewFactory->create($table, []);
            $this->fail('No exception thrown.');
        } catch (CellException $e) {
            $this->assertSame('name', $e->column);
            $this->assertNull($e->row);
            $this->assertInstanceOf(UndefinedOptionsException::class, $e->getPrevious());
        }
    }

    private function createTableViewFactory(AbstractColumnType $columnType): TableViewFactoryInterface
    {
        return Tables::createTableFactoryBuilder()
            ->addColumnType($columnType)
            ->getTableViewFactory();
    }

    protected function getTableTypes(): array
    {
        return [
            'dates' => new class extends AbstractTableType {
                public function buildTable(TableBuilder $builder, array $options): void
                {
                    $builder->add('[date]', DateTimeType::class);
                }
            },
        ];
    }

    public function testRowAttrArrayIsAppliedToBodyRows(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['row_attr' => ['class' => 'row']])
            ->add('[name]', TextType::class)
            ->getTable();

        $view = $this->tableViewFactory->create($table, [['name' => 'a'], ['name' => 'b']]);

        $this->assertSame([['class' => 'row'], ['class' => 'row']], \array_map(static fn (RowView $row): array => $row->vars['attr'], $view->vars['body']));
        $this->assertSame([], $view->vars['head'][0]->vars['attr']);
    }

    public function testRowAttrCallableReceivesRowAndKey(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, [
            'row_attr' => static fn (array $row, string $key): array => ['data-key' => $key, 'data-name' => $row['name']],
        ])
            ->add('[name]', TextType::class)
            ->getTable();

        $view = $this->tableViewFactory->create($table, ['x' => ['name' => 'a'], 'y' => ['name' => 'b']]);

        $this->assertSame(
            [['data-key' => 'x', 'data-name' => 'a'], ['data-key' => 'y', 'data-name' => 'b']],
            \array_map(static fn (RowView $row): array => $row->vars['attr'], $view->vars['body']),
        );
    }

    public function testRowAttrArrayCallable(): void
    {
        $rowAttr = new class {
            /**
             * @return array<string, string>
             */
            public function attr(mixed $row, string $key): array
            {
                return ['data-key' => $key];
            }
        };

        $table = $this->tableFactory->createBuilder(TableType::class, ['row_attr' => [$rowAttr, 'attr']])
            ->add('[name]', TextType::class)
            ->getTable();

        $view = $this->tableViewFactory->create($table, ['x' => ['name' => 'a']]);

        $this->assertSame(['data-key' => 'x'], $view->vars['body'][0]->vars['attr']);
    }

    public function testRowAttrCallableMustReturnArray(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['row_attr' => static fn (): string => 'foo'])
            ->add('[name]', TextType::class)
            ->getTable();

        $this->expectException(UnexpectedTypeException::class);
        $this->expectExceptionMessageIs('The "row_attr" callable must return an array, "string" returned for the row "0".');

        $this->tableViewFactory->create($table, [['name' => 'a']]);
    }

    public function testRowAttrOfNestedTable(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class)
            ->add('[children]', TableColumnType::class, ['table_type' => TableType::class, 'table_options' => ['row_attr' => ['class' => 'nested']]])
            ->getTable();

        $view = $this->tableViewFactory->create($table, [['children' => [[]]]]);

        $this->assertSame([], $view->vars['body'][0]->vars['attr']);
        $nested = $view->vars['body'][0][0]->vars['value'];
        $this->assertInstanceOf(TableView::class, $nested);
        $this->assertSame(['class' => 'nested'], $nested->vars['body'][0]->vars['attr']);
    }

    public function testColumnsCountsColumnsWithoutHead(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['head' => false])
            ->add('[a]', TextType::class)
            ->add('[b]', TextType::class)
            ->getTable();

        $this->assertSame(2, $this->tableViewFactory->create($table, [])->vars['columns']);
    }

    public function testEmptyMessageIsTranslated(): void
    {
        $table = $this->tableFactory->create(TableType::class, ['empty_message' => new TranslatableLabel('table.empty', 'tables')]);

        $view = Tables::createTableFactoryBuilder()->setTranslator(new Translator())->getTableViewFactory()->create($table, []);

        $this->assertSame('table.empty (tables, en)', $view->vars['empty_message']);
    }

    public function testTranslatableEmptyMessageWithoutTranslator(): void
    {
        $table = $this->tableFactory->create(TableType::class, ['empty_message' => new TranslatableLabel('table.empty')]);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs(\sprintf('The empty message of the table is translatable, but no translator is configured. Install "symfony/translation-contracts" and pass a translator to the "%s" (e.g. with "%s::setTranslator()").', CellViewFactory::class, TableFactoryBuilder::class));

        Tables::createTableFactoryBuilder()->getTableViewFactory()->create($table, []);
    }
}
