<?php

namespace MichaelKaefer\Table\Tests\Renderer;

use MichaelKaefer\Table\ColumnType;
use MichaelKaefer\Table\Renderer\TwigRenderer;
use MichaelKaefer\Table\TableConfig;
use MichaelKaefer\Table\TableType\DataClassType;
use MichaelKaefer\Table\TableType\TableType;
use MichaelKaefer\Table\Test\TableIntegrationTestCase;
use MichaelKaefer\Table\Tests\Fixture\ColumnType\LinkType;
use MichaelKaefer\Table\Tests\Fixture\ColumnType\SortableExtension;
use MichaelKaefer\Table\Tests\Fixture\Event;
use MichaelKaefer\Table\Tests\Fixture\EventRegistration;
use MichaelKaefer\Table\Tests\Fixture\Page;
use MichaelKaefer\Table\Tests\Fixture\Person;
use MichaelKaefer\Table\Tests\Fixture\PersonCountry;
use MichaelKaefer\Table\Tests\Fixture\PersonCountryTag;
use MichaelKaefer\Table\Tests\Fixture\Room;
use MichaelKaefer\Table\Tests\Fixture\RoomDesk;
use MichaelKaefer\Table\Tests\Fixture\RoomDeskScreen;
use MichaelKaefer\Table\Tests\Fixture\TableType\EventRegistrationsTableType;
use MichaelKaefer\Table\Tests\Fixture\TableType\LinkTableTypeExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\PropertyAccess\PropertyPath;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

final class TwigRendererTest extends TableIntegrationTestCase
{
    private const array THEMES = [
        'custom_theme_with_link_block.html.twig',
        'table.html.twig',
    ];

    private Environment $twig;

    protected function setUp(): void
    {
        parent::setUp();

        $loader = new FilesystemLoader([
            __DIR__.'/../Fixture',
            __DIR__.'/../../templates/',
        ]);
        $loader->addPath(__DIR__.'/../../templates/', 'MichaelKaeferTable');

        $this->twig = new Environment($loader, [
            'strict_variables' => true,
            'debug' => true,
            'cache' => false,
        ]);
    }

    protected function getTableTypes(): array
    {
        return [
            Page::class => new DataClassType(Page::class, [
                'id' => [ColumnType\TextType::class, []],
                'name' => [ColumnType\TextType::class, []],
                'pageCategories' => [ColumnType\CollectionType::class, []],
            ], []),
        ];
    }

    protected function getColumnTypeExtensions(): array
    {
        return [new SortableExtension()];
    }

    protected function getTableTypeExtensions(): array
    {
        return [new LinkTableTypeExtension()];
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

        $expected = <<<HTML
            <table>
                <tbody>
                    <tr>
                        $expected
                    </tr>
                </tbody>
            </table>
            HTML;

        $this->assertTable($expected, $table, $iterable);
    }

    public static function column(): \Generator
    {
        yield 'text' => [
            ['name', ColumnType\TextType::class, []],
            [new Person(name: 'foo')],
            '<td>foo</td>',
        ];
        yield 'text is escaped' => [
            ['name', ColumnType\TextType::class, []],
            [new Person(name: '<b>foo</b>')],
            '<td>&lt;b&gt;foo&lt;/b&gt;</td>',
        ];
        yield 'object with __toString' => [
            ['country', ColumnType\TextType::class, []],
            [new Person(country: new PersonCountry(name: 'foo'))],
            '<td>foo</td>',
        ];
        yield 'boolean falls back to text block' => [
            ['active', ColumnType\BooleanType::class, []],
            [new Person(active: true)],
            '<td>1</td>',
        ];
        yield 'type without theme block falls back to column block' => [
            ['name', ColumnType\ColumnType::class, []],
            [new Person(name: 'foo')],
            '<td>foo</td>',
        ];
        yield 'cell attr' => [
            ['name', ColumnType\TextType::class, ['attr' => ['class' => 'foo', 'hidden' => true, 'disabled' => false]]],
            [new Person(name: 'foo')],
            '<td class="foo" hidden="hidden">foo</td>',
        ];
        yield 'cell attr is escaped' => [
            ['name', ColumnType\TextType::class, ['attr' => ['title' => '"foo"']]],
            [new Person(name: 'foo')],
            '<td title="&quot;foo&quot;">foo</td>',
        ];
        yield 'head cell in body' => [
            ['name', ColumnType\TextType::class, ['head' => true]],
            [new Person(name: 'foo')],
            '<th>foo</th>',
        ];
        yield 'empty collection' => [
            ['country.tags', ColumnType\CollectionType::class, []],
            [
                new Person(country: new PersonCountry(tags: [])),
            ],
            '<td></td>',
        ];
        yield 'collection' => [
            ['country.tags', ColumnType\CollectionType::class, []],
            [
                new Person(country: new PersonCountry(tags: [
                    new PersonCountryTag(name: 'foo'),
                    new PersonCountryTag(name: 'bar'),
                ])),
            ],
            '<td>foo,&nbsp;bar</td>',
        ];
        yield 'collection with entry options' => [
            ['country.tags', ColumnType\CollectionType::class, [
                'entry_type' => ColumnType\TextType::class,
                'entry_options' => [
                    'property_path' => new PropertyPath('id'),
                ],
            ]],
            [
                new Person(country: new PersonCountry(tags: [
                    new PersonCountryTag(id: 1),
                    new PersonCountryTag(id: 2),
                ])),
            ],
            '<td>1,&nbsp;2</td>',
        ];
        yield 'collection of arrays' => [
            ['[country][tags]', ColumnType\CollectionType::class, [
                'entry_type' => ColumnType\TextType::class,
                'entry_options' => [
                    'property_path' => new PropertyPath('[id]'),
                ],
            ]],
            [
                ['country' => ['tags' => [['id' => 1], ['id' => 2]]]],
            ],
            '<td>1,&nbsp;2</td>',
        ];
        yield 'collection of objects' => [
            ['desks', ColumnType\CollectionType::class, []],
            [
                new Room(desks: [new RoomDesk(name: 'desk1'), new RoomDesk(name: 'desk2')]),
            ],
            '<td>desk1,&nbsp;desk2</td>',
        ];
        yield 'collection with index in property path' => [
            ['desks[1].screens', ColumnType\CollectionType::class, []],
            [
                new Room(desks: [
                    new RoomDesk(screens: [
                        new RoomDeskScreen(name: 'screen1'),
                        new RoomDeskScreen(name: 'screen2'),
                    ]),
                    new RoomDesk(screens: [
                        new RoomDeskScreen(name: 'screen3'),
                        new RoomDeskScreen(name: 'screen4'),
                    ]),
                ]),
            ],
            '<td>screen3,&nbsp;screen4</td>',
        ];
        yield 'collection with custom entry type and theme block' => [
            ['desks[1].screens', ColumnType\CollectionType::class, ['entry_type' => LinkType::class]],
            [
                new Room(desks: [
                    new RoomDesk(screens: [
                        new RoomDeskScreen(1, 'screen1'),
                        new RoomDeskScreen(2, 'screen2'),
                    ]),
                    new RoomDesk(screens: [
                        new RoomDeskScreen(3, 'screen3'),
                        new RoomDeskScreen(4, 'screen4'),
                    ]),
                ]),
            ],
            '<td><a href="book/3">screen3</a>,&nbsp;<a href="book/4">screen4</a></td>',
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
                    new RoomDesk(screens: [
                        new RoomDeskScreen(1, 'screen1'),
                        new RoomDeskScreen(2, 'screen2'),
                    ]),
                    new RoomDesk(screens: [
                        new RoomDeskScreen(3, 'screen3'),
                        new RoomDeskScreen(4, 'screen4'),
                    ]),
                ]),
            ],
            '<td>screen1,&nbsp;screen2,&nbsp;screen3,&nbsp;screen4</td>',
        ];
        yield 'nested table' => [
            ['registrations', ColumnType\TableType::class, ['table_type' => EventRegistrationsTableType::class]],
            [
                new Event(registrations: [
                    new EventRegistration(1, 'registration1'),
                    new EventRegistration(2, 'registration2'),
                ]),
            ],
            self::minifyHtml(<<<HTML
                <td>
                    <table>
                        <thead>
                            <tr>
                                <th>id</th>
                                <th>name</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>1</td>
                                <td>registration1</td>
                            </tr>
                            <tr>
                                <td>2</td>
                                <td>registration2</td>
                            </tr>
                        </tbody>
                    </table>
                </td>
                HTML),
        ];
    }

    public function testDataClassTypeWithExtension(): void
    {
        $table = $this->tableFactory->create(Page::class);

        $expected = <<<HTML
            <table>
                <thead>
                    <tr>
                        <th>id</th>
                        <th>name</th>
                        <th>pageCategories</th>
                        <th>link_from_extension</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>1</td>
                        <td>Page 1</td>
                        <td></td>
                        <td><a href="book/1" target="_blank">Page 1</a></td>
                    </tr>
                </tbody>
            </table>
            HTML;

        $this->assertTable($expected, $table, [new Page(1, 'Page 1')]);
    }

    public function testEmptyBody(): void
    {
        $table = $this->tableFactory->create(Page::class);

        $expected = <<<HTML
            <table>
                <thead>
                    <tr>
                        <th>id</th>
                        <th>name</th>
                        <th>pageCategories</th>
                        <th>link_from_extension</th>
                    </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
            HTML;

        $this->assertTable($expected, $table, []);
    }

    public function testEmptyMessage(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['empty_message' => 'No <rows>'])
            ->add('name', ColumnType\TextType::class)
            ->add('active', ColumnType\BooleanType::class)
            ->getTable();

        $this->assertTable(
            '<table><thead><tr><th>name</th><th>active</th></tr></thead><tbody><tr><td colspan="2">No &lt;rows&gt;</td></tr></tbody></table>',
            $table,
            [],
        );
    }

    public function testEmptyMessageIsNotRenderedWithRows(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['head' => false, 'empty_message' => 'No rows'])
            ->add('name', ColumnType\TextType::class)
            ->getTable();

        $this->assertTable('<table><tbody><tr><td>foo</td></tr></tbody></table>', $table, [new Person(name: 'foo')]);
    }

    public function testEmptyTableBlockCanBeOverridden(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['head' => false])
            ->add('name', ColumnType\TextType::class)
            ->getTable();

        $this->assertTable(
            '<table><tbody><tr><td colspan="1" class="empty">Nothing found</td></tr></tbody></table>',
            $table,
            [],
            ['custom_theme.html.twig', 'table.html.twig'],
        );
    }

    public function testEmptyMessageOfNestedTable(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['head' => false])
            ->add('[children]', ColumnType\TableType::class, ['table_type' => EventRegistrationsTableType::class, 'table_options' => ['head' => false, 'empty_message' => 'none']])
            ->getTable();

        $this->assertTable(
            '<table><tbody><tr><td><table><tbody><tr><td colspan="2">none</td></tr></tbody></table></td></tr></tbody></table>',
            $table,
            [['children' => []]],
        );
    }

    public function testEmptyCellsAreRenderedWithEmptyCellBlock(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['head' => false])
            ->add('[name]', ColumnType\TextType::class, ['empty_value' => '-'])
            ->add('[tags]', ColumnType\CollectionType::class)
            ->add('[children]', ColumnType\TableType::class, ['table_type' => EventRegistrationsTableType::class, 'empty_value' => 'none'])
            ->getTable();

        // The block of the column type is not used: the span of text_cell in custom_theme.html.twig is missing
        $this->assertTable(
            '<table><tbody><tr><td>-</td><td></td><td>none</td></tr></tbody></table>',
            $table,
            [['name' => null, 'tags' => null, 'children' => null]],
            ['custom_theme.html.twig', 'table.html.twig'],
        );
    }

    public function testAttr(): void
    {
        $table = $this->tableFactory->create(Page::class, [
            'attr' => ['class' => 'attr'],
            'head_attr' => ['class' => 'head_attr'],
            'body_attr' => ['class' => 'body_attr'],
            'foot_attr' => ['class' => 'foot_attr'],
        ]);

        $expected = <<<HTML
            <table class="attr">
                <thead class="head_attr">
                    <tr>
                        <th>id</th>
                        <th>name</th>
                        <th>pageCategories</th>
                        <th>link_from_extension</th>
                    </tr>
                </thead>
                <tbody class="body_attr">
                </tbody>
            </table>
            HTML;

        $this->assertTable($expected, $table, []);
    }

    public function testRowAttr(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, [
            'head' => false,
            'row_attr' => static fn (Person $person): array => ['data-name' => $person->name, 'class' => null, 'hidden' => 'foo' === $person->name],
        ])
            ->add('name', ColumnType\TextType::class, [])
            ->getTable();

        $expected = <<<HTML
            <table>
                <tbody>
                    <tr data-name="foo" hidden="hidden"><td>foo</td></tr>
                    <tr data-name="&quot;bar&quot;"><td>&quot;bar&quot;</td></tr>
                </tbody>
            </table>
            HTML;

        $this->assertTable($expected, $table, [new Person(name: 'foo'), new Person(name: '"bar"')]);
    }

    public function testLabelAttr(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class)
            ->add('[price]', ColumnType\TextType::class, [
                'label' => 'Price',
                'attr' => ['class' => 'text-end'],
                'label_attr' => ['class' => 'text-end', 'data-sort' => 'price'],
            ])
            ->getTable();

        $expected = <<<HTML
            <table>
                <thead>
                    <tr>
                        <th class="text-end" data-sort="price">Price</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="text-end">12.50</td>
                    </tr>
                </tbody>
            </table>
            HTML;

        $this->assertTable($expected, $table, [['price' => '12.50']]);
    }

    public function testFoot(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['head' => false, 'foot' => true, 'foot_attr' => ['class' => 'foot_attr']])
            ->add('name', ColumnType\TextType::class, ['label' => 'Name', 'label_attr' => ['class' => 'label_attr']])
            ->getTable();

        $expected = <<<HTML
            <table>
                <tbody>
                    <tr>
                        <td>foo</td>
                    </tr>
                </tbody>
                <tfoot class="foot_attr">
                    <tr>
                        <th class="label_attr">Name</th>
                    </tr>
                </tfoot>
            </table>
            HTML;

        $this->assertTable($expected, $table, [new Person(name: 'foo')]);
    }

    public function testFirstThemeDefiningABlockWins(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['head' => false])
            ->add('name', ColumnType\TextType::class, [])
            ->getTable();

        $this->assertTable('<table><tbody><tr><td><span>foo</span></td></tr></tbody></table>', $table, [new Person(name: 'foo')], ['custom_theme.html.twig', 'table.html.twig']);
        $this->assertTable('<table><tbody><tr><td>foo</td></tr></tbody></table>', $table, [new Person(name: 'foo')], ['table.html.twig', 'custom_theme.html.twig']);
    }

    public function testThemeBlockOfParentBlockPrefix(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['head' => false])
            ->add('active', ColumnType\BooleanType::class, [])
            ->getTable();

        $this->assertTable('<table><tbody><tr><td><span>1</span></td></tr></tbody></table>', $table, [new Person(active: true)], ['custom_theme.html.twig', 'table.html.twig']);
    }

    public function testHeadAndFootBlocks(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['foot' => true])
            ->add('name', ColumnType\TextType::class, ['sortable' => true])
            ->add('active', ColumnType\BooleanType::class)
            ->getTable();

        $this->assertTable(
            '<table>'
            .'<thead><tr><th><a href="?sort=name">name</a></th><th><em>active</em></th></tr></thead>'
            .'<tbody><tr><td>foo</td><td>1</td></tr></tbody>'
            .'<tfoot><tr><th>name (sortable)</th><th>active</th></tr></tfoot>'
            .'</table>',
            $table,
            [new Person(name: 'foo', active: true)],
            ['custom_theme_with_head_blocks.html.twig', 'table.html.twig'],
        );
    }

    public function testTextCellBlockDoesNotApplyToHeadCells(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class)
            ->add('name', ColumnType\TextType::class)
            ->getTable();

        $this->assertTable('<table><thead><tr><th>name</th></tr></thead><tbody><tr><td><span>foo</span></td></tr></tbody></table>', $table, [new Person(name: 'foo')], ['custom_theme.html.twig', 'table.html.twig']);
    }

    public function testThemesPassedToRenderOverrideConfiguredThemes(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['head' => false])
            ->add('name', ColumnType\TextType::class, [])
            ->getTable();
        $renderer = new TwigRenderer($this->twig, ['table.html.twig']);
        $view = $this->tableViewFactory->create($table, [new Person(name: 'foo')]);

        $this->assertSame('<table><tbody><tr><td>foo</td></tr></tbody></table>', $renderer->render($view));
        $this->assertSame('<table><tbody><tr><td><span>foo</span></td></tr></tbody></table>', $renderer->render($view, ['custom_theme.html.twig', 'table.html.twig']));
    }

    #[DataProvider('bootstrapThemes')]
    public function testBootstrapTheme(string $theme): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['head' => false])
            ->add('name', ColumnType\TextType::class, [])
            ->getTable();

        $this->assertTable('<table class="table"><tbody><tr><td>foo</td></tr></tbody></table>', $table, [new Person(name: 'foo')], [$theme]);
    }

    #[DataProvider('bootstrapThemes')]
    public function testBootstrapThemeKeepsClass(string $theme): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['head' => false, 'attr' => ['class' => 'foo', 'id' => 'bar']])
            ->add('name', ColumnType\TextType::class, [])
            ->getTable();

        $this->assertTable('<table class="foo table" id="bar"><tbody><tr><td>foo</td></tr></tbody></table>', $table, [new Person(name: 'foo')], [$theme]);
    }

    #[DataProvider('bootstrapThemes')]
    public function testBootstrapThemeRendersEmptyMessage(string $theme): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['head' => false, 'empty_message' => 'No rows'])
            ->add('name', ColumnType\TextType::class, [])
            ->getTable();

        $this->assertTable('<table class="table"><tbody><tr><td colspan="1">No rows</td></tr></tbody></table>', $table, [], [$theme]);
    }

    #[DataProvider('bootstrapThemes')]
    public function testBootstrapThemeRendersRowAttr(string $theme): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['head' => false, 'row_attr' => ['class' => 'row']])
            ->add('name', ColumnType\TextType::class, [])
            ->getTable();

        $this->assertTable('<table class="table"><tbody><tr class="row"><td>foo</td></tr></tbody></table>', $table, [new Person(name: 'foo')], [$theme]);
    }

    public static function bootstrapThemes(): \Generator
    {
        yield ['bootstrap_5.html.twig'];
        yield ['bootstrap_6.html.twig'];
    }

    /**
     * @param iterable<mixed>    $iterable
     * @param array<int, string> $themes
     */
    private function assertTable(string $expectedHtml, TableConfig $table, iterable $iterable, array $themes = self::THEMES): void
    {
        $html = new TwigRenderer($this->twig, $themes)->render($this->tableViewFactory->create($table, $iterable));

        $this->assertSame(self::minifyHtml($expectedHtml), $html);
    }

    private static function minifyHtml(string $html): string
    {
        return \preg_replace('/>\s+</', '><', $html) ?? throw new \RuntimeException(\preg_last_error_msg());
    }
}
