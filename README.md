# Table

An extensible component for rendering tables.

[![Build Status](https://github.com/michaelKaefer/table/actions/workflows/build.yaml/badge.svg)](https://github.com/michaelKaefer/table/actions/workflows/build.yaml)

## Contents

- [Getting started](#getting-started)
  - [Installation](#installation)
  - [Backward compatibility promise](#backward-compatibility-promise)
  - [Quick start](#quick-start)
- [Defining tables](#defining-tables)
  - [Attributes](#attributes)
  - [Table types](#table-types)
  - [The iterable](#the-iterable)
  - [Options](#options)
  - [Row attributes](#row-attributes)
  - [Empty tables](#empty-tables)
- [Column types](#column-types)
  - [Booleans](#booleans)
  - [Collections](#collections)
  - [Formatting dates](#formatting-dates)
  - [Enums](#enums)
  - [Formatting numbers](#formatting-numbers)
  - [Nested tables](#nested-tables)
  - [Empty cells](#empty-cells)
  - [The untransformed data](#the-untransformed-data)
- [Rendering](#rendering)
  - [Creating a custom theme](#creating-a-custom-theme)
  - [Rendering other themes](#rendering-other-themes)
  - [Theme blocks](#theme-blocks)
  - [Head and foot cells](#head-and-foot-cells)
  - [Rendering Markdown](#rendering-markdown)
  - [Rendering in the console](#rendering-in-the-console)
- [Customizing](#customizing)
  - [Creating a custom `ColumnType`](#creating-a-custom-columntype)
  - [Extending column types](#extending-column-types)
  - [Extending table types](#extending-table-types)
  - [Inheritance](#inheritance)
  - [Type guessing](#type-guessing)
  - [The `data_class` option](#the-data_class-option)
- [Integration](#integration)
  - [Translating labels and values](#translating-labels-and-values)
  - [Sorting, filtering and pagination](#sorting-filtering-and-pagination)
  - [Exceptions](#exceptions)
  - [Testing your types](#testing-your-types)
  - [Symfony bundle](#symfony-bundle)
- [Usage without Symfony](#usage-without-symfony)
- [Development](#development)
  - [Running the tests](#running-the-tests)

## Getting started

### Installation

In Symfony apps install [table-bundle](https://github.com/michaelKaefer/table-bundle), which registers the factories, the column types, the type guesser, the
Twig extension and the templates, and autoconfigures your own types, extensions and guessers:

    composer require michaelkaefer/table-bundle

Without Symfony install only the component (see [Usage without Symfony](#usage-without-symfony)):

    composer require michaelkaefer/table

### Backward compatibility promise

The package follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html). Patch releases and minor releases never break backward compatibility. Features are deprecated first and removed in the next major release.

### Quick start

You can use attributes for any PHP object to configure the table:

```php
namespace App\Entity;

use Doctrine\Common\Collections\Collection;
use MichaelKaefer\Table\Attribute\AsTableType;
use MichaelKaefer\Table\Attribute\TableColumn;

#[AsTableType]
final class Book
{
    public function __construct(
        #[TableColumn]
        public int $id,

        #[TableColumn]
        public string $title,

        #[TableColumn]
        private Collection $categories,
    ) {
    }
}
```

The column types are guessed from the property types (see [Type guessing](#type-guessing)), but can also be set
explicitly, for example `#[TableColumn(DateTimeType::class)]`. Available column types are:
- [BooleanType](src/ColumnType/BooleanType.php)
- [CollectionType](src/ColumnType/CollectionType.php) - Allows to combine multiple separate values in one column, for example multiple categories of a book
- [ColumnType](src/ColumnType/ColumnType.php) - The base of all other types
- [DateTimeType](src/ColumnType/DateTimeType.php)
- [EnumType](src/ColumnType/EnumType.php)
- [NumberType](src/ColumnType/NumberType.php)
- [TableType](src/ColumnType/TableType.php) - Allows to render another table in a column
- [TextType](src/ColumnType/TextType.php)

Then create a `TableView` object and pass it to Twig:

```php
namespace App\Controller;

use App\Entity\Book;
use Doctrine\ORM\EntityManagerInterface;
use MichaelKaefer\Table\TableFactoryInterface;
use MichaelKaefer\Table\TableViewFactoryInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

final class BooksController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly TableFactoryInterface $tableFactory,
        private readonly TableViewFactoryInterface $tableViewFactory,
    ) {
    }

    public function __invoke(): Response
    {
        $iterable = $this->entityManager->getRepository(Book::class)
            ->createQueryBuilder('book')
            ->getQuery()
            ->toIterable();

        $tableConfig = $this->tableFactory->create(Book::class);
        
        $tableView = $this->tableViewFactory->create($tableConfig, $iterable);

        return $this->render('books.html.twig', [
            'table' => $tableView,
        ]);
    }
}
```

And finally render the table in `books.html.twig`:

```twig
{{ table(table) }}
```

The result will be:

```html
<table>
    <thead>
        <tr><th>id</th><th>title</th><th>categories</th></tr>
    </thead>
    <tbody>
        <tr><td>1</td><td>My first book</td><td>My first category, My second category</td></tr>
        <tr><td>2</td><td>My second book</td><td>My second category</td></tr>
    </tbody>
</table>
```

## Defining tables

### Attributes

`#[AsTableType]` turns a class into a table type named after the class. Its arguments are:

- `options` - the default options of the table, e.g. `#[AsTableType(['empty_message' => 'No books found.'])]`
- `columns` - additional `#[TableColumn]` columns that are not a property of the class; they need a `name`

`#[TableColumn]` adds a column for a property. Its arguments are:

- `type` - the column type, guessed if omitted (see [Type guessing](#type-guessing))
- `options` - the options of the column, see [Options](#options); `property_path` is set to the property and
  cannot be changed
- `name` - the name of the column, defaults to the name of the property

```php
#[AsTableType(
    options: ['empty_message' => 'No books found.'],
    columns: [new TableColumn(LinkType::class, ['label' => 'Show'], name: 'show')],
)]
final class Book
{
    #[TableColumn(name: 'published', options: ['label' => 'Published at'])]
    public \DateTimeImmutable $publishedAt;
}
```

The columns of `columns` come first, then the properties in their order. Use the `priority` option to change it.

### Table types

Instead of using attributes to configure your table you can create a `TableType`:

```php
namespace App\Table\TableType;

use MichaelKaefer\Table\AbstractTableType;
use MichaelKaefer\Table\ColumnType\CollectionType;
use MichaelKaefer\Table\ColumnType\TextType;
use MichaelKaefer\Table\TableBuilder;

final class BookTableType extends AbstractTableType
{
    public function buildTable(TableBuilder $builder, array $options): void
    {
        $builder
            ->add('id', TextType::class)
            ->add('title', TextType::class)
            ->add('categories', CollectionType::class);
    }
}
```

And use it:

```php
$this->tableFactory->create(BookTableType::class);
```

### The iterable

The iterable can be passed to `TableViewFactory` in different shapes:

```php
// An iterable created by Doctrine
$iterable = $this->entityManager->getRepository(Book::class)
    ->createQueryBuilder('book')
    ->getQuery()
    ->toIterable();
$this->tableViewFactory->create($tableConfig, $iterable);

// An array of objects
$iterable = [
    new Book(1, 'Foo'),
    new Book(2, 'Bar'),
];
$this->tableViewFactory->create($tableConfig, $iterable);

// An array of arrays
$iterable = [
    ['id' => 1, 'name' => 'Foo'],
    ['id' => 2, 'name' => 'Bar'],
];
$this->tableViewFactory->create($tableConfig, $iterable);
```

Values are read with the [PropertyAccess component](https://symfony.com/doc/current/components/property_access.html),
which uses a different syntax for array keys: `[name]` instead of `name`. For arrays the columns therefore need
an explicit `property_path`:

```php
$builder
    ->add('id', TextType::class, ['property_path' => '[id]'])
    ->add('name', TextType::class, ['property_path' => '[name]']);
```

### Options

#### Table options

| Option          | Default | Description                                                                                       |
|-----------------|---------|---------------------------------------------------------------------------------------------------|
| `head`          | `true`  | Whether a head row with the labels is rendered                                                    |
| `foot`          | `false` | Whether a foot row with the labels is rendered                                                    |
| `attr`          | `[]`    | The HTML attributes of the table                                                                  |
| `head_attr`     | `[]`    | The HTML attributes of `<thead>`                                                                  |
| `body_attr`     | `[]`    | The HTML attributes of `<tbody>`                                                                  |
| `foot_attr`     | `[]`    | The HTML attributes of `<tfoot>`                                                                  |
| `row_attr`      | `[]`    | The HTML attributes of the body rows, see [Row attributes](#row-attributes)                       |
| `empty_message` | `null`  | The message rendered if the table has no rows, see [Empty tables](#empty-tables)                 |
| `data_class`    | `null`  | The class of the rows, see [The `data_class` option](#the-data_class-option)                      |

#### Column options

All column types have these options:

| Option          | Default | Description                                                                                       |
|-----------------|---------|---------------------------------------------------------------------------------------------------|
| `label`         | `null`  | The label in the head and foot, defaults to the name of the column                                |
| `label_attr`    | `[]`    | The HTML attributes of the head and foot cells                                                    |
| `attr`          | `[]`    | The HTML attributes of the body cells                                                             |
| `head`          | `false` | Renders the body cells as head cells (`<th>`), e.g. for a first column naming the row             |
| `property_path` | `null`  | The path to read the data from the row, defaults to the name of the column; `false` passes the whole row |
| `getter`        | `null`  | A callable receiving the row and returning the data, used instead of `property_path`              |
| `data`          | `null`  | A fixed value used as data instead of the value read from the row                                 |
| `transformer`   | `null`  | A callable receiving the data and returning the data, applied before the column type transforms it |
| `empty_value`   | `null`  | The value of cells whose data is `null`, see [Empty cells](#empty-cells)                          |
| `priority`      | `0`     | Columns with a higher priority are rendered first, columns with equal priority keep their order   |
| `data_class`    | `null`  | The class of the rows, see [The `data_class` option](#the-data_class-option)                      |

```php
$builder
    ->add('author', TextType::class, ['getter' => static fn (Book $book): string => $book->getAuthor()->getFullName()])
    ->add('title', TextType::class, ['transformer' => \strtoupper(...)])
    ->add('type', TextType::class, ['data' => 'Book'])
    ->add('isbn', TextType::class, ['head' => true, 'priority' => 10]);
```

If neither the property path nor the getter can be read, the whole row is the data. This allows columns that
need the whole row, e.g. a link to it, but also means that a typo in a column name silently passes the whole row.

The options of the column types are documented in their sections: [Booleans](#booleans),
[Collections](#collections), [Formatting dates](#formatting-dates), [Enums](#enums),
[Formatting numbers](#formatting-numbers) and [Nested tables](#nested-tables).

### Row attributes

The `row_attr` option sets the HTML attributes of the body rows. It is either an array, used for all rows, or a
callable receiving the row and its key in the iterable:

```php
$this->tableFactory->create(BookTableType::class, [
    'row_attr' => static fn (Book $book, int $key): array => [
        'data-id' => $book->id,
        'class' => $book->archived ? 'text-muted' : null,
    ],
]);
```

As in all `attr` options, attributes with the value `null` or `false` are not rendered and attributes with the
value `true` are rendered as `name="name"`. The Markdown theme ignores the row attributes.

In themes, every row of `head`, `body` and `foot` is a `RowView`: its attributes are in `row.vars.attr`, and it can
be iterated like an array of its cells (`for cell in row`).

### Empty tables

Without rows only an empty `<tbody>` is rendered. The `empty_message` option renders a row with one cell spanning
all columns instead:

```php
$this->tableFactory->create(BookTableType::class, ['empty_message' => 'No books found.']);
```

```html
<tbody><tr><td colspan="2">No books found.</td></tr></tbody>
```

The row is rendered with the block `empty_table`, which is used for every table without rows, even without the
option. The number of columns is available as `columns`:

```twig
{%- block empty_table -%}
    <tr><td colspan="{{ columns }}" class="text-center text-muted">{{ empty_message|default('Nothing found.') }}</td></tr>
{%- endblock empty_table -%}
```

## Column types

### Booleans

`BooleanType` renders `1` and `0` by default. Use the `true_value` and `false_value` options to render other
strings, e.g. for all boolean columns of your app with a column type extension (see
[Extending column types](#extending-column-types)) and translated (see
[Translating labels and values](#translating-labels-and-values)):

```php
$resolver->setDefaults(['true_value' => t('yes'), 'false_value' => t('no')]);
```

### Collections

`CollectionType` renders an iterable as a list of cells in one column, by default separated by `, `. Each entry
is rendered with the `entry_type` (default `TextType`) and its `entry_options`:

```php
$builder->add('publishedAt', CollectionType::class, [
    'property_path' => 'editions',
    'entry_type' => DateTimeType::class,
    'entry_options' => ['property_path' => 'publishedAt', 'format' => 'Y'],
]);
```

The separator is the block `collection_separator`, which you can override in your theme.

### Formatting dates

`DateTimeType` formats dates with the PHP date format of the `format` option, which defaults to `Y-m-d H:i`
(e.g. `2013-10-14 09:00`), as it is unambiguous in all locales. The `timezone` option converts the dates before:

```php
$builder->add('publishedAt', DateTimeType::class, ['format' => 'd.m.Y', 'timezone' => 'Europe/Vienna']);
```

To format dates locale aware, set `date_format` and/or `time_format` to an `\IntlDateFormatter` constant (requires
the `intl` PHP extension). If only one of both is set, the other part is omitted. The `locale` option defaults to
`\Locale::getDefault()`, which Symfony sets to the locale of the request:

```php
// de_AT: "14.10.2013, 09:00", en_GB: "14 Oct 2013, 09:00"
$builder->add('publishedAt', DateTimeType::class, [
    'date_format' => \IntlDateFormatter::MEDIUM,
    'time_format' => \IntlDateFormatter::SHORT,
]);
```

To format all dates of your app locale aware, set these options as defaults with a column type extension (see
[Extending column types](#extending-column-types)).

### Enums

`EnumType` renders the name of an enum case by default. Enums implementing `TranslatableInterface` are translated
instead (see [Translating labels and values](#translating-labels-and-values)), which is usually the best way to
label them, as the label is then defined once for all tables:

```php
enum Status: string implements TranslatableInterface
{
    case Active = 'active';
    case Archived = 'archived';

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $translator->trans('status.'.$this->value, domain: 'enums', locale: $locale);
    }
}
```

The `case_label` option overrides both for a column. If the data are the values of a backed enum instead of its
cases (e.g. rows fetched as arrays), set the `class` option:

```php
$builder->add('status', EnumType::class, [
    'property_path' => '[status]',
    'class' => Status::class,
    'case_label' => fn (Status $status): string => ucfirst($status->value),
]);
```

The variable `data` holds the case, so themes can e.g. color a badge per case (see
[The untransformed data](#the-untransformed-data)).

### Formatting numbers

`NumberType` formats ints, floats and numeric strings, e.g. the strings of Doctrine `decimal` columns. By default
it renders them locale neutral without grouping, e.g. `1234.5`. Without the `scale` option the decimals of the data
are kept: a numeric string as given (`"12.50"` stays `12.50`), a float as far as it is precise (`0.1 + 0.2` is
`0.3`). Numbers are converted to floats, so very large or very precise numeric strings lose precision.

```php
// "1.234.567,89"
$builder->add('price', NumberType::class, [
    'scale' => 2,
    'rounding_mode' => \RoundingMode::HalfEven, // default: \RoundingMode::HalfAwayFromZero
    'grouping' => true,
    'decimal_separator' => ',',
    'thousands_separator' => '.',
]);
```

To use the separators of a locale, set `locale_aware` to `true` (requires the `intl` PHP extension). The `locale`
option defaults to `\Locale::getDefault()`, which Symfony sets to the locale of the request:

```php
// de_DE: "1.234.567,89", en_US: "1,234,567.89"
$builder->add('price', NumberType::class, ['scale' => 2, 'grouping' => true, 'locale_aware' => true]);
```

### Nested tables

The column type `MichaelKaefer\Table\ColumnType\TableType` (not to be confused with the table type
`MichaelKaefer\Table\TableType\TableType`) renders an iterable of rows as a table in the cell. The option
`table_type` is required, `table_options` are the options of the nested table:

```php
use MichaelKaefer\Table\ColumnType\TableType;

$builder->add('books', TableType::class, [
    'table_type' => BookTableType::class,
    'table_options' => ['head' => false],
]);
```

### Empty cells

If the data of a body cell is `null` (after the `data` and `transformer` options), the column type does not
transform it, so column types never have to handle `null`. Instead the cell gets the `empty_value` option as its
value (default `null`) and the variable `is_empty` is `true`:

```php
$builder->add('publishedAt', DateTimeType::class, ['empty_value' => '–']);
```

Empty cells of all column types are rendered with the block `empty_cell`, which you can override in your theme:

```twig
{%- block empty_cell -%}
    <span class="text-muted">{{ value|default('–') }}</span>
{%- endblock empty_cell -%}
```

### The untransformed data

The variable `data` of a body cell holds its data before the column type transformed it, e.g. the bool of a
`BooleanType` cell or the date of a `DateTimeType` cell. Themes and the `buildView()` methods of column types and
extensions can use it, for example to render badges:

```twig
{%- block boolean_cell -%}
    <span class="badge {{ data ? 'text-bg-success' : 'text-bg-secondary' }}">{{ value }}</span>
{%- endblock boolean_cell -%}
```

## Rendering

### Creating a custom theme

The component provides four themes:

- `@MichaelKaeferTable/table.html.twig` - plain HTML, the base of the other HTML themes
- `@MichaelKaeferTable/bootstrap_5.html.twig`
- `@MichaelKaeferTable/bootstrap_6.html.twig`
- `@MichaelKaeferTable/table.md.twig` - Markdown (see [Rendering Markdown](#rendering-markdown))

With the bundle your app configures which should be used in `config/packages/michael_kaefer_table.yaml`:

```yaml
michael_kaefer_table:
    themes:
        # Your apps theme takes precedence
        - 'table/theme.html.twig'
        # Fallback to the theme of a third party bundle
        - '@SomeBundle/table/theme.html.twig'
        # Ultimately fallback to a base theme
        - '@MichaelKaeferTable/bootstrap_5.html.twig'
```

If you want to render your custom column types or overwrite base themes
you can create a custom table theme.

First create the Twig file, for example `templates/table/theme.html.twig`:

```twig
{# Overwrite the table block #}
{%- block table -%}
    ...
{%- endblock table -%}
```

Now add your theme in `config/packages/michael_kaefer_table.yaml`:

```yaml
michael_kaefer_table:
    themes:
        - 'table/theme.html.twig'
        # Fallback to the base theme
        - '@MichaelKaeferTable/table.html.twig'
```

### Rendering other themes

The themes passed to the `table()` function override the configured themes for one table:

```twig
{{ table(table, ['@MichaelKaeferTable/table.md.twig']) }}
```

The same works with the renderer:

```php
$markdown = $this->renderer->render($tableView, ['@MichaelKaeferTable/table.md.twig']);
```

### Theme blocks

The themes are searched in the given order for each block, so a theme only has to define the blocks it changes.
A table is rendered with these blocks:

| Block                                           | Renders                                                       |
|-------------------------------------------------|---------------------------------------------------------------|
| `table`                                         | The table, calls `table_head`, `table_body` and `table_foot`  |
| `table_head`, `table_body`, `table_foot`        | `<thead>`, `<tbody>` and `<tfoot>` with their rows            |
| `empty_table`                                   | The row of a table without rows, see [Empty tables](#empty-tables) |
| `rows`, `row`, `cells`                          | The rows and the cells of a row                               |
| `cell`                                          | A `<td>`, or a `<th>` for head cells                          |
| `cell_content`                                  | The content of a cell, calls the block of the column type     |
| `{prefix}_cell`, `{prefix}_head`, `{prefix}_foot` | The content of a body, head or foot cell of a column type   |
| `empty_cell`                                    | The content of body cells whose data is `null`                |
| `collection_separator`                          | The separator between the entries of a `CollectionType` cell  |
| `attributes`                                    | The HTML attributes of the `attr` variable                    |

The block prefix of a column type is its short class name without the suffix `Type` in snake case, e.g.
`date_time` for `DateTimeType`. Override `getBlockPrefix()` to change it. If a theme has no block for a type, the
blocks of its parents are used: a body cell of a `DateTimeType` column is rendered with `date_time_cell`, else
`text_cell`, else `column_cell`.

In the cell blocks the variables of the `CellView` are available directly:

| Variable   | Content                                                                                   |
|------------|-------------------------------------------------------------------------------------------|
| `value`    | The transformed value, the label in head and foot cells                                   |
| `data`     | The data before the column type transformed it (body cells only)                          |
| `attr`     | The HTML attributes of the cell                                                           |
| `head`     | Whether the cell is rendered as a head cell                                               |
| `is_empty` | Whether the data is `null`                                                                |

Column types and extensions can add more variables in `buildView()`, `buildHeadView()` and `buildFootView()`.

### Head and foot cells

Head and foot cells are rendered with the blocks `{prefix}_head` and `{prefix}_foot` of their column type, just
like body cells with `{prefix}_cell`. A head cell of a `BooleanType` column looks for `boolean_head`, `text_head`
and finally `column_head`, which the base theme defines. Their value is the label.

Column types and extensions can add variables to head and foot cells with `buildHeadView()` and
`buildFootView()`, for example to make columns sortable:

```php
final class SortableExtension extends AbstractColumnTypeExtension
{
    public function __construct(private readonly RequestStack $requestStack)
    {
    }

    public function getExtendedTypes(): iterable
    {
        yield ColumnType::class;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefault('sort', null)
            ->setAllowedTypes('sort', ['null', 'string'])
            ->setInfo('sort', 'The value of the "sort" query parameter that sorts by this column. Null if not sortable.');
    }

    public function buildHeadView(CellView $view, array $options): void
    {
        $query = $this->requestStack->getCurrentRequest()?->query->all() ?? [];

        $view->vars['sort_url'] = null !== $options['sort'] ? '?'.\http_build_query(['sort' => $options['sort']] + $query) : null;
    }
}
```

```php
$builder->add('title', TextType::class, ['sort' => 'title']);
```

```twig
{%- block column_head -%}
    {%- if sort_url -%}<a href="{{ sort_url }}">{{ value }}</a>{%- else -%}{{ value }}{%- endif -%}
{%- endblock column_head -%}
```

The sort key is an option instead of the label, as labels can be translated. Sorting the data itself is up to
your app, as the component only gets an iterable (see [Sorting, filtering and pagination](#sorting-filtering-and-pagination)).

### Rendering Markdown

The theme `@MichaelKaeferTable/table.md.twig` renders a table as GitHub Flavored Markdown:

```markdown
| id | title |
| --- | --- |
| 1 | My first book |
| 2 | My second \| book |
```

- Values are HTML escaped, as Markdown is usually rendered to HTML, `|` is escaped as `\|` and line breaks are
  replaced by `<br>`
- Without a head an empty header row is rendered, as Markdown requires one
- Foot rows are appended as normal rows
- The `empty_message` is rendered in the first cell of a row, as Markdown has no `colspan`
- Nested tables are flattened: cells are separated by `, ` and rows by `; `
- HTML attributes (`attr`, `label_attr`, ...) are ignored

### Rendering in the console

The `ConsoleRenderer` renders a table with the table helper of the [Console component](https://symfony.com/doc/current/components/console/helpers/table.html),
without Twig. It requires `symfony/console`:

    composer require symfony/console

```php
use MichaelKaefer\Table\Renderer\ConsoleRenderer;

$output->write(new ConsoleRenderer()->render($tableView));
```

```
+----+----------------+
| id | title          |
+----+----------------+
| 1  | My first book  |
| 2  | My second book |
+----+----------------+
```

The constructor takes a style of the table helper, e.g. `'box'` or `'compact'`, and whether the returned string
contains ANSI escape sequences (`decorated`, default `false`). To change the table helper or to render directly to
the output of a command, use `createTable()`:

```php
new ConsoleRenderer()->createTable($tableView, $output)
    ->setColumnMaxWidth(1, 40)
    ->render();
```

- Values are escaped, so that `<info>` in a value is not interpreted as a style of the console
- Line breaks are kept, as the table helper supports multi-line cells
- Foot rows are rendered below a separator
- The `empty_message` spans all columns
- Nested tables are rendered as tables in the cell
- Head cells in the body or foot (`'head' => true`) are bold
- HTML attributes (`attr`, `label_attr`, ...) and the row attributes are ignored
- Themes are not supported: passing themes to `render()` throws an `InvalidArgumentException`

## Customizing

### Creating a custom `ColumnType`

Imagine you want a column containing an HTML link to the author of a book. First create a `ColumnType`:

```php
namespace App\Table\ColumnType;

use MichaelKaefer\Table\AbstractColumnType;
use MichaelKaefer\Table\CellContext;
use MichaelKaefer\Table\CellView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class LinkType extends AbstractColumnType
{
    public function __construct(private readonly UrlGeneratorInterface $urlGenerator)
    {
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                // Let's add a route option which allows to reuse this type
                'route' => 'app_author_show',
                // Allow to add HTML attributes to the HTML anchor tag
                'link_attr' => [],
            ])
            ->setAllowedTypes('route', 'string')
            ->setAllowedTypes('link_attr', 'array');
    }

    public function transformData(mixed $data, array $options, CellContext $context): array
    {
        // Let's assume your app defines a LinkableInterface containing the
        // methods getLinkId() and getLinkLabel()
        if (!$data instanceof LinkableInterface) {
            throw new \InvalidArgumentException();
        }
        
        $id = $data->getLinkId();
        $label = $data->getLinkLabel();
        
        return [
            'target' => $this->urlGenerator->generate($options['route'], ['id' => $id]),
            'label'  => $label,
        ];
    }

    public function buildView(CellView $view, array $options): void
    {
        $view->vars['link_attr'] = $options['link_attr'];
    }
}
```

Use it:

```php
namespace App\Entity;

use App\Table\ColumnType\LinkType;
use Doctrine\Common\Collections\Collection;
use MichaelKaefer\Table\Attribute\AsTableType;
use MichaelKaefer\Table\Attribute\TableColumn;
use MichaelKaefer\Table\ColumnType\CollectionType;

#[AsTableType]
final class Book
{
    #[TableColumn(LinkType::class, [
        'link_attr' => ['class' => 'my-class-name'],
    ])]
    private Author $author;

    // The type is reusable, e.g. for a link to each category of the book
    #[TableColumn(CollectionType::class, [
        'entry_type' => LinkType::class,
        'entry_options' => ['route' => 'app_category_show'],
    ])]
    private Collection $categories;
}
```

Finally add a Twig block named `link_cell` to your custom table theme:

```twig
{%- block link_cell -%}
    <a href="{{ value.target }}"{% with { attr: link_attr } %}{{ block('attributes') }}{% endwith %}>
        {{- value.label -}}
    </a>
{%- endblock link_cell -%}
```

### Extending column types

Column types can be changed application wide by using column type extensions:

```php
namespace App\Table\Extension;

use MichaelKaefer\Table\AbstractColumnTypeExtension;
use MichaelKaefer\Table\ColumnType\BooleanType;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class BooleanExtension extends AbstractColumnTypeExtension
{
    public function getExtendedTypes(): iterable
    {
        yield BooleanType::class;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['true_value' => 'Jap', 'false_value' => 'Nope']);
    }
}
```

### Extending table types

Table type extensions allow to add columns to one or multiple tables:

```php
namespace App\Table\Extension;

use App\Entity\Page;
use App\Table\TableType\BookTableType;
use MichaelKaefer\Table\AbstractTableTypeExtension;
use MichaelKaefer\Table\ColumnType\DateTimeType;
use MichaelKaefer\Table\TableBuilder;

final class CreationDateExtension extends AbstractTableTypeExtension
{
    public function getExtendedTypes(): iterable
    {
        yield BookTableType::class;
        // Tables defined with #[AsTableType] are keyed by their class
        yield Page::class;
    }

    public function buildTable(TableBuilder $builder, array $options): void
    {
        $builder->add('createdAt', DateTimeType::class, ['format' => 'Y-m-d']);
    }
}
```

Extensions and child types can also change or remove the columns added before them. Adding a column with an
existing name replaces it at its position:

```php
public function buildTable(TableBuilder $builder, array $options): void
{
    $builder->remove('id');

    if ($builder->has('title')) {
        $builder->add('title', TextType::class, ['label' => 'Book title'] + $builder->get('title')->options);
    }
}
```

### Inheritance

`TableTypes` as well as `ColumnTypes` can inherit options and behavior from base types:

```php
use MichaelKaefer\Table\AbstractTableType;
use MichaelKaefer\Table\ColumnType\DateTimeType;

final class DatedBookTableType extends AbstractTableType
{
    public function getParent(): ?string
    {
        return BookTableType::class;
    }

    public function buildTable(TableBuilder $builder, array $options): void
    {
        // Adds a column to the columns defined in the parent type
        $builder->add('publishedAt', DateTimeType::class, ['priority' => 100]);
    }
}
```

Imagine you only need to change the transformation and add an option to `TextType`:

```php
use MichaelKaefer\Table\AbstractColumnType;
use MichaelKaefer\Table\CellContext;
use MichaelKaefer\Table\ColumnType\TextType;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class MoneyType extends AbstractColumnType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults(['currency' => 'EUR'])
            ->setAllowedTypes('currency', 'string');
    }

    public function getParent(): ?string
    {
        return TextType::class;
    }

    public function transformData(mixed $data, array $options, CellContext $context): string
    {
        return number_format($data / 100, 2, ',', '.').' '.$options['currency'];
    }
}
```

### Type guessing

The type of a column can be omitted. It is then guessed from the property of the
`data_class` table option. Options of the guess are merged with the given options, the given ones win:

```php
$builder = $this->tableFactory->createBuilder(TableType::class, ['data_class' => Book::class])
    ->add('id')
    ->add('published') // BooleanType
    ->add('created', null, [ // DateTimeType, guessed from the property "createdAt"
        'property_path' => 'createdAt',
        'format' => 'd.m.Y',
    ])
    ->add('authorName', null, ['property_path' => 'author.name']); // TextType, paths are not guessed
```

The property is the `property_path` option if it is a simple property name, otherwise the name of the column.
If nothing can be guessed, there is no `data_class` or the `getter` option is used, the type is `TextType`.

The [PropertyTypeGuesser](src/Guesser/PropertyTypeGuesser.php) is registered by default. It guesses from the
native PHP type of the property:

| Property type                                      | Column type      |
|----------------------------------------------------|------------------|
| `bool`                                             | `BooleanType`    |
| `\DateTimeInterface`                               | `DateTimeType`   |
| enums                                              | `EnumType`       |
| `array`, `iterable`, `\Traversable` (`Collection`) | `CollectionType` |
| `int`, `float`, `string`                           | `TextType`       |

Nullable types are guessed like their non-nullable type, cells with null data are rendered with the
`empty_value` option.

To add your own guesser implement `ColumnTypeGuesserInterface`. If several guessers return a guess, the one with
the highest confidence wins:

```php
use MichaelKaefer\Table\ColumnType\DateTimeType;
use MichaelKaefer\Table\ColumnTypeGuesserInterface;
use MichaelKaefer\Table\Guess\Guess;
use MichaelKaefer\Table\Guess\TypeGuess;

final class BirthdayTypeGuesser implements ColumnTypeGuesserInterface
{
    public function guessType(string $class, string $property): ?TypeGuess
    {
        if ('birthday' !== $property) {
            return null;
        }

        return new TypeGuess(DateTimeType::class, ['format' => 'd.m.'], Guess::VERY_HIGH_CONFIDENCE);
    }
}
```

With the bundle guessers are registered by autoconfiguration (tag `table.column_type_guesser`), without it with
`Tables::createTableFactoryBuilder()->addColumnTypeGuesser(new BirthdayTypeGuesser())`.

### The `data_class` option

Tables and columns have a `data_class` option holding the class of the rows. The `data_class` of the table is
used for [Type guessing](#type-guessing). Extensions can use it too, for example to derive labels from the class. Tables defined with `#[AsTableType]` set it
to their class, for both the table and its columns:

```php
$this->tableFactory->create(BookTableType::class, ['data_class' => Book::class]);
```

For example, an extension translating the labels of all columns without an explicit `label` with the key
`{class}.{column}`, e.g. `book.title`. It uses the `data_class` of the columns, which only tables defined with
`#[AsTableType]` set automatically:

```php
use MichaelKaefer\Table\AbstractColumnTypeExtension;
use MichaelKaefer\Table\CellView;
use MichaelKaefer\Table\ColumnType\ColumnType;
use Symfony\Contracts\Translation\TranslatorInterface;

final class ClassLabelExtension extends AbstractColumnTypeExtension
{
    public function __construct(private readonly TranslatorInterface $translator)
    {
    }

    public function getExtendedTypes(): iterable
    {
        yield ColumnType::class;
    }

    public function buildHeadView(CellView $view, array $options): void
    {
        if (null !== $options['label'] || null === $options['data_class']) {
            return;
        }

        // Without a "label" option the value of a head cell is the name of the column
        $class = \strtolower((new \ReflectionClass($options['data_class']))->getShortName());
        $view->vars['value'] = $this->translator->trans($class.'.'.$view->vars['value'], domain: 'tables');
    }
}
```

## Integration

### Translating labels and values

Labels, values and the `empty_message` implementing `TranslatableInterface` (e.g. `TranslatableMessage` or `t()`)
are translated when the `TableView` is created, so every renderer and theme gets a string. Values are translated
after the column type transformed them, which includes the `true_value` and `false_value` of `BooleanType` and the `empty_value`:

```php
use function Symfony\Component\Translation\t;

$builder
    ->add('title', TextType::class, ['label' => t('book.title', domain: 'tables')])
    ->add('published', BooleanType::class, ['true_value' => t('yes'), 'false_value' => t('no')]);
```

The bundle uses the translator of your app automatically. Without the bundle pass a translator to the builder:

```php
$builder = Tables::createTableFactoryBuilder()->setTranslator($translator);
```

Plain strings are not translated.

### Sorting, filtering and pagination

The component renders the rows of the iterable in the given order and does not sort, filter or paginate them.
This is left to your app, which usually does it more efficiently in the database query anyway. Pass the result
of the query, or a paginator that is iterable (for example from Pagerfanta or KnpPaginatorBundle), to
`TableViewFactory`:

```php
public function __invoke(Request $request): Response
{
    // Only allow known columns, the value is used in the query
    $sort = \in_array($request->query->get('sort'), ['id', 'title'], true) ? $request->query->get('sort') : 'id';
    $page = \max(1, $request->query->getInt('page', 1));

    $queryBuilder = $this->entityManager->getRepository(Book::class)
        ->createQueryBuilder('book')
        ->orderBy('book.'.$sort)
        ->setFirstResult(($page - 1) * 20)
        ->setMaxResults(20);

    if ($request->query->has('title')) {
        $queryBuilder->andWhere('book.title LIKE :title')->setParameter('title', '%'.$request->query->get('title').'%');
    }

    $tableView = $this->tableViewFactory->create($this->tableFactory->create(Book::class), $queryBuilder->getQuery()->toIterable());

    return $this->render('books.html.twig', ['table' => $tableView, 'page' => $page]);
}
```

The controls belong to the page, not to the table: render a filter form and pagination links around
`{{ table(table) }}`. Controls inside the table, such as sort links in the head cells, are added with a column
type extension and a custom theme, see [Head and foot cells](#head-and-foot-cells).

### Exceptions

All exceptions thrown by this package implement `MichaelKaefer\Table\Exception\ExceptionInterface`. Errors while
building a cell (including errors of your own column types, transformers and getters) are wrapped in a
`CellException` that names the column and the row. The original error is available via `getPrevious()`.
Invalid options throw the exceptions of the OptionsResolver component.

### Testing your types

The component provides two PHPUnit test cases for your own types and extensions. Both create the factories
without a container; register the types with dependencies, the extensions and the translator by overriding
`getTableTypes()`, `getTableTypeExtensions()`, `getColumnTypes()`, `getColumnTypeExtensions()` and `getTranslator()`.

`ColumnTypeTestCase` creates single cells. Errors of the column type are thrown directly, not wrapped in a
`CellException`:

```php
use MichaelKaefer\Table\Test\ColumnTypeTestCase;

final class LinkTypeTest extends ColumnTypeTestCase
{
    protected function getColumnTypes(): array
    {
        return [new LinkType($this->createStub(UrlGeneratorInterface::class))];
    }

    public function testLinkAttributes(): void
    {
        $cell = $this->createCellView(LinkType::class, new Author(1, 'Jane'), ['link_attr' => ['class' => 'author']]);

        $this->assertSame(['class' => 'author'], $cell->vars['link_attr']);
    }
}
```

- `createCellView($type, $data, $options)` creates a body cell with `$data` as its data
- `createCellViewFromRow($type, $row, $name, $options)` reads the data from a row, like in a table
- `createHeadCellView($type, $name, $options)` creates a head cell

`TableIntegrationTestCase` creates whole tables:

```php
use MichaelKaefer\Table\Test\TableIntegrationTestCase;

final class BookTableTypeTest extends TableIntegrationTestCase
{
    public function testColumns(): void
    {
        $view = $this->createTableView(BookTableType::class, []);

        $this->assertSame([['id', 'title', 'categories']], self::rowValues($view->vars['head']));
    }
}
```

`cells()`, `cellValues()` and `rowValues()` extract the cells and values of rows and `CollectionType` cells.

### Symfony bundle

The package ships a bundle that wires the table component into Symfony's dependency injection container. It is
located in `src/MichaelKaeferTableBundle.php`, so Symfony Flex detects and enables it automatically. The bundle
needs `symfony/http-kernel` and `symfony/config`; without Flex, enable it in `config/bundles.php`:

```php
return [
    // ...
    MichaelKaefer\Table\MichaelKaeferTableBundle::class => ['all' => true],
];
```

The bundle registers the built-in column types, the accessors, the `PropertyTypeGuesser` and the Twig extension as
services and exposes three public factories:

- `TableFactoryInterface` creates a table configuration from a table type
- `TableViewFactoryInterface` creates a table view from a table configuration and an iterable
- `RendererInterface` renders a table view with the `TwigRenderer`

Types and accessors are autoconfigured: any service implementing `TableTypeInterface`, `ColumnTypeInterface`,
`AccessorInterface`, one of their extension interfaces or `ColumnTypeGuesserInterface` is tagged and picked up by
the registry. A plain PHP class with the `#[AsTableType]` attribute is registered as a table type automatically.

To render a table in a controller, inject the factories, build the view and pass it to a Twig template that uses
the `table` function:

```php
use MichaelKaefer\Table\TableViewFactoryInterface;

public function index(TableViewFactoryInterface $tableViewFactory): Response
{
    $tableConfig = ...;
    $tableView = $tableViewFactory->create($tableConfig, $this->books);

    return $this->render('books.html.twig', ['table' => $tableView]);
}
```

The templates of the package are mapped to the Twig namespace `MichaelKaeferTable` automatically by TwigBundle.
The default theme can be changed in `config/packages/michael_kaefer_table.yaml`:

```yaml
michael_kaefer_table:
    themes:
        - '@MichaelKaeferTable/bootstrap_5.html.twig'
        - 'table/my_theme.html.twig'
```

## Usage without Symfony

Without the bundle, create the factories with `Tables` (similar to `Forms` in Symfony Forms). Types without
constructor arguments are instantiated automatically, so only types with dependencies, extensions and named
types have to be registered:

```php
use MichaelKaefer\Table\Tables;

$builder = Tables::createTableFactoryBuilder()
    ->addTableTypeExtension(new MyTableTypeExtension())
    ->addColumnType(new LinkType($urlGenerator));

$tableConfig = $builder->getTableFactory()->create(BookTableType::class);
$tableView = $builder->getTableViewFactory()->create($tableConfig, $iterable);
```

Table types are looked up by their class. To register a type under another name, pass the name as the second
argument, e.g. `->addTableType(new DataClassType(Book::class, $columns, []), Book::class)`.

To render with Twig, register the templates under the namespace `MichaelKaeferTable` and add the Twig extension
with a `TwigRenderer`, which gets the themes to use:

```php
use MichaelKaefer\Table\Renderer\TwigRenderer;
use MichaelKaefer\Table\Twig\TableExtension;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

$loader = new FilesystemLoader('templates');
$loader->addPath('vendor/michaelkaefer/table/templates', 'MichaelKaeferTable');

$twig = new Environment($loader);
$twig->addExtension(new TableExtension(new TwigRenderer($twig, ['@MichaelKaeferTable/table.html.twig'])));

echo $twig->render('books.html.twig', ['table' => $tableView]);
```

The attribute `#[AsTableType]` is read by a compiler pass of the bundle and therefore only works with Symfony.
Without it use a table type class.

## Development

Contributions are welcome.

### Running the tests

    ./vendor/bin/phpunit
