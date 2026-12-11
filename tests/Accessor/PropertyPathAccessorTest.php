<?php

namespace MichaelKaefer\Table\Tests\Accessor;

use MichaelKaefer\Table\Accessor\PropertyPathAccessor;
use MichaelKaefer\Table\Tests\Fixture\Person;
use PHPUnit\Framework\TestCase;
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

    public function testWithoutPropertyPathIsNotReadable(): void
    {
        $this->assertFalse(new PropertyPathAccessor()->isReadable(['foo' => 'bar'], null, null));
    }

    public function testGetValueWithoutPropertyPath(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Unable to read from the given data as no property path is defined.');

        new PropertyPathAccessor()->getValue(['foo' => 'bar'], null, null);
    }
}
