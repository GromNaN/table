<?php

namespace MichaelKaefer\Table\Tests;

use MichaelKaefer\Table\CellViewFactory;
use MichaelKaefer\Table\ColumnType\BooleanType;
use MichaelKaefer\Table\ColumnType\DateTimeType;
use MichaelKaefer\Table\ColumnType\TextType;
use MichaelKaefer\Table\Exception\LogicException;
use MichaelKaefer\Table\TableFactoryBuilder;
use MichaelKaefer\Table\Test\ColumnTypeTestCase;
use MichaelKaefer\Table\Tests\Fixture\Person;
use MichaelKaefer\Table\Tests\Fixture\PersonCountry;
use MichaelKaefer\Table\Tests\Fixture\PersonCountryCategory;
use MichaelKaefer\Table\Tests\Fixture\PersonWithoutDefaults;
use MichaelKaefer\Table\Tests\Fixture\TranslatableLabel;
use PHPUnit\Framework\Attributes\DataProvider;

final class CellViewFactoryTest extends ColumnTypeTestCase
{
    /**
     * @param object|array<mixed> $row
     */
    #[DataProvider('propertyPath')]
    public function testPropertyPath(string $name, object|array $row, mixed $expected): void
    {
        $this->assertSame($expected, $this->createCellViewFromRow(TextType::class, $row, $name)->vars['value']);
    }

    public static function propertyPath(): \Generator
    {
        yield ['id', new Person(), null];
        yield ['[id]', [], null];
        yield ['id', new Person(1), 1];
        yield ['[id]', ['id' => 1], 1];
        yield ['name', new Person(), null];
        yield ['[name]', [], null];
        yield ['name', new Person(name: 'foo'), 'foo'];
        yield ['[name]', ['name' => 'foo'], 'foo'];
        yield ['country', new Person(country: $country = new PersonCountry()), $country];
        yield ['country', new Person(country: $country = new PersonCountry(name: 'foo')), $country];
        yield ['country.name', new Person(country: new PersonCountry(name: 'foo')), 'foo'];
        yield ['[country][name]', ['country' => ['name' => 'foo']], 'foo'];
        yield ['country.category', new Person(country: new PersonCountry(category: $category = new PersonCountryCategory(name: 'foo'))), $category];
        yield ['country.category.id', new Person(country: new PersonCountry(category: new PersonCountryCategory(id: 1))), 1];
        yield ['[country][category][id]', ['country' => ['category' => ['id' => 1]]], 1];
        yield ['[country][category][id]', ['country' => []], null];
        yield ['country.name', new Person(), null];
        yield ['country.category.id', new Person(country: new PersonCountry()), null];
        yield ['name', new PersonWithoutDefaults(), null];
        yield ['country.name', new PersonWithoutDefaults(), null];
    }

    public function testNotReadablePropertyPathPassesRow(): void
    {
        $person = new Person();

        $this->assertSame($person, $this->createCellViewFromRow(TextType::class, $person, 'foo')->vars['value']);
    }

    public function testUninitializedPropertyIsEmpty(): void
    {
        $this->assertTrue($this->createCellViewFromRow(BooleanType::class, new PersonWithoutDefaults(), 'active')->vars['is_empty']);
        $this->assertTrue($this->createCellViewFromRow(DateTimeType::class, new PersonWithoutDefaults(), 'country.name')->vars['is_empty']);
    }

    public function testScalarRowIsPassedThrough(): void
    {
        $this->assertSame('foo', $this->createCellViewFromRow(TextType::class, 'foo', 'bar')->vars['value']);
    }

    public function testGetterIsUsedIfPropertyPathIsNotReadable(): void
    {
        $view = $this->createCellViewFromRow(TextType::class, new Person(name: 'foo'), 'label', [
            'getter' => static fn (Person $person): string => \strtoupper($person->name ?? ''),
        ]);

        $this->assertSame('FOO', $view->vars['value']);
    }

    public function testGetterTakesPrecedenceOverPropertyPath(): void
    {
        $view = $this->createCellViewFromRow(TextType::class, new Person(name: 'foo'), 'name', [
            'getter' => static fn (Person $person): string => \strtoupper($person->name ?? ''),
        ]);

        $this->assertSame('FOO', $view->vars['value']);
    }

    public function testDataTakesPrecedenceOverRow(): void
    {
        $view = $this->createCellViewFromRow(TextType::class, new Person(name: 'foo'), 'name', ['data' => 'bar']);

        $this->assertSame('bar', $view->vars['value']);
    }

    public function testTransformerRunsBeforeType(): void
    {
        $view = $this->createCellViewFromRow(TextType::class, new Person(name: 'foo'), 'name', [
            'transformer' => static fn (string $name): string => $name.'!',
        ]);

        $this->assertSame('foo!', $view->vars['value']);
    }

    public function testTranslatableLabelWithoutTranslator(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs(\sprintf('The label of the column "name" is translatable, but no translator is configured. Install "symfony/translation-contracts" and pass a translator to the "%s" (e.g. with "%s::setTranslator()").', CellViewFactory::class, TableFactoryBuilder::class));

        $this->createHeadCellView(TextType::class, 'name', ['label' => new TranslatableLabel('label.name')]);
    }

    public function testTranslatableValueWithoutTranslator(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs(\sprintf('A value of the column "active" is translatable, but no translator is configured. Install "symfony/translation-contracts" and pass a translator to the "%s" (e.g. with "%s::setTranslator()").', CellViewFactory::class, TableFactoryBuilder::class));

        $this->createCellViewFromRow(BooleanType::class, new Person(active: true), 'active', ['true_value' => new TranslatableLabel('yes')]);
    }

    public function testTranslatableEmptyValueWithoutTranslator(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs(\sprintf('The empty value of the column "name" is translatable, but no translator is configured. Install "symfony/translation-contracts" and pass a translator to the "%s" (e.g. with "%s::setTranslator()").', CellViewFactory::class, TableFactoryBuilder::class));

        $this->createCellViewFromRow(TextType::class, new Person(), 'name', ['empty_value' => new TranslatableLabel('empty')]);
    }
}
