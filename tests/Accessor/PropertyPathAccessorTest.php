<?php

namespace MichaelKaefer\Table\Tests\Accessor;

use MichaelKaefer\Table\Accessor\PropertyPathAccessor;
use MichaelKaefer\Table\Exception\InvalidArgumentException;
use MichaelKaefer\Table\Tests\Fixture\Person;
use MichaelKaefer\Table\Tests\Fixture\PersonCountry;
use MichaelKaefer\Table\Tests\Fixture\PersonCountryCategory;
use MichaelKaefer\Table\Tests\Fixture\PersonWithoutDefaults;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PropertyAccess\Exception\UnexpectedTypeException;
use Symfony\Component\PropertyAccess\PropertyPath;

final class PropertyPathAccessorTest extends TestCase
{
    public function testGetValue(): void
    {
        $this->assertSame('foo', new PropertyPathAccessor()->getValue(new Person(name: 'foo'), new PropertyPath('name'), null));
        $this->assertSame('foo', new PropertyPathAccessor()->getValue(['name' => 'foo'], new PropertyPath('[name]'), null));
    }

    public function testGetterIsIgnored(): void
    {
        $this->assertSame('foo', new PropertyPathAccessor()->getValue(['name' => 'foo'], new PropertyPath('[name]'), static fn (): string => 'getter'));
    }

    public function testMissingArrayIndexIsNull(): void
    {
        $this->assertNull(new PropertyPathAccessor()->getValue([], new PropertyPath('[name]'), null));
    }

    public function testIsReadable(): void
    {
        $this->assertTrue(new PropertyPathAccessor()->isReadable(new Person(), new PropertyPath('name'), null));
        $this->assertFalse(new PropertyPathAccessor()->isReadable(new Person(), new PropertyPath('foo'), null));
    }

    /**
     * @param object|array<mixed> $row
     */
    #[DataProvider('emptyValues')]
    public function testEmptyValueIsReadableAndNull(object|array $row, string $path): void
    {
        $accessor = new PropertyPathAccessor();

        $this->assertTrue($accessor->isReadable($row, new PropertyPath($path), null));
        $this->assertNull($accessor->getValue($row, new PropertyPath($path), null));
    }

    public static function emptyValues(): \Generator
    {
        yield 'uninitialized property' => [new PersonWithoutDefaults(), 'name'];
        yield 'uninitialized property on path' => [new PersonWithoutDefaults(), 'country.name'];
        yield 'null on path' => [new Person(), 'country.name'];
        yield 'null deeper on path' => [new Person(country: new PersonCountry()), 'country.category.name'];
        yield 'null on path of arrays' => [['country' => null], '[country][name]'];
        yield 'null on mixed path' => [['person' => new Person()], '[person].country.name'];
    }

    /**
     * @param object|array<mixed> $row
     */
    #[DataProvider('notExistingPaths')]
    public function testNotExistingPathIsNotReadable(object|array $row, string $path): void
    {
        $this->assertFalse(new PropertyPathAccessor()->isReadable($row, new PropertyPath($path), null));
    }

    public static function notExistingPaths(): \Generator
    {
        yield 'missing property' => [new Person(), 'foo'];
        yield 'missing property on path' => [new Person(country: new PersonCountry()), 'country.foo'];
        yield 'missing property deeper on path' => [new Person(country: new PersonCountry(category: new PersonCountryCategory())), 'country.category.foo'];
        yield 'scalar on path' => [new Person(name: 'foo'), 'name.foo'];
    }

    public function testScalarOnPathThrowsOnGetValue(): void
    {
        $this->expectException(UnexpectedTypeException::class);

        new PropertyPathAccessor()->getValue(new Person(name: 'foo'), new PropertyPath('name.foo'), null);
    }

    public function testWithoutPropertyPathIsNotReadable(): void
    {
        $this->assertFalse(new PropertyPathAccessor()->isReadable(['foo' => 'bar'], null, null));
    }

    public function testGetValueWithoutPropertyPath(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Unable to read from the given data as no property path is defined.');

        new PropertyPathAccessor()->getValue(['foo' => 'bar'], null, null);
    }
}
