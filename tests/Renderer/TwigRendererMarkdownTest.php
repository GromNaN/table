<?php

namespace MichaelKaefer\Table\Tests\Renderer;

use MichaelKaefer\Table\ColumnType;
use MichaelKaefer\Table\Renderer\TwigRenderer;
use MichaelKaefer\Table\TableConfig;
use MichaelKaefer\Table\TableType\TableType;
use MichaelKaefer\Table\Test\TableIntegrationTestCase;
use MichaelKaefer\Table\Tests\Fixture\Event;
use MichaelKaefer\Table\Tests\Fixture\EventRegistration;
use MichaelKaefer\Table\Tests\Fixture\Person;
use MichaelKaefer\Table\Tests\Fixture\PersonCountry;
use MichaelKaefer\Table\Tests\Fixture\PersonCountryTag;
use MichaelKaefer\Table\Tests\Fixture\Room;
use MichaelKaefer\Table\Tests\Fixture\RoomDesk;
use MichaelKaefer\Table\Tests\Fixture\RoomDeskScreen;
use MichaelKaefer\Table\Tests\Fixture\TableType\EventRegistrationsTableType;
use MichaelKaefer\Table\Twig\TableExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\PropertyAccess\PropertyPath;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

final class TwigRendererMarkdownTest extends TableIntegrationTestCase
{
    private const array THEMES = ['@MichaelKaeferTable/table.md.twig'];

    private Environment $twig;

    protected function setUp(): void
    {
        parent::setUp();

        $loader = new FilesystemLoader([__DIR__.'/../Fixture']);
        $loader->addPath(__DIR__.'/../../templates/', 'MichaelKaeferTable');

        $this->twig = new Environment($loader, [
            'strict_variables' => true,
            'debug' => true,
            'cache' => false,
        ]);
    }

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

        $this->assertMarkdown("|   |\n| --- |\n| $expected |\n", $table, $iterable);
    }

    public static function column(): \Generator
    {
        yield 'text' => [
            ['name', ColumnType\TextType::class, []],
            [new Person(name: 'foo')],
            'foo',
        ];
        yield 'text is html escaped' => [
            ['name', ColumnType\TextType::class, []],
            [new Person(name: '<b>foo</b> & bar')],
            '&lt;b&gt;foo&lt;/b&gt; &amp; bar',
        ];
        yield 'pipe is escaped' => [
            ['name', ColumnType\TextType::class, []],
            [new Person(name: 'foo | bar')],
            'foo \| bar',
        ];
        yield 'line breaks are replaced' => [
            ['name', ColumnType\TextType::class, []],
            [new Person(name: "foo\nbar\r\nbaz\rqux")],
            'foo<br>bar<br>baz<br>qux',
        ];
        yield 'object with __toString' => [
            ['country', ColumnType\TextType::class, []],
            [new Person(country: new PersonCountry(name: 'foo'))],
            'foo',
        ];
        yield 'boolean falls back to text block' => [
            ['active', ColumnType\BooleanType::class, []],
            [new Person(active: true)],
            '1',
        ];
        yield 'type without theme block falls back to column block' => [
            ['name', ColumnType\ColumnType::class, []],
            [new Person(name: 'foo')],
            'foo',
        ];
        yield 'attr is ignored' => [
            ['name', ColumnType\TextType::class, ['attr' => ['class' => 'foo']]],
            [new Person(name: 'foo')],
            'foo',
        ];
        yield 'collection' => [
            ['country.tags', ColumnType\CollectionType::class, []],
            [
                new Person(country: new PersonCountry(tags: [
                    new PersonCountryTag(name: 'foo'),
                    new PersonCountryTag(name: 'bar'),
                ])),
            ],
            'foo, bar',
        ];
        yield 'collection with escaped values' => [
            ['country.tags', ColumnType\CollectionType::class, []],
            [
                new Person(country: new PersonCountry(tags: [
                    new PersonCountryTag(name: 'a|b'),
                    new PersonCountryTag(name: '<c>'),
                ])),
            ],
            'a\|b, &lt;c&gt;',
        ];
        yield 'nested collection' => [
            ['desks', ColumnType\CollectionType::class, [
                'entry_type' => ColumnType\CollectionType::class,
                'entry_options' => [
                    'property_path' => new PropertyPath('screens'),
                    'entry_type' => ColumnType\TextType::class,
                ],
            ]],
            [
                new Room(desks: [
                    new RoomDesk(screens: [new RoomDeskScreen(1, 'screen1'), new RoomDeskScreen(2, 'screen2')]),
                    new RoomDesk(screens: [new RoomDeskScreen(3, 'screen3')]),
                ]),
            ],
            'screen1, screen2, screen3',
        ];
        yield 'nested table is flattened' => [
            ['registrations', ColumnType\TableType::class, ['table_type' => EventRegistrationsTableType::class]],
            [
                new Event(registrations: [
                    new EventRegistration(1, 'registration1'),
                    new EventRegistration(2, 'registration2'),
                ]),
            ],
            '1, registration1; 2, registration2',
        ];
    }

    public function testHeadAndBody(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['attr' => ['class' => 'foo'], 'head_attr' => ['class' => 'bar']])
            ->add('name', ColumnType\TextType::class, ['label' => 'Name', 'label_attr' => ['class' => 'baz']])
            ->add('active', ColumnType\BooleanType::class, ['label' => 'Active | <yes>'])
            ->getTable();

        $expected = <<<MARKDOWN
            | Name | Active \| &lt;yes&gt; |
            | --- | --- |
            | foo | 1 |
            | bar | 0 |

            MARKDOWN;

        $this->assertMarkdown($expected, $table, [new Person(name: 'foo', active: true), new Person(name: 'bar', active: false)]);
    }

    public function testEmptyBody(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class)
            ->add('name', ColumnType\TextType::class, ['label' => 'Name'])
            ->getTable();

        $this->assertMarkdown("| Name |\n| --- |\n", $table, []);
    }

    public function testEmptyMessage(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['empty_message' => "No | <rows>\nfound"])
            ->add('name', ColumnType\TextType::class, ['label' => 'Name'])
            ->add('active', ColumnType\BooleanType::class, ['label' => 'Active'])
            ->add('id', ColumnType\TextType::class, ['label' => 'Id'])
            ->getTable();

        $this->assertMarkdown("| Name | Active | Id |\n| --- | --- | --- |\n| No \\| &lt;rows&gt;<br>found |  |  |\n", $table, []);
    }

    public function testEmptyMessageWithOneColumn(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['empty_message' => 'No rows'])
            ->add('name', ColumnType\TextType::class, ['label' => 'Name'])
            ->getTable();

        $this->assertMarkdown("| Name |\n| --- |\n| No rows |\n", $table, []);
    }

    public function testEmptyMessageWithoutHead(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['head' => false, 'empty_message' => 'No rows'])
            ->add('name', ColumnType\TextType::class)
            ->add('active', ColumnType\BooleanType::class)
            ->getTable();

        $this->assertMarkdown("|   |   |\n| --- | --- |\n| No rows |  |\n", $table, []);
    }

    public function testEmptyCells(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class)
            ->add('[name]', ColumnType\TextType::class, ['label' => 'Name', 'empty_value' => '-'])
            ->add('[tags]', ColumnType\CollectionType::class, ['label' => 'Tags'])
            ->getTable();

        $this->assertMarkdown("| Name | Tags |\n| --- | --- |\n| - |  |\n", $table, [['name' => null, 'tags' => null]]);
    }

    public function testFootIsAppendedAsRow(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['foot' => true])
            ->add('name', ColumnType\TextType::class, ['label' => 'Name'])
            ->getTable();

        $this->assertMarkdown("| Name |\n| --- |\n| foo |\n| Name |\n", $table, [new Person(name: 'foo')]);
    }

    public function testWithoutHeadAndEmptyBodyRendersNothing(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['head' => false])
            ->add('name', ColumnType\TextType::class, [])
            ->getTable();

        $this->assertMarkdown('', $table, []);
    }

    public function testWithoutColumnsRendersNothing(): void
    {
        $table = $this->tableFactory->create(TableType::class);

        $this->assertMarkdown('', $table, [new Person(name: 'foo')]);
    }

    public function testRowAttrIsIgnored(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['row_attr' => ['class' => 'row']])
            ->add('name', ColumnType\TextType::class, ['label' => 'Name'])
            ->getTable();

        $this->assertMarkdown("| Name |\n| --- |\n| foo |\n", $table, [new Person(name: 'foo')]);
    }

    public function testCustomThemeUsingMarkdownTheme(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class)
            ->add('name', ColumnType\TextType::class, ['label' => 'Name'])
            ->getTable();

        $this->assertMarkdown("| _Name_ |\n| --- |\n| **foo** |\n", $table, [new Person(name: 'foo')], ['custom_theme.md.twig']);
    }

    public function testThemesCanBePassedToTableFunction(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class)
            ->add('name', ColumnType\TextType::class, ['label' => 'Name'])
            ->getTable();
        $view = $this->tableViewFactory->create($table, [new Person(name: 'foo')]);

        $this->twig->addExtension(new TableExtension(new TwigRenderer($this->twig, ['@MichaelKaeferTable/table.html.twig'])));
        $template = $this->twig->createTemplate("{{ table(table, ['@MichaelKaeferTable/table.md.twig']) }}");

        $this->assertSame("| Name |\n| --- |\n| foo |\n", $template->render(['table' => $view]));
    }

    /**
     * @param iterable<mixed>    $iterable
     * @param array<int, string> $themes
     */
    private function assertMarkdown(string $expected, TableConfig $table, iterable $iterable, array $themes = self::THEMES): void
    {
        $markdown = new TwigRenderer($this->twig, $themes)->render($this->tableViewFactory->create($table, $iterable));

        $this->assertSame($expected, $markdown);
    }
}
