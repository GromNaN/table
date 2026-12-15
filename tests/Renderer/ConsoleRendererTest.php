<?php

namespace MichaelKaefer\Table\Tests\Renderer;

use MichaelKaefer\Table\CellView;
use MichaelKaefer\Table\ColumnType;
use MichaelKaefer\Table\Exception\InvalidArgumentException;
use MichaelKaefer\Table\Exception\UnexpectedTypeException;
use MichaelKaefer\Table\Renderer\ConsoleRenderer;
use MichaelKaefer\Table\RowView;
use MichaelKaefer\Table\TableConfig;
use MichaelKaefer\Table\TableType\TableType;
use MichaelKaefer\Table\TableView;
use MichaelKaefer\Table\Test\TableIntegrationTestCase;
use MichaelKaefer\Table\Tests\Fixture\Event;
use MichaelKaefer\Table\Tests\Fixture\EventRegistration;
use MichaelKaefer\Table\Tests\Fixture\Person;
use MichaelKaefer\Table\Tests\Fixture\PersonCountry;
use MichaelKaefer\Table\Tests\Fixture\PersonCountryTag;
use MichaelKaefer\Table\Tests\Fixture\TableType\EventRegistrationsTableType;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Console\Output\BufferedOutput;

final class ConsoleRendererTest extends TableIntegrationTestCase
{
    /**
     * @param array{0: string, 1?: string|null, 2?: array<string, mixed>} $column   The arguments of TableBuilder::add()
     * @param iterable<mixed>                                             $iterable
     */
    #[DataProvider('column')]
    public function testColumn(array $column, iterable $iterable, string $expected): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['head' => false])
            ->add(...$column)
            ->getTable();

        $this->assertSame($expected, $this->render($table, $iterable, 'compact'));
    }

    public static function column(): \Generator
    {
        yield 'text' => [
            ['name', ColumnType\TextType::class, []],
            [new Person(name: 'foo')],
            "foo \n",
        ];
        yield 'formatter tags are escaped' => [
            ['name', ColumnType\TextType::class, []],
            [new Person(name: '<info>foo</info> & bar')],
            "<info>foo</info> & bar \n",
        ];
        yield 'trailing backslash' => [
            ['name', ColumnType\TextType::class, []],
            [new Person(name: 'foo\\')],
            "foo\\ \n",
        ];
        yield 'object with __toString' => [
            ['country', ColumnType\TextType::class, []],
            [new Person(country: new PersonCountry(name: 'foo'))],
            "foo \n",
        ];
        yield 'boolean' => [
            ['active', ColumnType\BooleanType::class, []],
            [new Person(active: true)],
            "1 \n",
        ];
        yield 'attr is ignored' => [
            ['name', ColumnType\TextType::class, ['attr' => ['class' => 'foo']]],
            [new Person(name: 'foo')],
            "foo \n",
        ];
        yield 'collection' => [
            ['country.tags', ColumnType\CollectionType::class, []],
            [
                new Person(country: new PersonCountry(tags: [
                    new PersonCountryTag(name: 'foo'),
                    new PersonCountryTag(name: '<bar>'),
                ])),
            ],
            "foo, <bar> \n",
        ];
    }

    public function testHeadBodyAndFoot(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['foot' => true])
            ->add('name', ColumnType\TextType::class, ['label' => 'Name'])
            ->add('active', ColumnType\BooleanType::class, ['label' => '<Active>'])
            ->getTable();

        $expected = <<<'TABLE'
            +------+----------+
            | Name | <Active> |
            +------+----------+
            | foo  | 1        |
            | bar  | 0        |
            +------+----------+
            | Name | <Active> |
            +------+----------+

            TABLE;

        $this->assertSame($expected, $this->render($table, [new Person(name: 'foo', active: true), new Person(name: 'bar', active: false)]));
    }

    public function testMultiLineValue(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class)
            ->add('name', ColumnType\TextType::class, ['label' => 'Name'])
            ->getTable();

        $expected = <<<'TABLE'
            +------+
            | Name |
            +------+
            | foo  |
            | bar  |
            +------+

            TABLE;

        $this->assertSame($expected, $this->render($table, [new Person(name: "foo\nbar")]));
    }

    public function testNestedTable(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class)
            ->add('registrations', ColumnType\TableType::class, ['label' => 'Registrations', 'table_type' => EventRegistrationsTableType::class])
            ->getTable();

        $expected = <<<'TABLE'
            +--------------------------+
            | Registrations            |
            +--------------------------+
            | +----+-----------------+ |
            | | id | name            | |
            | +----+-----------------+ |
            | | 1  | registration1   | |
            | | 2  | <registration2> | |
            | +----+-----------------+ |
            +--------------------------+

            TABLE;

        $this->assertSame($expected, $this->render($table, [
            new Event(registrations: [
                new EventRegistration(1, 'registration1'),
                new EventRegistration(2, '<registration2>'),
            ]),
        ]));
    }

    public function testEmptyBody(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class)
            ->add('name', ColumnType\TextType::class, ['label' => 'Name'])
            ->getTable();

        $this->assertSame("+------+\n| Name |\n+------+\n", $this->render($table, []));
    }

    public function testEmptyMessageSpansAllColumns(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['empty_message' => 'No <rows> found'])
            ->add('name', ColumnType\TextType::class, ['label' => 'Name'])
            ->add('id', ColumnType\TextType::class, ['label' => 'Id'])
            ->getTable();

        $expected = <<<'TABLE'
            +----------+---------+
            | Name     | Id      |
            +----------+---------+
            | No <rows> found    |
            +--------------------+

            TABLE;

        $this->assertSame($expected, $this->render($table, []));
    }

    public function testEmptyCells(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['head' => false])
            ->add('[name]', ColumnType\TextType::class, ['empty_value' => '-'])
            ->add('[tags]', ColumnType\CollectionType::class)
            ->getTable();

        $this->assertSame("-  \n", $this->render($table, [['name' => null, 'tags' => null]], 'compact'));
    }

    public function testHeadCellsInBodyAreBold(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['head' => false])
            ->add('name', ColumnType\TextType::class, ['head' => true])
            ->getTable();

        $this->assertSame("\e[1mfoo\e[22m \n", new ConsoleRenderer('compact', true)->render($this->tableViewFactory->create($table, [new Person(name: 'foo')])));
    }

    public function testWithoutHeadAndEmptyBodyRendersNothing(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['head' => false])
            ->add('name', ColumnType\TextType::class)
            ->getTable();

        $this->assertSame('', $this->render($table, []));
    }

    public function testWithoutColumnsRendersNothing(): void
    {
        $this->assertSame('', $this->render($this->tableFactory->create(TableType::class), [new Person(name: 'foo')]));
    }

    public function testCreateTableRendersToOutput(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class)
            ->add('name', ColumnType\TextType::class, ['label' => 'Name'])
            ->getTable();
        $output = new BufferedOutput();

        new ConsoleRenderer()->createTable($this->tableViewFactory->create($table, [new Person(name: 'foo')]), $output)
            ->setStyle('box')
            ->render();

        $this->assertSame("┌──────┐\n│ Name │\n├──────┤\n│ foo  │\n└──────┘\n", $output->fetch());
    }

    public function testThemesAreNotSupported(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(\sprintf('The "%s" does not support themes.', ConsoleRenderer::class));

        new ConsoleRenderer()->render(new TableView(), []);
    }

    public function testUnexpectedValueType(): void
    {
        $view = new TableView([
            'columns' => 1,
            'body' => [new RowView([new CellView(['value' => new \stdClass()])])],
        ]);

        $this->expectException(UnexpectedTypeException::class);
        $this->expectExceptionMessageIs('Could not render a cell value of type "stdClass". Expected a scalar, a Stringable, a TableView or an array of CellViews.');

        new ConsoleRenderer()->render($view);
    }

    /**
     * @param iterable<mixed> $iterable
     */
    private function render(TableConfig $table, iterable $iterable, string $style = 'default'): string
    {
        return new ConsoleRenderer($style)->render($this->tableViewFactory->create($table, $iterable));
    }
}
