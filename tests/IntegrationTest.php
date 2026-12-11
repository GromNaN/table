<?php

namespace MichaelKaefer\Table\Tests;

use MichaelKaefer\Table\ColumnType;
use MichaelKaefer\Table\Renderer\TwigRenderer;
use MichaelKaefer\Table\TableConfig;
use MichaelKaefer\Table\TableFactory;
use MichaelKaefer\Table\TableType;
use MichaelKaefer\Table\TableViewFactory;
use MichaelKaefer\Table\Tables;
use MichaelKaefer\Table\Tests\Fixture\ColumnType\LinkType;
use MichaelKaefer\Table\Tests\Fixture\Event;
use MichaelKaefer\Table\Tests\Fixture\EventRegistration;
use MichaelKaefer\Table\Tests\Fixture\Page;
use MichaelKaefer\Table\Tests\Fixture\Person;
use MichaelKaefer\Table\Tests\Fixture\PersonCountry;
use MichaelKaefer\Table\Tests\Fixture\PersonCountryTag;
use MichaelKaefer\Table\Tests\Fixture\Room;
use MichaelKaefer\Table\Tests\Fixture\RoomDesk;
use MichaelKaefer\Table\Tests\Fixture\RoomDeskScreen;
use MichaelKaefer\Table\Tests\Fixture\TableType\EmptyTableType;
use MichaelKaefer\Table\Tests\Fixture\TableType\EventRegistrationsTableType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PropertyAccess\PropertyPath;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

class IntegrationTest extends TestCase
{
    private TableFactory $tableFactory;
    private TableViewFactory $tableViewFactory;
    private TwigRenderer $twigRenderer;

    protected function setUp(): void
    {
        $builder = Tables::createTableFactoryBuilder()
            ->addTableTypes([
                Page::class => new TableType\DataClassType(Page::class, [
                    'id' => [ColumnType\TextType::class, []],
                    'name' => [ColumnType\TextType::class, []],
                    'pageCategories' => [ColumnType\CollectionType::class, []],
                ], []),
            ])
            ->addTableTypeExtension(new Fixture\TableType\LinkTableTypeExtension());

        $this->tableFactory = $builder->getTableFactory();
        $this->tableViewFactory = $builder->getTableViewFactory();

        $this->twigRenderer = new TwigRenderer(
            new Environment(
                new FilesystemLoader([
                    __DIR__.'/Fixture',
                    __DIR__.'/../templates/',
                ]),
                [
                    'strict_variables' => true,
                    'debug' => true,
                    'cache' => false,
                ],
            ),
            [
                'custom_theme_with_link_block.html.twig',
                'table.html.twig',
            ],
        );
    }

    #[DataProvider('column')]
    public function testColumn(array $column, iterable $iterable, string $expected): void
    {
        $table = $this->tableFactory->create(EmptyTableType::class, ['head' => false])
            ->add(...$column);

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
        yield [
            ['country.tags', ColumnType\CollectionType::class, []],
            [
                new Person(country: new PersonCountry(tags: [])),
            ],
            '<td></td>',
        ];
        yield [
            ['country.tags', ColumnType\CollectionType::class, []],
            [
                new Person(country: new PersonCountry(tags: [
                    new PersonCountryTag(name: 'foo'),
                    new PersonCountryTag(name: 'bar'),
                ])),
            ],
            '<td>foo,&nbsp;bar</td>',
        ];
        yield [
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
        yield [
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
        yield [
            ['desks', ColumnType\CollectionType::class, []],
            [
                new Room(desks: [new RoomDesk(name: 'desk1'), new RoomDesk(name: 'desk2')]),
            ],
            '<td>desk1,&nbsp;desk2</td>',
        ];
        yield [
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
        yield [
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
        yield [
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
        yield [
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

    public function testAsTableType(): void
    {
        $table = $this->tableFactory->create(Page::class);

        $iterable = [];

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

        $this->assertTable($expected, $table, $iterable);
    }

    public function testAttr(): void
    {
        $table = $this->tableFactory->create(Page::class, [
            'attr' => ['class' => 'attr'],
            'head_attr' => ['class' => 'head_attr'],
            'body_attr' => ['class' => 'body_attr'],
            'foot_attr' => ['class' => 'foot_attr'],
        ]);

        $iterable = [];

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

        $this->assertTable($expected, $table, $iterable);
    }

    private function assertTable(string $expectedHtml, TableConfig $table, iterable $iterable): void
    {
        $tableView = $this->tableViewFactory->create($table, $iterable);

        $html = $this->twigRenderer->render($tableView);

        $this->assertSame(self::minifyHtml($expectedHtml), $html);
    }

    private static function minifyHtml(string $html): string
    {
        return \preg_replace('/>\s+</', '><', $html);
    }
}
