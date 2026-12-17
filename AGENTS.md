# AGENTS.md

This file provides guidance to AI agents when working with code in this repository.

## Project Overview

`michaelkaefer/table` is a PHP library for rendering tables, modelled after the Symfony Form component:
tables and columns are configured through types, options, extensions and inheritance, and rendered through themes.

- PHP >= 8.4, Symfony components ^8.1
- Development branch: `1.x`
- Namespace `MichaelKaefer\Table\` maps to `src/`, `MichaelKaefer\Table\Tests\` to `tests/`

## Architecture

- **Types**: `TableTypeInterface` and `ColumnTypeInterface` with the base classes `AbstractTableType` and `AbstractColumnType`.
  Types inherit options and behaviour from their parent via `getParent()`; `ColumnType\ColumnType` and `TableType\TableType` are the roots.
- **Type extensions**: `AbstractTableTypeExtension` and `AbstractColumnTypeExtension` modify existing types.
- **Flow**: `TableFactory` creates a table from a type via `TableBuilder`, `TableViewFactory` turns it plus an iterable into a
  `TableView` with `RowView`s and `CellView`s, a `RendererInterface` (`Renderer\TwigRenderer`, or `Renderer\ConsoleRenderer` for the Console table helper) renders the view.
- **Entry points**: `Tables::createTableFactoryBuilder()` without a container, `DependencyInjection\Compiler\AsTableTypePass` with Symfony DI, `MichaelKaeferTableBundle` to register the component as a Symfony bundle.

Supporting directories:

- `src/Accessor/`: reading cell data from rows (property path, callback, chain)
- `src/Attribute/`: `#[AsTableType]` and `#[TableColumn]` to configure tables on plain PHP objects
- `src/Guesser/`, `src/Guess/`: column type guessing from property types
- `src/Exception/`: the component's exceptions, all implementing `ExceptionInterface`
- `src/Test/`: public test cases for users of the library (`ColumnTypeTestCase`, `TableIntegrationTestCase`), part of the public API
- `src/Twig/`, `templates/`: Twig extension and themes (`table.html.twig`, `bootstrap_5`, `bootstrap_6`, `table.md.twig`)

## Development Commands

Run all of these before considering a task done; CI runs the same checks:

```bash
vendor/bin/phpunit
vendor/bin/phpstan analyse
vendor/bin/php-cs-fixer fix
composer validate --strict --no-check-lock
```

- PHPStan runs on level `max` over `src/` and `tests/`. Fix the cause; do not add baselines or `@phpstan-ignore` comments.
- PHPUnit fails on risky tests, warnings, deprecations and output during tests.

## Coding Standards

- Code style is `@Symfony` and `@Symfony:risky` via PHP-CS-Fixer; let the fixer format the code.
- Do not add `declare(strict_types=1)`.
- Make classes `final` unless they are designed to be extended.
- Mark classes and methods that are not meant for users with `@internal`.
- Define every option with `setDefault(s)`, `setAllowedTypes()` and `setInfo()` in `configureOptions()`.
- Define array shapes for `$options` parameters and for array return types.
- Throw the component's exceptions from `src/Exception/`, never global ones like `\RuntimeException`.
- Avoid `empty()`; use explicit comparisons.
- Always add a newline at the end of the file.

## Code Comments

- Comments are the exception, not the default; prefer expressive names.
- Explain why, not what, in a single short line.
- Do not reference the change itself, previous versions or tasks.

## Testing

- `tests/` mirrors the structure of `src/`; fixtures live in `tests/Fixture/`.
- Column type tests extend `Tests\BaseColumnTypeTestCase` and set `public const string TESTED_TYPE`.
- Use `$this->assert*`, not `self::assert*`.
- Data providers are `public static` generators that `yield`, wired with `#[DataProvider]`.
- Test methods declare the `void` return type.
- Every bug fix comes with a test that fails without the fix.

## Backward Compatibility

The package follows Semantic Versioning (see "Backward compatibility promise" in `README.md`):

- Never break public or protected API, templates or option names in patch and minor releases.
- Deprecate first with `trigger_deprecation('michaelkaefer/table', '<version>', '...')`, remove in the next major release.
- Classes and methods marked `@internal` are excluded from the promise.

## Documentation

- `README.md` is the documentation. Every new feature, type and option needs a section or an example there.
- Keep README examples in sync with the code when renaming or changing behaviour.

## Commits

- Commit only when explicitly asked to.
- Use a single-line message in the imperative mood, starting with a verb like `Add`, `Fix`, `Rename`, `Remove`.
- No message body, no `Co-Authored-By` trailer, no signature.
